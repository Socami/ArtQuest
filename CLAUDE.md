# Projet Symfony : plateforme de projets d'artiste (gamifiée)

Projet scolaire de Joe (2e année). Deadline : **15 décembre 2026, 23:59**. Rendu via GitHub, accès à donner au prof (username `khodl`).

## Consignes du prof (barème)
- Fixtures + migrations (1 pt)
- **Au moins 5 entités fonctionnelles + diagramme correct (2 pts) : point le plus regardé**
- Qualité du code, bonnes pratiques (3 pts)
- Site complètement utilisable : chaque entité peut être ajoutée, supprimée, et éditée quand c'est pertinent (3 pts)
- Zone membre : inscription + connexion, sans email (1 pt)
- Bonus : un Voter ou un Service personnalisé (0,5 pt), on fait les deux
- Design facultatif, mais une bonne UX est attendue

## Environnement
- Symfony (projet créé avec `symfony new --webapp`), MySQL via MAMP
- `.env.local` contient `DATABASE_URL`
- Commandes vues en cours : `make:entity`, `make:migration`, `make:controller`, `make:form`, `make:crud`, `make:user`, `make:registration-form`, `make:security:form-login` (ou `make:auth`), `make:voter`, `doctrine:fixtures:load`

## Concept
Un artiste crée des projets avec des catégories de livrables (images uniquement), et un nombre d'images à fournir par catégorie. Quand toutes les catégories sont complètes, il termine le projet :
1. **Médaille** selon le score du projet : score = nombre total de livrables + nombre de jours entre la création et la deadline. Moins de 10 : Bronze, de 10 à 24 : Argent, 25 et plus : Or (seuils stockés dans l'entité Medal).
2. **Trophée rouillé** tiré au hasard, avec la rareté pondérée par la médaille :

| Médaille | Commun | Rare | Épique | Légendaire |
|---|---|---|---|---|
| Bronze | 70 % | 25 % | 5 % | 0 % |
| Argent | 45 % | 35 % | 15 % | 5 % |
| Or | 20 % | 40 % | 28 % | 12 % |

3. L'utilisateur **gratte** le trophée tout de suite (page projet terminé, canvas JS) pour révéler sa rareté. La rareté est tirée **côté serveur** à la création de UserTrophy ; le grattage envoie un POST qui passe `revealed` à true.
4. Les **achievements** atteints affichent un bouton « Claim » sur le profil. Claim = des **points** (10, 25 ou 50 selon la difficulté, champ `points` de Achievement), ajoutés au solde de l'utilisateur.
5. Sur le profil, le bouton **« Pull (30 points) »** retire 30 points et donne un trophée rouillé, puis renvoie vers la page de grattage. La rareté d'un pull ne dépend pas de la médaille :

| Commun | Rare | Épique | Légendaire |
|---|---|---|---|
| 50 % | 30 % | 15 % | 5 % |

Seule la fin d'un projet donne un trophée pondéré par la médaille (tableau du point 2).

Règles :
- Projet terminé = **verrouillé** (consultable et supprimable seulement).
- Un projet ne peut être terminé que si chaque catégorie a son nombre d'images.
- **Titre** du profil : choisi par l'utilisateur parmi les titres des trophées qu'il possède (chaque Trophy a un champ `title`).
- **Vitrine** : 3 trophées maximum, choisis par l'utilisateur (`showcased` sur UserTrophy).
- Les doublons de trophées sont possibles (afficher « ×2 »).

## Entités (8)
- **User** : pseudo (unique, identifiant de connexion), password (nullable pour Discord), avatar (nom de fichier parmi les 8 avatars dessinés par Joe, `avatar-1.png` à `avatar-8.png` de `public/img/avatars/`, `avatar-1.png` par défaut, validé par `User::AVATARS`), roles, discordId (nullable, bonus), points (solde, 0 par défaut). Relations : OneToMany Project, OneToMany UserTrophy, ManyToMany Achievement (achievements claimés), ManyToOne Trophy `displayedTitleTrophy` (nullable, le titre affiché).
- **Project** : name, deadline (date), createdAt, completedAt (nullable). ManyToOne User (owner), ManyToOne Medal (nullable), OneToMany DeliverableCategory (cascade persist/remove, orphanRemoval).
- **DeliverableCategory** : name, expectedCount (int ≥ 1). ManyToOne Project, OneToMany Deliverable (cascade remove).
- **Deliverable** : imageFile (nom du fichier uploadé dans `public/uploads/`), uploadedAt. ManyToOne DeliverableCategory.
- **Medal** : name, minScore, color. OneToMany Project.
- **Achievement** : name, description, type (enum PHP `AchievementType`), goal (int), points (10, 25 ou 50).
- **Trophy** : name, rarity (enum PHP : common, rare, epic, legendary), title, image. OneToMany UserTrophy.
- **UserTrophy** : obtainedAt, revealed (bool), showcased (bool). ManyToOne User, ManyToOne Trophy, ManyToOne Project (nullable, le projet source).

Types d'achievement (pour le calcul de progression) : PROJECTS_COMPLETED, PROJECT_MIN_CATEGORIES, PROJECT_MIN_DELIVERABLES, PROJECT_MAX_DELIVERABLES, DELIVERABLES_TOTAL, BEFORE_DEADLINE, EARLY_DAYS, PROJECT_MIN_DURATION, GOLD_MEDALS, RARE_REVEAL.

## Services et Voter
- `MedalService` : calcule le score et attribue la médaille.
- `TrophyDrawService` : tirage pondéré de la rareté, puis d'un trophée au hasard de cette rareté. `giveTrophy()` pour la fin d'un projet (poids selon la médaille), `pull()` pour un pull (retire `PULL_COST` = 30 points, poids fixes, lève `NotEnoughPointsException` si le solde ne suffit pas).
- Commandes de triche (`src/Command/`, pour les tests et la démo) : `app:give-trophy <pseudo>` (`--rarity=`, `--trophy=` nom exact, `--revealed` ; passe par `TrophyDrawService::giveSpecificTrophy()` ou `drawTrophy()`) et `app:give-points <pseudo> <nombre>`.
- `AchievementProgressService` : calcule la progression (valeur / objectif) de chaque achievement pour un user, et dit s'il est claimable. Le Claim ajoute les points de l'achievement au solde.
- `ProjectVoter` : VIEW, EDIT, DELETE, COMPLETE ; seul le propriétaire, EDIT refusé si le projet est terminé.
- Admin : `ROLE_ADMIN` pour le CRUD de Trophy, Achievement et Medal (`access_control` sur `/admin`).

## Fixtures
- 3 médailles : Bronze (0), Argent (10), Or (25).
- 16 achievements, avec leurs points entre parenthèses :
  - 10 points : Premier coup de crayon (1 projet), Touche-à-tout (projet de 3 catégories ou plus), Minimaliste (2 livrables maximum), Mains actives (20 images au total), Pile à l'heure (avant la deadline).
  - 25 points : Ça devient une habitude (5 projets), Grand chantier (5 catégories ou plus), Série (10 livrables ou plus), En avance (7 jours ou plus avant), Marathon (30 jours ou plus), Doré (1 médaille d'or), Chanceux (révéler un épique ou un légendaire).
  - 50 points : Atelier en surchauffe (10 projets), Œuvre monumentale (25 livrables ou plus), Machine à créer (100 images au total), Collectionneur d'or (3 médailles d'or).
- 9 trophées dessinés par Joe (PNG transparents de 512 px de large dans `src/DataFixtures/images/trophies/`, copiés dans `public/uploads/trophies/` par les fixtures ; originaux hors du dépôt, dans `../trophees-originaux/`) :
  - Commun : Crayon émoussé / Gribouilleur (`base_bronze`), Gomme fidèle / Perfectionniste (`base_silver`), Tasse de café froid / Noctambule (`base_gold`)
  - Rare : Tablette lumineuse / Artiste numérique (`mid_bronze`), Pinceau d'argent / Coloriste (`mid_silver`), Palette arc-en-ciel / Maître des couleurs (`mid_gold`)
  - Épique : Muse endormie / Inspiré (`legend_bronze`), Chevalet de cristal / Virtuose (`legend_silver`)
  - Légendaire : Plume du phénix / Légende vivante (`legend_gold`)
- Un admin (`admin` / `admin`, avatar 1) et un user de démo (`joe` / `joe`, avatar 4) avec 3 projets (un terminé) et 30 points, pour montrer un pull pendant la démo.

## Front
Les pages HTML/CSS statiques sont dans `maquettes-html/`, à convertir en Twig (`base.html.twig` + un template par page) en gardant le CSS et le JS tels quels dans `public/css` et `public/js`.

Pages : `index` (accueil visiteur et connecté), `connexion`, `inscription`, `projets`, `projet-nouveau` (formulaire avec CollectionType pour les catégories ; le JS ajoute et supprime les lignes), `projet` (galerie avec un carrousel par catégorie, upload), `projet-termine` (médaille + grattage), `profil`, `profil-modifier` (pas de maquette : reprend la carte des pages de connexion ; pseudo unique, avatar choisi dans une grille 4 × 2, l'avatar sélectionné entouré en orange, mot de passe avec l'ancien demandé et une confirmation), `admin` (une mise en page générique pour les 3 entités).

Composant trophée : `templates/_partials/_trophy_display.html.twig` (attend `trophy` : image, titre sur une plaque, rareté en halo) avec `public/css/trophy-display.css`. Il sert sur la page récompense et la page de grattage (halo et plaque cachés jusqu'à la révélation) et pour les trophées possédés de la collection du profil ; les trophées verrouillés ou rouillés restent une image grisée, sans plaque.

Les 8 avatars de `public/img/avatars/` sont les dessins de Joe, réduits en PNG 256 × 256 px (14 à 30 Ko chacun) ; les originaux en 2048 px sont gardés hors du dépôt, dans `../avatars-originaux/`.

**Règles CSS de Joe (à respecter)** : variables dans `variables.css`, reset dans `reset.css`, un fichier par page écrit dans l'ordre du HTML, découpé en sections avec un commentaire `/* ======= TITRE ======== */`, les `:hover` regroupés juste avant le responsive, le responsive tout à la fin.

## Bonus Discord (à faire seulement si tout le reste fonctionne)
`knpuniversity/oauth2-client-bundle` + le provider Discord. Garder le formulaire classique comme méthode principale.

## Langue
Interface en français, orthographe soignée.
