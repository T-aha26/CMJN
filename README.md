# CMJN

Application web de gestion d'une imprimerie de quartier (Cyan, Magenta, Jaune, Noir) : clients, catalogue, commandes à plusieurs lignes et tableau de bord.

Projet réalisé en binôme à ITUniversity, décembre 2026.

## Prérequis

- PHP 8.2 ou plus, avec l'extension `pdo_sqlite` (vérifier avec `php -m`).
- Composer.

## Installation

```bash
git clone https://github.com/T-aha26/CMJN.git
cd CMJN/CMJN
composer install
php database/init.php
```

La commande `php database/init.php` crée la base `database/cmjn.db` à partir de `schema.sql` et `seed.sql`.

**Attention : cette commande efface et recrée la base de données existante.**

## Lancement

```bash
php -S localhost:8000 -t public
```

Puis ouvrir [http://localhost:8000](http://localhost:8000).

Pour afficher les erreurs PHP pendant le développement :

```powershell
$env:CMJN_DEBUG="1"; php -S localhost:8000 -t public
```

Sans cette variable, les erreurs techniques ne sont pas affichées aux utilisateurs.

## Comptes de démonstration

Mot de passe commun : `Demo1234!`

| Rôle | E-mail | Permissions |
|---|---|---|
| Administrateur | admin@cmjn.test | Accès complet, corbeille, suppression définitive et journal des actions |
| Gestionnaire | gestionnaire@cmjn.test | Gestion des clients, produits et commandes, annulation et suppression |
| Utilisateur | employe@cmjn.test | Création de clients, saisie de ses propres commandes et consultation du catalogue |

Un nouveau compte créé par l'inscription reçoit automatiquement le rôle « utilisateur ».

## Fonctionnalités

- Inscription, connexion et gestion des rôles.
- Réinitialisation sécurisée du mot de passe avec des jetons temporaires à usage unique.
- Limitation des demandes de réinitialisation du mot de passe.
- Vérification de l'adresse e-mail lors de l'inscription et du changement d'adresse.
- Gestion des clients, produits et catégories.
- Création de commandes comportant plusieurs lignes, avec calcul automatique du total.
- Gestion des statuts avec contrôle des transitions autorisées selon les rôles.
- Historique chronologique des changements de statut des commandes.
- Journal des actions sensibles accessible aux administrateurs.
- Gestion des utilisateurs et des permissions.
- Recherche, tri et filtres (statut, catégorie et dates).
- Suppression logique, corbeille et suppression définitive.
- Tableau de bord (commandes du jour, chiffre d'affaires et graphique).
- Gestion du profil et changement de mot de passe.

## Sécurité et démonstration des e-mails

En environnement de développement, les e-mails sont simulés : aucun e-mail réel n'est envoyé.

Les liens de vérification d'adresse e-mail et de réinitialisation du mot de passe sont enregistrés dans le fichier :

```text
storage/mail.log
```

Ce fichier permet de récupérer les liens nécessaires aux démonstrations.

Le journal des actions sensibles est accessible aux administrateurs depuis :

```text
/admin/journal
```

## Structure du projet

- `public/` : point d'entrée et ressources publiques.
  - `index.php` : point d'entrée de l'application.
  - `css/app.css` : feuille de style.
- `app/` : routes, logique métier et helpers.
  - `auth.php`, `clients.php`, `produits.php`, `commandes.php`
  - `corbeille.php`, `tableau.php`, `profil.php`, `admin.php`
  - `helpers.php` : fonctions communes.
- `app/views/` : vues PHP.
- `database/` : base de données, schéma, données de démonstration et migrations.
  - `schema.sql`
  - `seed.sql`
  - `init.php`
  - `migrations/`
- `docs/` : modèle de données, charte graphique et maquettes.

## Règles de travail

- Messages de commit préfixés par `feat:`, `fix:` ou `docs:`.
- Récupérer les modifications avec `git pull --rebase` avant chaque `git push`.