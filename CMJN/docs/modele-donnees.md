# Modèle de données CMJN

Base SQLite, créée par `database/schema.sql`. Les montants sont des entiers en ariary.
Les tables `utilisateurs`, `clients`, `produits` et `commandes` ont une colonne `deleted_at` (suppression logique).

```mermaid
erDiagram
    UTILISATEURS ||--o{ COMMANDES : "saisit"
    CLIENTS ||--o{ COMMANDES : "passe"
    COMMANDES ||--|{ LIGNES_COMMANDE : "contient"
    PRODUITS ||--o{ LIGNES_COMMANDE : "est commandé dans"
    CATEGORIES ||--o{ PRODUITS : "classe"
    UTILISATEURS ||--o{ JOURNAL_ACTIONS : "effectue"

    UTILISATEURS {
        integer id PK
        text name
        text email UK
        text password_hash
        text role "utilisateur, gestionnaire, admin"
        integer is_active
        text created_at
        text deleted_at
    }
    CLIENTS {
        integer id PK
        text name
        text type "particulier, etudiant, entreprise"
        text phone
        text email
        text address
        text created_at
        text deleted_at
    }
    CATEGORIES {
        integer id PK
        text name UK
        text description
    }
    PRODUITS {
        integer id PK
        integer category_id FK
        text name
        text unit "page, exemplaire, m2, piece"
        integer unit_price "ariary"
        integer is_active
        text deleted_at
    }
    COMMANDES {
        integer id PK
        integer customer_id FK
        integer user_id FK
        text status "brouillon, en_attente, en_production, prete, livree, annulee"
        text due_date
        integer total "recalculé depuis les lignes"
        text note
        text created_at "UTC"
        text deleted_at
    }
    LIGNES_COMMANDE {
        integer id PK
        integer order_id FK
        integer product_id FK
        real quantity
        integer unit_price "copié du produit à la commande"
        integer line_total
        text option_note
    }
    JOURNAL_ACTIONS {
        integer id PK
        integer user_id FK
        text action
        text entity
        integer entity_id
        text created_at
    }
```

## Règles sur les clés étrangères

| Lien | Règle | Effet |
|---|---|---|
| `commandes.customer_id` vers `clients` | `ON DELETE RESTRICT` | Un client ayant des commandes ne peut pas être supprimé définitivement |
| `commandes.user_id` vers `utilisateurs` | `ON DELETE RESTRICT` | Idem pour l'utilisateur |
| `lignes_commande.order_id` vers `commandes` | `ON DELETE CASCADE` | Supprimer une commande supprime ses lignes |
| `lignes_commande.product_id` vers `produits` | `ON DELETE RESTRICT` | Un produit utilisé ne peut pas être supprimé définitivement |
| `produits.category_id` vers `categories` | `ON DELETE RESTRICT` | Une catégorie non vide ne peut pas être supprimée |