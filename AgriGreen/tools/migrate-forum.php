<?php
declare(strict_types=1);

/**
 * Migration idempotente : Module Forum d'Entraide Agricole (sujets + réponses).
 */
function migrateForum(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS forum_sujets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        titre VARCHAR(160) NOT NULL,
        categorie VARCHAR(60) NOT NULL,
        contenu TEXT NOT NULL,
        statut VARCHAR(24) NOT NULL DEFAULT 'Ouvert',
        best_reply_id INT NULL DEFAULT NULL,
        views INT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_fs_user (user_id),
        INDEX idx_fs_cat (categorie),
        INDEX idx_fs_statut (statut),
        CONSTRAINT fk_fs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $db->exec("CREATE TABLE IF NOT EXISTS forum_reponses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sujet_id INT NOT NULL,
        user_id INT NOT NULL,
        contenu TEXT NOT NULL,
        author_notified_read TINYINT(1) NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_fr_sujet (sujet_id),
        INDEX idx_fr_user (user_id),
        CONSTRAINT fk_fr_sujet FOREIGN KEY (sujet_id) REFERENCES forum_sujets(id) ON DELETE CASCADE,
        CONSTRAINT fk_fr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
