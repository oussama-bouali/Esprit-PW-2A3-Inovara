<?php
$page = $context['page'];
$parcels = $context['parcelles'];
$crops = $context['cultures'];
$token = $context['token'];
$isCrop = in_array($page, ['cultures', 'ajouter-culture'], true);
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
$creating = in_array($page, ['ajouter-parcelle', 'ajouter-culture'], true)
    || ($isCrop && !$record && ($context['action'] ?? '') === 'create');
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
$cropPlaceholder = 'public/img/cultures/generique.webp';
$image = static function (array $row, string $type) use ($urls, $parcelPlaceholder, $cropPlaceholder): string {
    if (!empty($row[$type === 'carte' ? 'carte' : 'photo'])) {
        return $urls('fiche-media', ['type' => $type, 'id' => $row['id']]);
    }
    if ($type === 'culture') {
        $key = $row['illustration'] ?? ParcellePresentation::cropKey($row['nom'] ?? '');
        $illustration = ParcellePresentation::ILLUSTRATIONS[$key ?? ''] ?? null;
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
$recordActions = static function (array $row, string $entity, bool $archived = false) use ($token, $icon, $urls, $record): void {
    $target = $archived ? 'archives' : $entity;
    $detailLink = !$archived && $record !== null ? ['id' => $row['id']] : [];
    ?>
    <form class="ma-inline-form ma-record-actions" method="post" action="<?= e($urls($target, $detailLink)) ?>">
        <input type="hidden" name="csrf" value="<?= e($token) ?>">
        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
        <input type="hidden" name="type" value="<?= e($entity) ?>">
        <?php if ($archived): ?>
            <button class="ma-btn ma-btn--light" name="action" value="restore"><?= $icon('restore') ?> Restaurer</button>
        <?php else: ?>
            <button class="ma-btn ma-btn--danger" name="action" value="archive"><?= $icon('archive') ?> Archiver</button>
        <?php endif; ?>
        <details class="ma-delete">
            <summary class="ma-btn ma-btn--danger"><?= $icon('delete') ?> Supprimer</summary>
            <div class="ma-delete-confirm">
                <p>Supprimer définitivement « <?= e($row['nom']) ?> » ?</p>
                <button class="ma-btn ma-btn--danger" name="action" value="<?= $archived ? 'delete' : 'delete-active' ?>">Confirmer la suppression</button>
            </div>
        </details>
    </form>
    <?php
};
$title = match (true) {
    $editing => $isCrop ? 'Modifier la culture' : 'Modifier la parcelle',
    $creating => $isCrop ? 'Ajouter une culture' : 'Ajouter une parcelle',
    $record !== null => $record['nom'],
    default => $context['title'],
};
$active = $isCrop && $creating ? 'ajouter-culture' : $page;
$nav = [
    'parcelles' => ['grid_view', 'Mes parcelles'],
    'ajouter-parcelle' => ['add_circle', 'Ajouter une parcelle'],
    'cultures' => ['potted_plant', 'Mes cultures'],
    'ajouter-culture' => ['add_circle', 'Ajouter une culture'],
    'statistiques' => ['bar_chart', 'Statistiques'],
    'archives' => ['inventory_2', 'Archives'],
    'parametres' => ['settings', 'Paramètres'],
];
?>
<!doctype html>
<html lang="<?= e(currentLang()) ?>">
<head>
    <?php require __DIR__ . '/../../workspace/head.php'; ?>
    <link rel="stylesheet" href="<?= e(asset('public/css/parcelles.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('public/css/module-themes.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('public/css/dark-mode.css')) ?>">
</head>
<body class="workspace ma<?= $isCrop ? ' ma-crop-page' : '' ?>" id="haut" data-module-page="<?= e($page) ?>">
<?php require __DIR__ . '/../includes/stitch/ambient.php'; ?>
<a class="skip-content" href="#contenu">Aller au contenu</a>
<?php require __DIR__ . '/../../workspace/header.php'; ?>

<main class="space-main ma-unified-main" id="contenu">
    <section class="hero ag-mod-hero" data-hero="parcelles">
        <div class="eyebrow">Accueil › Parcelles &amp; Cultures</div>
        <h1><?= e($title) ?></h1>
        <p><?= $isCrop
            ? 'Suivez vos plantations, stades de croissance, superficies occupées et récoltes.'
            : 'Cartographiez vos parcelles agricoles, pilotez l’occupation des sols et suivez vos rendements.' ?></p>
    </section>

    <nav class="ma-unified-tabs" aria-label="Navigation Parcelles et cultures">
        <?php foreach ($nav as $destination => [$glyph, $label]):
            if ($destination === 'parametres') continue;
        ?>
            <a class="ma-unified-tab <?= $active === $destination ? 'is-active' : '' ?>" href="<?= $urls($destination) ?>" <?= $active === $destination ? 'aria-current="page"' : '' ?>>
                <?= $icon($glyph) ?><span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="ma-unified-content">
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
    </div>
</main>

<?php require __DIR__ . '/../../workspace/footer.php'; ?>
<script type="module" src="<?= e(asset('public/js/parcelles.js')) ?>"></script>
<?php require __DIR__ . '/../includes/scripts.php'; ?>
</body>
</html>
