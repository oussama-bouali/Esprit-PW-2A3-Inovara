<?php
$page = $context['page'];
$parcels = $context['parcelles'];
$crops = $context['cultures'];
$token = $context['token'];
$isCrop = $page === 'cultures';
$table = $isCrop ? 'cultures' : 'parcelles';
$listPage = $isCrop ? 'cultures' : 'parcelles';
$records = array_column($isCrop ? $crops : $parcels, null, 'id');
$requested = $_GET['modifier'] ?? $_GET['id'] ?? null;
$record = null;
if (in_array($page, ['parcelles', 'cultures'], true) && $requested !== null) {
    $id = filter_var($requested, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $record = $id ? ($records[$id] ?? null) : null;
    if ($record === null) {
        stopPage(404, 'Cet élément est indisponible.');
    }
}
$editing = $record !== null && isset($_GET['modifier']);
$creating = $page === 'ajouter-parcelle' || ($isCrop && !$record && (isset($_GET['ajouter']) || ($context['action'] ?? '') === 'create'));
$urls = static fn(string $key, array $query = []): string => route($key) . ($query ? '&' . http_build_query($query) : '');
$icon = static fn(string $name): string => '<span class="material-symbols-outlined ma-icon" aria-hidden="true">' . e($name) . '</span>';
$area = static fn(mixed $number): string => number_format((float) $number, 2, ',', ' ');
$date = static fn(?string $value): string => $value ? (new DateTimeImmutable($value))->format('d/m/Y') : '—';
$parcelsById = array_column($parcels, null, 'id');
$occupied = [];
$cropsByParcel = [];
foreach ($crops as $crop) {
    $parcelId = (int) $crop['parcelle_id'];
    $occupied[$parcelId] = ($occupied[$parcelId] ?? 0) + (float) $crop['superficie'];
    $cropsByParcel[$parcelId][] = $crop;
}
$parcelPlaceholder = 'public/stitch/assets/images/' . rawurlencode('Vallée agricole et oliveraie ensoleillée.png');
$cropPlaceholder = 'public/stitch/assets/images/paille-ble.webp';
$image = static function (array $row, string $type) use ($urls, $parcelPlaceholder, $cropPlaceholder): string {
    if (!empty($row[$type === 'carte' ? 'carte' : 'photo'])) {
        return $urls('fiche-media', ['type' => $type, 'id' => $row['id']]);
    }
    if ($type === 'culture') {
        $illustration = ParcellePresentation::ILLUSTRATIONS[$row['illustration'] ?? ''] ?? null;
        return $illustration[1] ?? $cropPlaceholder;
    }
    return $parcelPlaceholder;
};
$status = static function (?string $value, string $entity) use ($icon): string {
    $value ??= 'production';
    $label = ParcellePresentation::STATUTS[$entity][$value] ?? ParcellePresentation::STATUTS[$entity]['production'];
    $symbol = match ($value) { 'preparation' => 'schedule', 'jachere' => 'landscape', 'recoltee' => 'inventory_2', default => 'check_circle' };
    return '<span class="ma-status ma-status--' . e($value) . '">' . $icon($symbol) . e($label) . '</span>';
};
$archiveButton = static function (array $row, string $entity, bool $archived = false) use ($token, $icon, $urls): void {
    $target = $archived ? 'archives' : $entity;
    ?>
    <form class="ma-inline-form" method="post" action="<?= e($urls($target)) ?>">
        <input type="hidden" name="csrf" value="<?= e($token) ?>">
        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
        <input type="hidden" name="type" value="<?= e($entity) ?>">
        <?php if ($archived): ?>
            <button class="ma-btn ma-btn--light" name="action" value="restore"><?= $icon('restore') ?> Restaurer</button>
            <details class="ma-delete"><summary>Supprimer</summary>
                <button class="ma-btn ma-btn--danger" name="action" value="delete"><?= $icon('delete') ?> Confirmer la suppression</button>
            </details>
        <?php else: ?>
            <button class="ma-btn ma-btn--danger" name="action" value="archive"><?= $icon('archive') ?> Archiver</button>
        <?php endif; ?>
    </form>
    <?php
};
$title = match (true) {
    $editing => $isCrop ? 'Modifier la culture' : 'Modifier la parcelle',
    $creating => $isCrop ? 'Ajouter une culture' : 'Ajouter une parcelle',
    $record !== null => $record['nom'],
    default => $context['title'],
};
$active = $page === 'ajouter-parcelle' ? 'ajouter-parcelle' : $page;
$nav = [
    'parcelles' => ['grid_view', 'Mes parcelles'],
    'ajouter-parcelle' => ['add_circle', 'Ajouter une parcelle'],
    'cultures' => ['potted_plant', 'Mes cultures'],
    'statistiques' => ['bar_chart', 'Statistiques'],
    'archives' => ['inventory_2', 'Archives'],
];
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#135637">
    <title><?= e($title) ?> · AgriGreen</title>
    <link rel="icon" href="public/img/01_logo_agrigreen.png">
    <?php require __DIR__ . '/../includes/stitch/fonts.php'; ?>
    <link rel="stylesheet" href="public/css/parcelles.css">
    <script src="public/js/parcelles.js" defer></script>
</head>
<body class="ma">
<a class="ma-skip" href="#contenu">Aller au contenu</a>
<div class="ma-shell">
    <aside class="ma-rail">
        <a class="ma-brand" href="<?= $urls('agriculteur') ?>">
            <span class="ma-logo"><?= $icon('eco') ?></span>
            <span><small>AGRIGREEN</small><strong>Parcelles &amp; cultures</strong></span>
        </a>
        <nav class="ma-nav" aria-label="Parcelles et cultures">
            <?php foreach ($nav as $destination => [$glyph, $label]): ?>
                <a href="<?= $urls($destination) ?>" <?= $active === $destination ? 'aria-current="page"' : '' ?>>
                    <?= $icon($glyph) ?><span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="ma-rail-photo">
            <img src="<?= e($parcelPlaceholder) ?>" alt="" width="360" height="370">
            <a href="<?= $urls('agriculteur') ?>"><?= $icon('arrow_back') ?><span>Mon exploitation</span></a>
        </div>
        <form class="ma-logout" method="post" action="<?= $urls('deconnexion') ?>">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <button type="submit"><?= $icon('logout') ?> Déconnexion</button>
        </form>
    </aside>
    <main class="ma-main" id="contenu">
        <?php if ($context['error']): ?><p class="ma-notice ma-notice--error" role="alert"><?= $icon('error') ?><?= e($context['error']) ?></p><?php endif; ?>
        <?php if ($context['flash']): ?><p class="ma-notice" role="status"><?= $icon('check_circle') ?><?= e($context['flash']) ?></p><?php endif; ?>
        <?php
        $view = match (true) {
            $editing || $creating => 'form',
            $record !== null => 'detail',
            $page === 'statistiques' || $page === 'archives' => 'summary',
            default => 'list',
        };
        require __DIR__ . '/module-a/' . $view . '.php';
        ?>
    </main>
</div>
</body>
</html>
