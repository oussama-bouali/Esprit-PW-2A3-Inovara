<?php
declare(strict_types=1);

/**
 * Migration idempotente : Module Boutique Agricole (produits + commandes) et bannissement utilisateurs.
 */
function migrateBoutique(PDO $db): void
{
    $userCols = array_column($db->query('SHOW COLUMNS FROM users')->fetchAll(), 'Field');
    if (!in_array('is_banned', $userCols, true)) {
        $db->exec('ALTER TABLE users ADD COLUMN is_banned TINYINT(1) NOT NULL DEFAULT 0');
    }
    if (!in_array('ban_reason', $userCols, true)) {
        $db->exec('ALTER TABLE users ADD COLUMN ban_reason VARCHAR(255) NULL DEFAULT NULL');
    }
    if (!in_array('banned_at', $userCols, true)) {
        $db->exec('ALTER TABLE users ADD COLUMN banned_at DATETIME NULL DEFAULT NULL');
    }

    $db->exec('CREATE TABLE IF NOT EXISTS boutique_produits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        nom VARCHAR(120) NOT NULL,
        type VARCHAR(60) NOT NULL,
        prix DECIMAL(12,2) NOT NULL,
        localisation VARCHAR(120) NOT NULL,
        contact VARCHAR(60) NOT NULL DEFAULT \'\',
        description TEXT NULL,
        photo_type VARCHAR(16) NULL DEFAULT NULL,
        photo MEDIUMBLOB NULL,
        statut VARCHAR(30) NOT NULL DEFAULT \'Disponible\',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_bp_user (user_id),
        INDEX idx_bp_type (type),
        INDEX idx_bp_prix (prix),
        INDEX idx_bp_statut (statut),
        CONSTRAINT fk_bp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $db->exec('CREATE TABLE IF NOT EXISTS boutique_commandes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        produit_id INT NOT NULL,
        acheteur_id INT NOT NULL,
        quantite INT NOT NULL DEFAULT 1,
        montant_total DECIMAL(12,2) NOT NULL,
        telephone VARCHAR(60) NOT NULL DEFAULT \'\',
        message VARCHAR(255) NOT NULL DEFAULT \'\',
        statut VARCHAR(30) NOT NULL DEFAULT \'En attente\',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_bc_produit (produit_id),
        INDEX idx_bc_acheteur (acheteur_id),
        CONSTRAINT fk_bc_produit FOREIGN KEY (produit_id) REFERENCES boutique_produits(id) ON DELETE CASCADE,
        CONSTRAINT fk_bc_acheteur FOREIGN KEY (acheteur_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $bpCols = array_column($db->query('SHOW COLUMNS FROM boutique_produits')->fetchAll(), 'Field');
    if (!in_array('quantite', $bpCols, true)) {
        $db->exec('ALTER TABLE boutique_produits ADD COLUMN quantite INT NULL DEFAULT NULL AFTER prix');
    }
    if (!in_array('unite', $bpCols, true)) {
        $db->exec("ALTER TABLE boutique_produits ADD COLUMN unite VARCHAR(30) NOT NULL DEFAULT 'unité(s)' AFTER quantite");
    }

    $bcCols = array_column($db->query('SHOW COLUMNS FROM boutique_commandes')->fetchAll(), 'Field');
    if (!in_array('buyer_notified_read', $bcCols, true)) {
        $db->exec('ALTER TABLE boutique_commandes ADD COLUMN buyer_notified_read TINYINT(1) NOT NULL DEFAULT 0 AFTER statut');
    }
}
