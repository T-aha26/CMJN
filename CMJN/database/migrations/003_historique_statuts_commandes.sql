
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
