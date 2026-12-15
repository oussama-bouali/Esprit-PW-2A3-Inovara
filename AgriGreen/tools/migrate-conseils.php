<?php
declare(strict_types=1);

/** Migration idempotente du module Conseil Écologique sans perte de données. */
function migrateConseils(PDO $db): void
{
    $db->exec(
        'CREATE TABLE IF NOT EXISTS categories_conseils (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(100) NOT NULL UNIQUE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $db->exec(
        "INSERT IGNORE INTO categories_conseils (nom) VALUES
        ('Irrigation'), ('Sol'), ('Compostage'), ('Agroécologie'), ('Biodiversité')"
    );

    $hasColumn = static function (string $column) use ($db): bool {
        $q = $db->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'articles' AND column_name = ?"
        );
        $q->execute([$column]);
        return (int) $q->fetchColumn() > 0;
    };

    if (!$hasColumn('categorie_id')) {
        $db->exec('ALTER TABLE articles ADD COLUMN categorie_id INT NULL AFTER categorie');
    }
    if (!$hasColumn('image_path')) {
        $db->exec('ALTER TABLE articles ADD COLUMN image_path VARCHAR(255) NULL AFTER contenu');
    }
    if (!$hasColumn('views')) {
        $db->exec('ALTER TABLE articles ADD COLUMN views INT UNSIGNED NOT NULL DEFAULT 0 AFTER statut');
    }
    if (!$hasColumn('updated_at')) {
        $db->exec('ALTER TABLE articles ADD COLUMN updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at');
    }

    $db->exec(
        "INSERT IGNORE INTO categories_conseils (nom)
         SELECT DISTINCT TRIM(categorie) FROM articles WHERE TRIM(categorie) <> ''"
    );

    $db->exec(
        "UPDATE articles a
         JOIN categories_conseils c ON c.nom = TRIM(a.categorie) COLLATE utf8mb4_unicode_ci
         SET a.categorie_id = c.id
         WHERE a.categorie_id IS NULL"
    );

    $fkCheck = $db->query(
        "SELECT COUNT(*) FROM information_schema.key_column_usage
         WHERE table_schema = DATABASE() AND table_name = 'articles'
           AND column_name = 'categorie_id' AND referenced_table_name = 'categories_conseils'"
    );
    if (!(int) $fkCheck->fetchColumn()) {
        $db->exec(
            'ALTER TABLE articles ADD CONSTRAINT fk_articles_categorie_id
             FOREIGN KEY (categorie_id) REFERENCES categories_conseils(id) ON DELETE RESTRICT'
        );
    }

    $hasIndex = static function (string $indexName) use ($db): bool {
        $q = $db->prepare(
            "SELECT COUNT(*) FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = 'articles' AND index_name = ?"
        );
        $q->execute([$indexName]);
        return (int) $q->fetchColumn() > 0;
    };

    if (!$hasIndex('idx_articles_statut_created')) {
        $db->exec('ALTER TABLE articles ADD INDEX idx_articles_statut_created (statut, created_at)');
    }
    if (!$hasIndex('idx_articles_categorie_id')) {
        $db->exec('ALTER TABLE articles ADD INDEX idx_articles_categorie_id (categorie_id)');
    }
}
