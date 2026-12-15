<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Models/EquipmentTaskModel.php';

function taskExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec("CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT NOT NULL, email TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user', is_active INTEGER NOT NULL DEFAULT 1,
    is_banned INTEGER NOT NULL DEFAULT 0
)");
$db->exec('CREATE TABLE equipements (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, nom TEXT NOT NULL)');
$db->exec('CREATE TABLE equipment_tasks (
    id INTEGER PRIMARY KEY AUTOINCREMENT, equipment_id INTEGER NOT NULL, created_by INTEGER,
    assigned_to INTEGER NOT NULL, title TEXT NOT NULL, description TEXT NOT NULL,
    due_date TEXT, status TEXT NOT NULL DEFAULT "À faire", created_at TEXT DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT, FOREIGN KEY(equipment_id) REFERENCES equipements(id),
    FOREIGN KEY(created_by) REFERENCES users(id), FOREIGN KEY(assigned_to) REFERENCES users(id)
)');
$db->exec('CREATE TABLE notifications (
    id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, titre TEXT, title TEXT,
    message TEXT, link TEXT, type TEXT, is_read INTEGER NOT NULL DEFAULT 0
)');
$db->exec('CREATE TABLE activity_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, action TEXT, description TEXT, ip_address TEXT
)');
$db->exec("INSERT INTO users (username,email,role,is_active,is_banned) VALUES
    ('Owner','owner@test','user',1,0), ('Worker','worker@test','user',1,0),
    ('Other','other@test','user',1,0), ('Admin','admin@test','admin',1,0),
    ('Banned','banned@test','user',1,1)");
$db->exec("INSERT INTO equipements (user_id,nom) VALUES (1,'Tracteur')");

$model = new EquipmentTaskModel($db);
$id = $model->create(1, false, [
    'equipment_id' => 1, 'assigned_to' => 2, 'title' => 'Vidange',
    'description' => 'Contrôler le moteur', 'due_date' => date('Y-m-d'),
]);
taskExpect($id > 0, 'A created task should have an id.');
taskExpect(count($model->tasksFor(2, false)) === 1, 'The assignee should see the assigned task.');
taskExpect(count($model->tasksFor(3, false)) === 0, 'An unrelated account must not see the task.');
taskExpect((int) $db->query('SELECT COUNT(*) FROM notifications WHERE user_id = 2')->fetchColumn() === 1, 'Assignment should notify the assignee.');
taskExpect(count($model->assigneeOptions()) === 3, 'Banned users and administrators must not be offered as assignees.');

$model->changeStatus(2, false, $id, 'En cours');
taskExpect($model->tasksFor(1, false)[0]['status'] === 'En cours', 'The assignee should be able to update task status.');

$forbidden = false;
try {
    $model->changeStatus(3, false, $id, 'Terminée');
} catch (DomainException) {
    $forbidden = true;
}
taskExpect($forbidden, 'Unrelated users must not update task status.');

$forbidden = false;
try {
    $model->create(3, false, [
        'equipment_id' => 1, 'assigned_to' => 3, 'title' => 'Unauthorized',
        'description' => '', 'due_date' => null,
    ]);
} catch (DomainException) {
    $forbidden = true;
}
taskExpect($forbidden, 'Users must not create tasks for equipment they do not own.');

$invalidAssignee = false;
try {
    $model->create(1, false, [
        'equipment_id' => 1, 'assigned_to' => 4, 'title' => 'Admin assignment',
        'description' => '', 'due_date' => null,
    ]);
} catch (DomainException) {
    $invalidAssignee = true;
}
taskExpect($invalidAssignee, 'Administrators are not eligible as assignees.');

$invalidAssignee = false;
try {
    $model->create(1, false, [
        'equipment_id' => 1, 'assigned_to' => 5, 'title' => 'Banned assignee',
        'description' => '', 'due_date' => null,
    ]);
} catch (DomainException) {
    $invalidAssignee = true;
}
taskExpect($invalidAssignee, 'Banned users must not be assigned tasks.');

$model->delete(1, false, $id);
taskExpect($model->tasksFor(1, false) === [], 'The equipment owner should be able to delete a task.');
taskExpect((int) $db->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn() >= 3, 'Task actions should be recorded.');
echo "OK : tâche créée, visible par les seuls acteurs autorisés, assignée, mise à jour et supprimée.\n";
