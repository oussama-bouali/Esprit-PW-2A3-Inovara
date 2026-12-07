<?php
declare(strict_types=1);

function migrateResidusQr(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS residu_qr_visites (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        annonce_id INT NOT NULL, visiteur CHAR(32) CHARACTER SET ascii NOT NULL, jour DATE NOT NULL,
        cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE (annonce_id,visiteur,jour), INDEX (jour),
        FOREIGN KEY (annonce_id) REFERENCES residu_annonces(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    $db->exec("CREATE TABLE IF NOT EXISTS residu_qr_affiches (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, annonce_id INT NOT NULL,
        format ENUM('A4','A3','A2') NOT NULL, cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX (cree_le), FOREIGN KEY (annonce_id) REFERENCES residu_annonces(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    $column = $db->prepare('SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
    foreach ([
        ['residu_annonces','description','VARCHAR(280) NULL'],
        ['residu_annonces','quantite_initiale','DECIMAL(12,2) NULL'],
        ['residu_annonces','unite_initiale','VARCHAR(8) NULL'],
        ['residu_demandes','qr_visite_id','BIGINT UNSIGNED NULL,
            ADD CONSTRAINT fk_residu_demande_qr FOREIGN KEY (qr_visite_id) REFERENCES residu_qr_visites(id) ON DELETE SET NULL']
    ] as [$table, $name, $definition]) {
        $column->execute([$table, $name]);
        if (!$column->fetchColumn()) $db->exec("ALTER TABLE $table ADD COLUMN $name $definition");
    }
}

if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once dirname(__DIR__) . '/config/database.php';
    require_once __DIR__ . '/migrate-module-c.php';
    migrateModuleC(database());
    migrateResidusQr(database());
    echo "Stock et QR Module C prêts.\n";
}
