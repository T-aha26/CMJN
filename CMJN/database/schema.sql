CREATE TABLE utilisateurs (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL DEFAULT 'utilisateur'
                  CHECK (role IN ('utilisateur', 'gestionnaire', 'admin')),
    is_active     INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    created_at    TEXT    NOT NULL DEFAULT (datetime('now')),
    deleted_at    TEXT
);

CREATE TABLE clients (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT NOT NULL,
    type       TEXT NOT NULL DEFAULT 'particulier'
               CHECK (type IN ('particulier', 'etudiant', 'entreprise')),
    phone      TEXT,
    email      TEXT,
    address    TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT
);

CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE produits (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    name        TEXT    NOT NULL,
    unit        TEXT    NOT NULL CHECK (unit IN ('page', 'exemplaire', 'm2', 'piece')),
    unit_price  INTEGER NOT NULL CHECK (unit_price >= 0),
    is_active   INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
    deleted_at  TEXT
);

CREATE TABLE commandes (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES clients(id) ON DELETE RESTRICT,
    user_id     INTEGER NOT NULL REFERENCES utilisateurs(id) ON DELETE RESTRICT,
    status      TEXT    NOT NULL DEFAULT 'brouillon'
                CHECK (status IN ('brouillon', 'en_attente', 'en_production',
                                  'prete', 'livree', 'annulee')),
    due_date    TEXT,
    total       INTEGER NOT NULL DEFAULT 0 CHECK (total >= 0),
    note        TEXT,
    created_at  TEXT    NOT NULL DEFAULT (datetime('now')),
    deleted_at  TEXT
);

CREATE TABLE lignes_commande (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id    INTEGER NOT NULL REFERENCES commandes(id) ON DELETE CASCADE,
    product_id  INTEGER NOT NULL REFERENCES produits(id) ON DELETE RESTRICT,
    quantity    REAL    NOT NULL CHECK (quantity > 0),
    unit_price  INTEGER NOT NULL CHECK (unit_price >= 0),
    line_total  INTEGER NOT NULL CHECK (line_total >= 0),
    option_note TEXT
);

-- Niveau 3 (journal des actions)
CREATE TABLE journal_actions (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER REFERENCES utilisateurs(id) ON DELETE SET NULL,
    action     TEXT NOT NULL,
    entity     TEXT NOT NULL,
    entity_id  INTEGER,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);

-- Index sur les colonnes filtrées, triées ou jointes
CREATE INDEX idx_clients_type          ON clients(type);
CREATE INDEX idx_clients_name          ON clients(name);
CREATE INDEX idx_produits_category     ON produits(category_id);
CREATE INDEX idx_commandes_customer    ON commandes(customer_id);
CREATE INDEX idx_commandes_user        ON commandes(user_id);
CREATE INDEX idx_commandes_status      ON commandes(status);
CREATE INDEX idx_commandes_due_date    ON commandes(due_date);
CREATE INDEX idx_lignes_commande_order ON lignes_commande(order_id);