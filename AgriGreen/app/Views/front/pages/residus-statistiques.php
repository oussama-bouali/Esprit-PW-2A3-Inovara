<?php
require_once __DIR__ . '/../../residus/presentation.php';
$metrics = [
    'annonces' => ['▤', 'Mes annonces', $stats['ann']['total'] ?? '—'],
    'publiees' => ['↗', 'Publiées', $stats['ann']['publiees'] ?? '—'],
    'fermees' => ['◼', 'Fermées', $stats['ann']['fermees'] ?? '—'],
    'masquees' => ['◐', 'Masquées', $stats['ann']['masquees'] ?? '—'],
    'demandes' => ['↔', 'Demandes reçues', $stats ? array_sum($stats['dem']) : '—'],
    'attente' => ['◷', 'En attente', $stats['dem'][DemandeResidu::PENDING] ?? '—'],
    'acceptees' => ['✓', 'Acceptées', $stats['dem'][DemandeResidu::ACCEPTED] ?? '—'],
    'refusees' => ['×', 'Refusées', $stats['dem'][DemandeResidu::REJECTED] ?? '—'],
    'taux' => ['%', 'Taux d’acceptation', isset($stats['rate']) ? $stats['rate'] . ' %' : '—'],
];
$series = ['demandes' => 'Statuts des demandes', 'monthly' => 'Annonces par mois', 'types' => 'Annonces par type'];
$amount = static fn(mixed $value): string => rtrim(rtrim(number_format((float) $value, 2, ',', ' '), '0'), ',');
?>
<div class="residu-ui" data-c-module>
<section class="hero ag-mod-hero residu-unified-hero" data-hero="residus">
    <div class="eyebrow">Accueil › Résidus agricoles</div>
    <h1><?= e($title) ?></h1>
    <p>Suivez vos annonces, les demandes reçues et les résultats de vos affiches.</p>
    <nav class="residu-unified-actions" aria-label="Navigation Résidus">
        <a class="outline-btn" href="<?= e(route('residus')) ?>">Retour aux résidus</a>
    </nav>
</section>
<section class="residu-panel residu-dashboard" data-residus-stats data-initial="<?= e(json_encode($stats, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
<header class="residu-heading"><div><h2>Indicateurs d’activité</h2><p>Vos publications et les demandes reçues selon la période.</p></div></header>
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
<?php foreach ($metrics as $key => [$icon, $label, $value]): ?>
    <div class="residu-kpi" data-kpi="<?= e($key) ?>"><div class="residu-kpi__mark" aria-hidden="true"><?= $icon ?></div><span><?= e($label) ?></span><strong data-metric="<?= e($key) ?>"><?= e((string) $value) ?></strong></div>
<?php endforeach; ?>
</div>
<p class="residu-note">Taux = demandes acceptées ÷ (acceptées + refusées).</p>
</section>
<div class="residu-charts">
<?php foreach ($series as $key => $label): ?>
<section class="residu-panel residu-chart">
    <header class="residu-heading"><h2><?= e($label) ?></h2></header>
    <div class="residu-chart__canvas"><canvas data-residus-chart="<?= e($key) ?>" aria-label="<?= e($label) ?>" role="img" hidden></canvas></div>
    <ul class="residu-legend" data-residus-series="<?= e($key) ?>"><li>Aucune donnée.</li></ul>
</section>
<?php endforeach; ?>
</div>
<section class="residu-panel">
<header class="residu-heading"><div><h2>Bilan par annonce</h2><p>Stock, demandes et affiches, toutes périodes confondues.</p></div></header>
<?php if (!$listings): ?>
<div class="residu-empty"><span aria-hidden="true">+</span><h3>Vous n’avez publié aucune annonce.</h3><a class="outline-btn" href="<?= e(route('residus')) ?>#publier-residu">Publier ma première annonce</a></div>
<?php else: ?>
<?php foreach ($totals as $unit => $total): ?>
<div class="residu-kpis">
<?php foreach (['publie' => 'Quantité publiée', 'attribue' => 'Quantité attribuée', 'disponible' => 'Quantité disponible'] as $key => $label): ?>
    <div class="residu-kpi"><span><?= e($label) ?></span><strong><?= e($amount($total[$key]) . ' ' . $unit) ?></strong></div>
<?php endforeach; ?>
</div>
<?php endforeach; ?>
<div class="residu-table-wrap" style="margin-top:14px" tabindex="0" role="region" aria-label="Bilan par annonce">
<table class="residu-table">
<thead><tr><th scope="col">Annonce</th><th scope="col">Disponible</th><th scope="col">Attribuée</th><th scope="col">Demandes</th><th scope="col">Vues par QR</th><th scope="col">Refus par QR</th><th scope="col">Affiche</th></tr></thead>
<tbody>
<?php foreach ($listings as $row): ?>
<tr>
    <th scope="row"><a href="<?= e(route('residus') . '&id=' . (int) $row['id']) ?>"><?= e($row['titre']) ?></a><small><?= e($row['type']) ?></small><?php residuBadge($row['statut'], (bool) $row['masquee']); ?></th>
    <td data-label="Disponible"><?= e($amount($row['disponible']) . ' ' . $row['unite']) ?></td>
    <td data-label="Attribuée"><?= e($amount($row['attribue']) . ' ' . $row['unite']) ?></td>
    <td data-label="Demandes"><?= (int) $row['demandes'] ?></td>
    <td data-label="Vues par QR"><?= (int) $row['vues'] ?></td>
    <td data-label="Refus par QR"><?= (int) $row['refus'] ?></td>
    <td><?php if (AnnonceResidu::isPublic($row)): ?><a class="outline-btn" href="<?= e(route('residus-affiche') . '&id=' . (int) $row['id']) ?>">Créer l’affiche</a><?php else: ?>—<?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<p class="residu-note">« Vues par QR » compte les agriculteurs différents qui ont ouvert l’annonce depuis une affiche.</p>
<?php endif; ?>
</section>
</div>
<script src="<?= e(asset('public/vendor/chart.umd.min.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/residus.js')) ?>" defer></script>
