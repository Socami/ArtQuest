# ArtQuest

Projet Symfony visant à créer une plateforme de gestion de projets artistiques où l'on se crée sa propre carotte grâce à un système de trophées et d'achievements.

Chaque artiste découpe ses projets en catégories de livrables (illustrations, croquis, affiches…), y dépose ses images et, une fois le projet terminé, reçoit une médaille et un trophée à gratter. Les achievements débloqués rapportent des points, que l'on dépense pour tirer de nouveaux trophées.

## Prérequis

- PHP 8.4 ou plus
- [Composer](https://getcomposer.org/)
- MySQL 8 (par exemple avec MAMP)
- [Symfony CLI](https://symfony.com/download)

## Installation

1. **Installer les dépendances**

   ```bash
   composer install
   ```

2. **Configurer la base de données** : créer un fichier `.env.local` à la racine (il n'est pas versionné) avec la connexion MySQL :

   ```dotenv
   DATABASE_URL="mysql://root:MOT_DE_PASSE@127.0.0.1:3306/artquest?serverVersion=8.0&charset=utf8mb4"
   ```

   Avec MAMP, on peut passer par le socket :

   ```dotenv
   DATABASE_URL="mysql://root:MOT_DE_PASSE@localhost/artquest?serverVersion=8.0&charset=utf8mb4&unix_socket=/Applications/MAMP/tmp/mysql/mysql.sock"
   ```

3. **Créer la base**

   ```bash
   php bin/console doctrine:database:create
   ```

4. **Lancer les migrations**

   ```bash
   php bin/console doctrine:migrations:migrate
   ```

5. **Charger les fixtures** (médailles, achievements, trophées et comptes de test, avec leurs images)

   ```bash
   php bin/console doctrine:fixtures:load
   ```

6. **Démarrer le serveur**

   ```bash
   symfony serve
   ```

   Le site est ensuite disponible sur <http://127.0.0.1:8000>.

### Tests

Les tests des services utilisent une base séparée (`artquest_test`). Créer un fichier `.env.test.local` avec la même `DATABASE_URL` que `.env.local` (Symfony ajoute lui-même le suffixe `_test`), puis :

```bash
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/phpunit
```

## Comptes de test

| Pseudo  | Mot de passe | Rôle                                                                        |
|---------|--------------|-----------------------------------------------------------------------------|
| `joe`   | `joe`        | Utilisateur avec 3 projets (terminé, en cours, prêt à terminer) et 30 points |
| `admin` | `admin`      | Administrateur : accès à la zone Admin                                      |

## Commandes utiles

Deux commandes de triche servent à tester et à faire la démo sans terminer de projet. Elles affichent un tableau récapitulatif de ce qui a été donné.

### Donner un trophée : `app:give-trophy`

```bash
php bin/console app:give-trophy <pseudo> [--rarity=RARETÉ | --trophy="NOM"] [--revealed]
```

| Option        | Effet                                                                                       |
|---------------|---------------------------------------------------------------------------------------------|
| _(aucune)_    | La rareté est tirée comme pour un pull (50 / 30 / 15 / 5 %), sans dépenser de points.       |
| `--rarity=`   | Tire un trophée de cette rareté : `common`, `rare`, `epic` ou `legendary`.                  |
| `--trophy=`   | Donne ce trophée précis, d'après son nom (MySQL ne tient compte ni des accents ni des majuscules). |
| `--revealed`  | Le trophée est déjà révélé. Sans cette option, il arrive rouillé et se gratte depuis le profil. |

`--rarity` et `--trophy` ne se combinent pas. Si l'admin a supprimé tous les trophées d'une rareté, la commande prévient et donne un trophée de la rareté inférieure.

```bash
php bin/console app:give-trophy joe --rarity=legendary
php bin/console app:give-trophy joe --trophy="Plume du phénix" --revealed
```

### Ajouter des points : `app:give-points`

```bash
php bin/console app:give-points <pseudo> <nombre>
```

Ajoute des points (nombre entier positif) au solde de l'utilisateur et indique combien de pulls il peut faire, à 30 points le pull.

```bash
php bin/console app:give-points joe 90
```

## Fonctionnalités

### Espace membre
- Inscription et connexion par pseudo et mot de passe (pas d'e-mail).
- Modification du profil : pseudo (unique), avatar parmi 8 avatars dessinés à la main, mot de passe (avec l'ancien mot de passe et une confirmation).
- Suppression du compte.

### Projets
- Liste de ses projets avec leur avancement et leur échéance.
- Création et modification d'un projet avec ses catégories de livrables (nom et nombre d'images attendues).
- Page projet avec galerie : envoi d'images (compressées dans le navigateur avant l'envoi) et suppression d'images.
- Chaque utilisateur n'accède qu'à ses propres projets (`ProjectVoter`).
- Bouton « Terminer » quand toutes les catégories sont complètes.

### Récompenses
- **Médaille** : calculée à la fin du projet selon le nombre de livrables et la durée du projet.
- **Trophée** : tiré au sort côté serveur à la fin du projet, avec une rareté (commun, rare, épique, légendaire) qui dépend de la médaille obtenue.
- **Grattage** : le trophée arrive « rouillé » et se révèle en le grattant.
- **9 trophées** dessinés à la main : 3 communs, 3 rares, 2 épiques et 1 légendaire, chacun débloquant un titre.
- **Achievements** : 16 objectifs (projets terminés, images livrées, médailles d'or, jours d'avance…) avec leur progression. Un achievement atteint se réclame (« Claim ») et rapporte 10, 25 ou 50 points.
- **Pull** : 30 points pour tirer un trophée (50 % commun, 30 % rare, 15 % épique, 5 % légendaire).

### Profil
- Solde de points, collection de trophées et achievements.
- Vitrine : jusqu'à 3 trophées mis en avant sur la carte d'identité.
- Titre affiché sous le pseudo, choisi parmi les trophées possédés.

### Administration (`ROLE_ADMIN`)
- Gestion des trophées (avec upload d'image), des achievements (avec leurs points) et des médailles : liste, ajout, modification et suppression.

## Diagramme des entités

```mermaid
erDiagram
    USER ||--o{ PROJECT : "possède"
    USER ||--o{ USER_TROPHY : "obtient"
    USER }o--o{ ACHIEVEMENT : "réclame (user_achievement)"
    USER }o--o| TROPHY : "affiche comme titre"
    PROJECT }o--o| MEDAL : "reçoit"
    PROJECT ||--o{ DELIVERABLE_CATEGORY : "contient"
    DELIVERABLE_CATEGORY ||--o{ DELIVERABLE : "regroupe"
    TROPHY ||--o{ USER_TROPHY : "est obtenu via"
    PROJECT |o--o{ USER_TROPHY : "rapporte"

    USER {
        int id PK
        string pseudo UK
        json roles
        string password
        string avatar
        string discord_id UK
        int points
        int displayed_title_trophy_id FK
    }
    PROJECT {
        int id PK
        string name
        date deadline
        datetime created_at
        datetime completed_at
        int owner_id FK
        int medal_id FK
    }
    DELIVERABLE_CATEGORY {
        int id PK
        string name
        int expected_count
        int project_id FK
    }
    DELIVERABLE {
        int id PK
        string image_file
        datetime uploaded_at
        int category_id FK
    }
    MEDAL {
        int id PK
        string name
        int min_score UK
        string color
    }
    TROPHY {
        int id PK
        string name
        string rarity
        string title
        string image
    }
    USER_TROPHY {
        int id PK
        datetime obtained_at
        bool revealed
        bool showcased
        int user_id FK
        int trophy_id FK
        int project_id FK
    }
    ACHIEVEMENT {
        int id PK
        string name
        text description
        string type
        int goal
        int points
    }
```

- Un **utilisateur** possède plusieurs **projets** ; supprimer l'utilisateur supprime ses projets.
- Un **projet** contient plusieurs **catégories de livrables**, qui regroupent chacune plusieurs **livrables** (images).
- Un **projet** terminé reçoit au plus une **médaille**.
- **UserTrophy** relie un **utilisateur** à un **trophée** obtenu et garde le projet d'origine (vide pour un trophée obtenu par un pull).
- Un **utilisateur** réclame plusieurs **achievements** (relation plusieurs à plusieurs, table `user_achievement`).
- Un **utilisateur** peut afficher un de ses **trophées** comme titre.
- `rarity` (enum `Rarity`) et `type` (enum `AchievementType`) sont des enums PHP stockés en texte.
