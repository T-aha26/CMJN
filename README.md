# CMJN

Application web de gestion d'une imprimerie de quartier (Cyan, Magenta, Jaune, Noir) :
clients, catalogue, commandes à plusieurs lignes, tableau de bord.
Projet en binôme, ITUniversity, décembre 2026.

## Prérequis

- PHP 8.2 ou plus, avec l'extension `pdo_sqlite` (vérifier avec `php -m`)
- Composer

## Installation

```bash
git clone https://github.com/T-aha26/CMJN.git
cd CMJN/CMJN
composer install
php database/init.php
```

`php database/init.php` crée la base `database/cmjn.db` à partir de `schema.sql` et `seed.sql`.
Attention : il efface la base existante.

## Lancement

```bash
php -S localhost:8000 -t public
```

Puis ouvrir http://localhost:8000

Pour afficher les erreurs PHP pendant le développement : `CMJN_DEBUG=1 php -S localhost:8000 -t public`
(sous PowerShell : `$env:CMJN_DEBUG=1; php -S localhost:8000 -t public`).
Sans cette variable, l'utilisateur ne voit jamais de trace technique.

## Comptes de démonstration

Mot de passe commun : `Demo1234!`

| Rôle | E-mail | Peut |
|---|---|---|
| Administrateur | admin@cmjn.test | Tout, y compris la corbeille et la suppression définitive |
| Gestionnaire | gestionnaire@cmjn.test | Clients, produits, toutes les commandes, annulation, suppression |
| Utilisateur | employe@cmjn.test | Créer un client, saisir ses propres commandes, lire le catalogue |

Un nouveau compte créé par l'inscription reçoit le rôle « utilisateur ».

## Fonctions

Inscription et connexion, rôles, clients, produits et catégories, commandes avec lignes et total recalculé,
tri, recherche et filtres (statut, catégorie, dates), suppression logique et corbeille,
tableau de bord (commandes du jour, chiffre d'affaires, graphique), profil et changement de mot de passe.

## Structure

- `public/index.php` : point d'entrée ; `public/css/app.css` : feuille de style
- `app/` : routes (`auth`, `clients`, `produits`, `commandes`, `corbeille`, `tableau`, `profil`), `helpers.php`
- `app/views/` : vues PHP
- `database/` : `schema.sql`, `seed.sql`, `init.php`
- `docs/` : modèle de données, charte graphique, maquettes

## Règles de travail

Messages de commit : `feat:`, `fix:`, `docs:`. Récupérer avec `git pull --rebase` avant chaque `git push`.