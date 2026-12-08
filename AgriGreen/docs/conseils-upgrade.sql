-- Migration du module Conseil Écologique (AgriGreen)
-- Préserve les tables et données existantes dans articles et categories_conseils.

CREATE TABLE IF NOT EXISTS categories_conseils (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories_conseils (nom) VALUES
    ('Irrigation'),
    ('Sol'),
    ('Compostage'),
    ('Agroécologie'),
    ('Biodiversité');

-- Ajout des colonnes nécessaires sur la table existante articles
ALTER TABLE articles
    ADD COLUMN categorie_id INT NULL AFTER categorie,
    ADD COLUMN image_path VARCHAR(255) NULL AFTER contenu,
    ADD COLUMN views INT UNSIGNED NOT NULL DEFAULT 0 AFTER statut,
    ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at;

-- Préservation des catégories déjà saisies sur d'éventuels articles existants
INSERT IGNORE INTO categories_conseils (nom)
SELECT DISTINCT TRIM(categorie)
FROM articles
WHERE TRIM(categorie) <> '';

-- Association des articles existants à leur catégorie
UPDATE articles a
JOIN categories_conseils c ON c.nom = TRIM(a.categorie) COLLATE utf8mb4_unicode_ci
SET a.categorie_id = c.id
WHERE a.categorie_id IS NULL;

-- Contrainte d'intégrité référentielle et index de recherche/statistiques
ALTER TABLE articles
    ADD CONSTRAINT fk_articles_categorie_id
        FOREIGN KEY (categorie_id) REFERENCES categories_conseils(id) ON DELETE RESTRICT,
    ADD INDEX idx_articles_statut_created (statut, created_at),
    ADD INDEX idx_articles_categorie_id (categorie_id);
