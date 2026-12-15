<?php
declare(strict_types=1);

function migratePlatformNotifications(PDO $db): void
{
    $columns = [];
    foreach ($db->query('SHOW COLUMNS FROM notifications')->fetchAll() as $column) {
        $columns[(string) $column['Field']] = true;
    }

    $additions = [
        'titre' => 'ALTER TABLE notifications ADD COLUMN titre VARCHAR(150) NULL',
        'title' => 'ALTER TABLE notifications ADD COLUMN title VARCHAR(150) NULL',
        'link' => 'ALTER TABLE notifications ADD COLUMN link VARCHAR(120) NULL',
        'type' => 'ALTER TABLE notifications ADD COLUMN type VARCHAR(40) NULL',
        'budget_year' => 'ALTER TABLE notifications ADD COLUMN budget_year SMALLINT UNSIGNED NULL',
        'budget_month' => 'ALTER TABLE notifications ADD COLUMN budget_month TINYINT UNSIGNED NULL',
        'cycle' => 'ALTER TABLE notifications ADD COLUMN cycle INT UNSIGNED NULL',
    ];
    foreach ($additions as $name => $sql) {
        if (!isset($columns[$name])) {
            $db->exec($sql);
        }
    }

    $db->exec('ALTER TABLE notifications MODIFY COLUMN user_id INT NULL');
    $db->exec('ALTER TABLE notifications MODIFY COLUMN title VARCHAR(150) NULL');
    $db->exec('ALTER TABLE notifications MODIFY COLUMN type VARCHAR(40) NULL');
    $db->exec('ALTER TABLE notifications MODIFY COLUMN budget_year SMALLINT UNSIGNED NULL');
    $db->exec('ALTER TABLE notifications MODIFY COLUMN budget_month TINYINT UNSIGNED NULL');
    $db->exec('ALTER TABLE notifications MODIFY COLUMN cycle INT UNSIGNED NULL');
    $db->exec('UPDATE notifications SET title = titre WHERE title IS NULL AND titre IS NOT NULL');
    $db->exec('UPDATE notifications SET titre = title WHERE titre IS NULL AND title IS NOT NULL');
    $db->exec(
        'CREATE TABLE IF NOT EXISTS notification_reads (
            user_id INT NOT NULL,
            notification_id BIGINT NOT NULL,
            read_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, notification_id),
            CONSTRAINT fk_notification_reads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}
