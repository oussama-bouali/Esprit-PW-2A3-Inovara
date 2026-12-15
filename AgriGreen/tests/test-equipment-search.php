<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Validation/InputValidator.php';
require dirname(__DIR__) . '/app/Validation/EquipementRules.php';
require_once dirname(__DIR__) . '/app/Models/EquipementModel.php';

function expectEquipmentSearch(bool $valid, string $message): void
{
    if (!$valid) {
        throw new RuntimeException($message);
    }
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, email TEXT)');
$db->exec('CREATE TABLE equipements (
    id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL, nom TEXT NOT NULL, type TEXT NOT NULL,
    etat TEXT NOT NULL, date_acquisition TEXT NOT NULL
)');
$db->exec('CREATE TABLE maintenances (id INTEGER PRIMARY KEY, equipement_id INTEGER NOT NULL)');
$db->exec("INSERT INTO users VALUES (1,'Farmer One','one@example.test'),(2,'Farmer Two','two@example.test')");
$db->exec("INSERT INTO equipements VALUES
    (1,1,'Tracteur 50','fixe','Opérationnel','2020-05-10'),
    (2,1,'Pulvérisateur','fixe','Maintenance prévue','2024-01-11'),
    (3,1,'Tracteur compact','roulant','Hors service','2022-03-01'),
    (4,2,'Tracteur pro','fixe','Opérationnel','2024-05-01')");

$model = new EquipementModel($db);
$options = $model->equipmentFilterOptions(1);
$all = $model->forUser(1);
expectEquipmentSearch(count($all) === 3, 'User listing should remain restricted to owned equipment.');
expectEquipmentSearch(count($model->forUser(1, ['q' => 'Tracteur'])) === 2, 'Search should match equipment names.');
expectEquipmentSearch((int) $model->forUser(1, ['q' => '2'])[0]['id'] === 2, 'Search should match the equipment ID reference.');

$filters = EquipementRules::filters([
    'q' => 'Pulvérisateur', 'type' => 'fixe', 'etat' => 'Maintenance prévue',
    'date_from' => '2024-01-01', 'date_to' => '2024-12-31',
], $options);
$combined = $model->forUser(1, $filters);
expectEquipmentSearch(count($combined) === 1 && (int) $combined[0]['id'] === 2, 'Keyword, type, state and acquisition range should combine.');
expectEquipmentSearch(
    count($model->forUser(1, ['date_from' => '2020-01-01', 'date_to' => '2022-12-31'])) === 2,
    'Acquisition date range should filter results.'
);
expectEquipmentSearch(count($model->allForAdmin(['type' => 'fixe'])) === 3, 'Admin search should include all owners.');
expectEquipmentSearch($options['types'] === ['fixe', 'roulant'], 'Filter options should come from the owner’s existing equipment values.');

$rejected = false;
try {
    EquipementRules::filters(['etat' => 'Inventé'], $options);
} catch (DomainException) {
    $rejected = true;
}
expectEquipmentSearch($rejected, 'Unknown status filters should be rejected.');

$rejected = false;
try {
    EquipementRules::filters(['date_from' => '2024-12-31', 'date_to' => '2024-01-01'], $options);
} catch (DomainException) {
    $rejected = true;
}
expectEquipmentSearch($rejected, 'An inverted acquisition range should be rejected.');

echo "OK: equipment search, combined filters, owner scope, admin scope and invalid filters.\n";
