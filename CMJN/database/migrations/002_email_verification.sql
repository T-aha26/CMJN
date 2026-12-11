
ALTER TABLE utilisateurs
ADD COLUMN email_verified_at TEXT DEFAULT NULL;

-- Les comptes existants sont considérés comme vérifiés.
UPDATE utilisateurs
SET email_verified_at = COALESCE(created_at, datetime('now'))
WHERE email_verified_at IS NULL;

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
