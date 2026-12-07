<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/Models/ResidusAdvanced.php';

$db = database();
if (PHP_SAPI !== 'cli' || !preg_match('/^agrigreen_module_c_s12_test(?:_[a-z0-9_]+)?$/',
    (string) $db->query('SELECT DATABASE()')->fetchColumn())) {
    throw new RuntimeException('Utilisez uniquement la base isolée du Module C.');
}
$repository = new ResidusRepository($db);
if (($argv[1] ?? '') === 'accept-worker') {
    echo "READY\n";
    try {
        $repository->changeDemand((int) $argv[2], (int) $argv[3], 'accept', null);
        echo "ACCEPTED\n";
    } catch (DomainException $error) {
        if (!str_contains($error->getMessage(), 'quantité disponible')) throw $error;
        echo "STOCK\n";
    }
    exit;
}
function verify(bool $valid, string $message): void {
    if (!$valid) throw new RuntimeException($message);
}
$suffix = bin2hex(random_bytes(5));
$type = 'Paille ' . $suffix;
$users = new UserController($db);
$ids = [];
foreach (['owner','first','second'] as $role) {
    $name = $role . '_' . $suffix;
    $email = $name . '@example.test';
    $users->create(new UserModel($name, $email, 'user', bin2hex(random_bytes(16))));
    $ids[$role] = (int) $users->byEmail($email)['id'];
}
function publish(PDO $db, ResidusRepository $repository, int $owner, string $type, string $amount, string $unit, string $place): int {
    $repository->publish($owner, new AnnonceResidu($type, $type, $amount, $unit, $place));
    $id = (int) $db->lastInsertId();
    $db->prepare("UPDATE residu_annonces SET publie_le='2026-11-15 00:00:00' WHERE id=?")->execute([$id]);
    return $id;
}
$source = publish($db, $repository, $ids['owner'], $type, '0.01', 't', 'Sfax');
// Requests use the listing's unit and precision. Use kilograms for the race.
$race = publish($db, $repository, $ids['owner'], $type, '10', 'kg', 'Sfax');
$demandIds = [];
$findDemand = $db->prepare('SELECT id FROM residu_demandes WHERE annonce_id=? AND demandeur_id=?');
foreach (['first','second'] as $key) {
    $repository->changeDemand($ids[$key], $race, 'request', new DemandeResidu('6', 'Test concurrence'));
    $findDemand->execute([$race, $ids[$key]]);
    $demandIds[] = (int) $findDemand->fetchColumn();
}
$workers = [];
$db->beginTransaction();
try {
    $db->query('SELECT id FROM residu_annonces WHERE id=' . $race . ' FOR UPDATE');
    foreach ($demandIds as $id) {
        $process = proc_open([PHP_BINARY, __FILE__, 'accept-worker', (string) $ids['owner'], (string) $id],
            [1 => ['pipe','w'], 2 => ['pipe','w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Impossible de lancer le processus de test.');
        $workers[] = [$process, $pipes];
        verify(trim((string) fgets($pipes[1])) === 'READY', 'Worker failed to initialize');
    }
    usleep(200000);
} finally {
    $db->rollBack();
}
$outcomes = [];
foreach ($workers as [$process, $pipes]) {
    $outcomes[] = trim(stream_get_contents($pipes[1]));
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    verify(proc_close($process) === 0 && $errors === '', 'Worker error: ' . $errors);
}
sort($outcomes);
verify($outcomes === ['ACCEPTED','STOCK'], 'Stock race: ' . json_encode($outcomes));
$advanced = new ResidusAdvanced($db);
$view = $advanced->impact('2026-11-01', '2026-11-30', $type);
verify((float) $view['totals']['publie'] === 20.0 && (float) $view['totals']['attribue'] === 6.0
    && (float) $view['totals']['disponible'] === 14.0 && $view['totals']['taux'] === 30.0, 'Incorrect impact totals');
verify(count($view['months']) === 1 && $view['months'][0]['label'] === '2026-11', 'Incorrect month');
verify($advanced->impact('2000-01-01', '2000-01-02', $type)['totals']['taux'] === null, 'Empty rate');
$volume = publish($db, $repository, $ids['owner'], $type, '300', 'L', 'Sfax');
$own = publish($db, $repository, $ids['first'], $type, '10', 'kg', 'Sfax');
$hidden = publish($db, $repository, $ids['owner'], $type, '10', 'kg', 'Sfax');
$closed = publish($db, $repository, $ids['owner'], $type, '10', 'kg', 'Sfax');
$used = publish($db, $repository, $ids['owner'], $type, '10', 'kg', 'Sfax');
$repository->moderate($hidden, true);
$repository->changeListing($ids['owner'], $closed, 'close', null);
$repository->changeDemand($ids['second'], $used, 'request', new DemandeResidu('10', 'Test épuisé'));
$findDemand->execute([$used, $ids['second']]);
$usedDemand = (int) $findDemand->fetchColumn();
$repository->changeDemand($ids['owner'], $usedDemand, 'accept', null);
$ranked = $advanced->recommendations($ids['first'], $type, 'Sfax', '7', 'kg');
$byId = array_column($ranked, null, 'id');
verify((int) $ranked[0]['id'] === $source && (int) $byId[$source]['score'] === 100, 'Ranking or mass conversion');
verify((int) $byId[$race]['score'] === 70 && (int) $byId[$volume]['score'] === 70 && !$byId[$volume]['unite_ok'], 'Insufficient or incompatible');
foreach ([$own,$hidden,$closed,$used] as $excluded) verify(!isset($byId[$excluded]), 'Ineligible listing returned');
verify((int) $advanced->recommendations($ids['first'], $type, 'Sfax', '0.25', 'm³')[0]['id'] === $volume, 'Volume conversion');
verify((float) $advanced->impact('2026-11-01', '2026-11-30', $type)['totals']['publie'] === 30.0, 'Volume or hidden/exhausted publication counted');
echo "Advanced impact, conversions, exclusions, and simultaneous acceptance OK.\n";
