CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT COLLATE NOCASE NOT NULL UNIQUE,
    email TEXT COLLATE NOCASE NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'agriculteur' CHECK (role IN ('agriculteur','admin')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    session_version INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS parcelles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    proprietaire_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    nom TEXT NOT NULL,
    superficie NUMERIC NOT NULL CHECK (superficie > 0),
    localisation TEXT NOT NULL,
    archived_at TEXT
);
CREATE INDEX IF NOT EXISTS parcelles_owner ON parcelles(proprietaire_id, archived_at);
CREATE TABLE IF NOT EXISTS cultures (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    parcelle_id INTEGER NOT NULL REFERENCES parcelles(id) ON DELETE RESTRICT,
    nom TEXT NOT NULL,
    superficie NUMERIC NOT NULL CHECK (superficie > 0),
    plantation TEXT NOT NULL,
    archived_at TEXT
);
CREATE INDEX IF NOT EXISTS cultures_parcelle ON cultures(parcelle_id, archived_at);
