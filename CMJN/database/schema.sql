CREATE TABLE utilisateurs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('utilisateur', 'gestionnaire', 'admin')),
    is_active INTEGER NOT NULL DEFAULT 1
        CHECK (is_active IN (0, 1)),
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    deleted_at TEXT,
    email_verified_at TEXT DEFAULT NULL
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
    deleted_at  TEXT,
    stock INTEGER NOT NULL DEFAULT 0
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


CREATE TABLE IF NOT EXISTS email_verification_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    purpose TEXT NOT NULL DEFAULT 'account'
        CHECK (purpose IN ('account', 'email_change')),
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_email_verification_user
ON email_verification_tokens(user_id);

CREATE INDEX IF NOT EXISTS idx_email_verification_expiration
ON email_verification_tokens(expires_at);

CREATE INDEX IF NOT EXISTS idx_email_verification_purpose
ON email_verification_tokens(purpose);

CREATE TABLE IF NOT EXISTS pending_email_changes (
    user_id INTEGER PRIMARY KEY,
    new_email TEXT NOT NULL UNIQUE,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- Historique des changements de statut des commandes
CREATE TABLE IF NOT EXISTS historique_statuts_commandes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    commande_id INTEGER NOT NULL,
    ancien_statut TEXT,
    nouveau_statut TEXT NOT NULL,
    user_id INTEGER,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_historique_statuts_commande
ON historique_statuts_commandes(commande_id);

CREATE INDEX IF NOT EXISTS idx_historique_statuts_date
ON historique_statuts_commandes(created_at);


-- Réinitialisation sécurisée du mot de passe
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now')),
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_user
ON password_reset_tokens(user_id);

CREATE INDEX IF NOT EXISTS idx_password_reset_tokens_expiration
ON password_reset_tokens(expires_at);

CREATE TABLE IF NOT EXISTS password_reset_rate_limits (
    rate_key TEXT PRIMARY KEY,
    attempts INTEGER NOT NULL DEFAULT 0,
    window_started_at INTEGER NOT NULL
);
CREATE TABLE user_preferences (
    user_id INTEGER PRIMARY KEY
        REFERENCES utilisateurs(id) ON DELETE CASCADE,
    language TEXT NOT NULL DEFAULT 'fr'
        CHECK (language IN ('fr', 'en')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1
        CHECK (notifications_enabled IN (0, 1))
);

-- Protection contre les doubles créations de commandes
CREATE TABLE IF NOT EXISTS commande_submissions (
    submission_key TEXT PRIMARY KEY,
    order_id INTEGER NOT NULL REFERENCES commandes(id) ON DELETE CASCADE,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE TABLE user_preferences (
    user_id INTEGER PRIMARY KEY
        REFERENCES utilisateurs(id) ON DELETE CASCADE,
    language TEXT NOT NULL DEFAULT 'fr'
        CHECK (language IN ('fr', 'en')),
    notifications_enabled INTEGER NOT NULL DEFAULT 1
        CHECK (notifications_enabled IN (0, 1))
);
CREATE TABLE IF NOT EXISTS commande_submissions (
    submission_key TEXT PRIMARY KEY,
    order_id INTEGER NOT NULL REFERENCES commandes(id) ON DELETE CASCADE,
    created_at TEXT NOT NULL DEFAULT (datetime('now'))
);