# CMJN

Application web de gestion d'une imprimerie de quartier (Cyan, Magenta, Jaune, Noir).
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

## Comptes de démonstration

Mot de passe commun : `Demo1234!`

| Rôle | E-mail |
|---|---|
| Administrateur | admin@cmjn.test |
| Gestionnaire | gestionnaire@cmjn.test |
| Utilisateur | employe@cmjn.test |

## Structure

- `public/index.php` : point d'entrée
- `app/` : routes, authentification, vues
- `database/` : schéma, jeu de données, script de création
- `docs/` : modèle de données, maquettes

## Règles de travail

Messages de commit : `feat:`, `fix:`, `docs:`. Récupérer avec `git pull --rebase` avant chaque `git push`.