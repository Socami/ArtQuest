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
4. Les **achievements** atteints affichent un bouton « Claim » sur le profil. Claim = un trophée rouillé (pondéré par la médaille du dernier projet terminé) + grattage.

Règles :
- Projet terminé = **verrouillé** (consultable et supprimable seulement).
- Un projet ne peut être terminé que si chaque catégorie a son nombre d'images.
- **Titre** du profil : choisi par l'utilisateur parmi les titres des trophées qu'il possède (chaque Trophy a un champ `title`).
- **Vitrine** : 3 trophées maximum, choisis par l'utilisateur (`showcased` sur UserTrophy).
- Les doublons de trophées sont possibles (afficher « ×2 »).

## Entités (8)
- **User** : pseudo (unique, identifiant de connexion), password (nullable pour Discord), avatar (nullable), roles, discordId (nullable, bonus). Relations : OneToMany Project, OneToMany UserTrophy, ManyToMany Achievement (achievements claimés), ManyToOne Trophy `displayedTitleTrophy` (nullable, le titre affiché).
- **Project** : name, deadline (date), createdAt, completedAt (nullable). ManyToOne User (owner), ManyToOne Medal (nullable), OneToMany DeliverableCategory (cascade persist/remove, orphanRemoval).
- **DeliverableCategory** : name, expectedCount (int ≥ 1). ManyToOne Project, OneToMany Deliverable (cascade remove).
- **Deliverable** : imageFile (nom du fichier uploadé dans `public/uploads/`), uploadedAt. ManyToOne DeliverableCategory.
- **Medal** : name, minScore, color. OneToMany Project.
- **Achievement** : name, description, type (string ou enum PHP), goal (int).
- **Trophy** : name, rarity (enum PHP : common, rare, epic, legendary), title, image. OneToMany UserTrophy.
- **UserTrophy** : obtainedAt, revealed (bool), showcased (bool). ManyToOne User, ManyToOne Trophy, ManyToOne Project (nullable, le projet source).

Types d'achievement (pour le calcul de progression) : PROJECTS_COMPLETED, PROJECT_MIN_CATEGORIES, PROJECT_MIN_DELIVERABLES, PROJECT_MAX_DELIVERABLES, DELIVERABLES_TOTAL, BEFORE_DEADLINE, EARLY_DAYS, PROJECT_MIN_DURATION, GOLD_MEDALS, RARE_REVEAL.

## Services et Voter
- `MedalService` : calcule le score et attribue la médaille.
- `TrophyDrawService` : tirage pondéré de la rareté, puis d'un trophée au hasard de cette rareté.
- `AchievementProgressService` : calcule la progression (valeur / objectif) de chaque achievement pour un user, et dit s'il est claimable.
- `ProjectVoter` : VIEW, EDIT, DELETE, COMPLETE ; seul le propriétaire, EDIT refusé si le projet est terminé.
- Admin : `ROLE_ADMIN` pour le CRUD de Trophy, Achievement et Medal (`access_control` sur `/admin`).

## Fixtures
- 3 médailles : Bronze (0), Argent (10), Or (25).
- 16 achievements : Premier coup de crayon (1 projet), Ça devient une habitude (5), Atelier en surchauffe (10), Touche-à-tout (projet de 3 catégories ou plus), Grand chantier (5 catégories ou plus), Série (10 livrables ou plus), Œuvre monumentale (25 ou plus), Minimaliste (2 livrables maximum), Mains actives (20 images au total), Machine à créer (100 images au total), Pile à l'heure (avant la deadline), En avance (7 jours ou plus avant), Marathon (30 jours ou plus), Doré (1 médaille d'or), Collectionneur d'or (3 médailles d'or), Chanceux (révéler un épique ou un légendaire).
- 10 trophées (image placeholder, Joe dessinera les vraies) :
  - Commun : Crayon émoussé / Gribouilleur, Gomme fidèle / Perfectionniste, Tasse de café froid / Noctambule, Carnet de croquis / Esquisseur
  - Rare : Pinceau d'argent / Coloriste, Palette arc-en-ciel / Maître des couleurs, Tablette lumineuse / Artiste numérique
  - Épique : Chevalet de cristal / Virtuose, Muse endormie / Inspiré
  - Légendaire : Plume du phénix / Légende vivante
- Un admin (`admin` / `admin`) et un user de démo (`joe` / `joe`) avec 2 ou 3 projets (un terminé).

## Front
Les pages HTML/CSS statiques sont dans `maquettes-html/`, à convertir en Twig (`base.html.twig` + un template par page) en gardant le CSS et le JS tels quels dans `public/css` et `public/js`.

Pages : `index` (accueil visiteur et connecté), `connexion`, `inscription`, `projets`, `projet-nouveau` (formulaire avec CollectionType pour les catégories ; le JS ajoute et supprime les lignes), `projet` (galerie avec un carrousel par catégorie, upload), `projet-termine` (médaille + grattage), `profil`, `admin` (une mise en page générique pour les 3 entités).

**Règles CSS de Joe (à respecter)** : variables dans `variables.css`, reset dans `reset.css`, un fichier par page écrit dans l'ordre du HTML, découpé en sections avec un commentaire `/* ======= TITRE ======== */`, les `:hover` regroupés juste avant le responsive, le responsive tout à la fin.

## Bonus Discord (à faire seulement si tout le reste fonctionne)
`knpuniversity/oauth2-client-bundle` + le provider Discord. Garder le formulaire classique comme méthode principale.

## Langue
Interface en français, orthographe soignée.
