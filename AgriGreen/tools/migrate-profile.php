<?php
declare(strict_types=1);

/** Migration idempotente : ajoute avatar_type, avatar et preferred_lang à la table `users`. */
function migrateUserProfile(PDO $db): void
{
    $columns = [];
    foreach ($db->query('SHOW COLUMNS FROM users')->fetchAll() as $col) {
        $columns[(string) $col['Field']] = true;
    }
    if (!isset($columns['avatar_type'])) {
        $db->exec('ALTER TABLE users ADD COLUMN avatar_type VARCHAR(16) NULL');
    }
    if (!isset($columns['avatar'])) {
        $db->exec('ALTER TABLE users ADD COLUMN avatar MEDIUMBLOB NULL');
    }
    if (!isset($columns['preferred_lang'])) {
        $db->exec("ALTER TABLE users ADD COLUMN preferred_lang VARCHAR(5) NOT NULL DEFAULT 'fr'");
    }
}
