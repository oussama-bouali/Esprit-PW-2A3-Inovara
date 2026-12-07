<?php
declare(strict_types=1);

function migrateModuleC(PDO $db): void
{
    // Additive migration. Old rows have unknown dates and no recorded message.
    $column = $db->prepare('SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');
    $index = $db->prepare('SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME=?');
    $tables = [
        'residu_annonces' => [
            ['unite' => "VARCHAR(8) NOT NULL DEFAULT 'kg'", 'publie_le' => 'DATETIME NULL',
                'masquee' => 'TINYINT(1) NOT NULL DEFAULT 0', 'description' => 'VARCHAR(280) NULL',
                'quantite_initiale' => 'DECIMAL(12,2) NULL', 'unite_initiale' => 'VARCHAR(8) NULL'],
            'idx_residu_catalogue', 'masquee, statut, publie_le, id',
        ],
        'residu_demandes' => [
            ['message' => 'VARCHAR(1000) NULL', 'envoyee_le' => 'DATETIME NULL'],
            'idx_residu_demande_date', 'envoyee_le, statut',
        ],
    ];
    foreach ($tables as $table => [$columns, $indexName, $indexColumns]) {
        $changes = [];
        foreach ($columns as $name => $definition) {
            $column->execute([$table, $name]);
            if (!$column->fetchColumn()) $changes[] = "ADD COLUMN $name $definition";
        }
        $index->execute([$table, $indexName]);
        if (!$index->fetchColumn()) $changes[] = "ADD INDEX $indexName ($indexColumns)";
        if ($changes) $db->exec("ALTER TABLE $table " . implode(', ', $changes));
    }
}

if (PHP_SAPI === 'cli' && realpath($argv[0] ?? '') === __FILE__) {
    require_once dirname(__DIR__) . '/config/database.php';
    migrateModuleC(database());
    echo "Schéma du module C prêt.\n";
}
