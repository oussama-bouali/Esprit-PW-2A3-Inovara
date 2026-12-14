<?php
$metrics = [
    'annonces' => 'Total annonces', 'publiees' => 'Publiées', 'fermees' => 'Fermées',
    'masquees' => 'Masquées', 'demandes' => 'Total demandes', 'attente' => 'En attente',
    'acceptees' => 'Acceptées', 'refusees' => 'Refusées', 'taux' => 'Taux d’acceptation',
];
$values = $stats ? [
    'annonces' => $stats['ann']['total'], 'publiees' => $stats['ann']['publiees'],
    'fermees' => $stats['ann']['fermees'], 'masquees' => $stats['ann']['masquees'],
    'demandes' => array_sum($stats['dem']), 'attente' => $stats['dem'][DemandeResidu::PENDING],
    'acceptees' => $stats['dem'][DemandeResidu::ACCEPTED], 'refusees' => $stats['dem'][DemandeResidu::REJECTED],
    'taux' => $stats['rate'] === null ? '—' : $stats['rate'] . ' %',
] : [];
$series = [
    'demandes' => 'Statuts des demandes', 'monthly' => 'Annonces par mois', 'types' => 'Annonces par type',
];
$icons = ['annonces'=>'▤','publiees'=>'↗','fermees'=>'◼','masquees'=>'◐','demandes'=>'↔',
    'attente'=>'◷','acceptees'=>'✓','refusees'=>'×','taux'=>'%'];
?>
<div class="residu-ui" data-c-module>
<?php require __DIR__ . '/../../residus/hero.php'; ?>
<section class="residu-panel residu-dashboard" data-residus-stats data-initial="<?= e(json_encode($stats, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
<header class="residu-heading"><div><h2>Indicateurs d’activité</h2><p>Publications, demandes et décisions selon la période.</p></div><?php
  $exportXlsxUrl = route('admin-residus-statistiques') . '&export=xlsx';
  $exportCsvUrl = route('admin-residus-statistiques') . '&export=csv';
  require __DIR__ . '/../../partials/export-buttons.php';
?></header>
<form method="get" action="index.php" class="residu-period" data-residus-period>
    <input type="hidden" name="page" value="<?= e($page) ?>">
    <div class="form-grid">
        <label class="form-control">Du<input type="date" name="du" value="<?= e($from) ?>"></label>
        <label class="form-control">Au<input type="date" name="au" value="<?= e($to) ?>"></label>
    </div>
    <button class="primary-btn">Appliquer la période</button>
</form>
<p class="residu-live" role="status" aria-live="polite" data-residus-chart-status><?= e($context['error']) ?></p>
<div class="residu-kpis">
<?php foreach ($metrics as $key => $label): ?>
    <div class="residu-kpi" data-kpi="<?= e($key) ?>"><div class="residu-kpi__mark" aria-hidden="true"><?= e($icons[$key]) ?></div><span><?= e($label) ?></span><strong data-metric="<?= e($key) ?>"><?= e((string) ($values[$key] ?? '—')) ?></strong></div>
<?php endforeach; ?>
</div>
<p class="residu-note">Taux = demandes acceptées ÷ (acceptées + refusées). Les annonces sans date connue figurent dans le total sans filtre, sans mois attribué.</p>
</section>
<div class="residu-charts">
<?php foreach ($series as $key => $label): ?>
<section class="residu-panel residu-chart" data-residu-reveal>
    <header class="residu-heading"><h2><?= e($label) ?></h2></header>
    <div class="residu-chart__canvas"><canvas data-residus-chart="<?= e($key) ?>" aria-label="<?= e($label) ?>" role="img" hidden></canvas></div>
    <ul class="residu-legend" data-residus-series="<?= e($key) ?>">
    <?php
    $rows = $stats[$key] ?? [];
    if ($key === 'demandes' && $stats) {
        $rows = [];
        foreach ($stats['dem'] as $name => $total) $rows[] = ['label' => $name, 'total' => $total];
    }
    ?>
    <?php if (!$rows): ?><li>Aucune donnée.</li><?php endif; ?>
    <?php foreach ($rows as $row): ?><li><?= e((string) $row['label']) ?> · <?= (int) $row['total'] ?></li><?php endforeach; ?>
    </ul>
</section>
<?php endforeach; ?>
</div>
</div>
<?php
$localChart = 'public/vendor/chart.umd.min.js';
$chartUrl = is_file(dirname(__DIR__, 4) . '/' . $localChart)
    ? $localChart : 'https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js';
?>
<script src="<?= e($chartUrl) ?>" integrity="sha384-jb8JQMbMoBUzgWatfe6COACi2ljcDdZQ2OxczGA3bGNeWe+6DChMTBJemed7ZnvJ" crossorigin="anonymous" defer></script>
<script src="public/js/residus.js" defer></script>
