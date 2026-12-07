<div class="residu-ui" data-c-module>
<section class="residu-panel" data-residus-stats data-impact data-initial="<?= e(json_encode($result, JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
<header class="residu-heading"><div><h1><?= e($title) ?></h1><p>Les demandes acceptées indiquent une attribution. La valorisation effective n’est pas mesurée.</p></div></header>
<p><a href="<?= e(route('admin-residus-statistiques')) ?>">‹ Statistiques des résidus</a></p>
<form class="residu-period" method="get" action="index.php" data-residus-period>
<input type="hidden" name="page" value="<?= e($page) ?>">
<div class="form-grid">
<label class="form-control">Du<input type="date" name="du" value="<?= e($from) ?>"></label>
<label class="form-control">Au<input type="date" name="au" value="<?= e($to) ?>"></label>
<label class="form-control">Type exact<input name="type" maxlength="80" value="<?= e($type) ?>"></label>
</div><button class="primary-btn">Appliquer</button></form>
<p class="residu-live" role="status" data-residus-chart-status><?= e($context['error']) ?></p>
<div class="residu-kpis">
<?php foreach (['publie'=>'Masse publiée','attribue'=>'Masse attribuée','disponible'=>'Masse disponible','taux'=>'Taux de valorisation estimé'] as $key=>$label): ?>
<div class="residu-kpi"><span><?= e($label) ?></span><strong data-metric="<?= e($key) ?>"><?= isset($result['totals'][$key]) ? e((string) $result['totals'][$key] . ($key === 'taux' ? ' %' : ' kg')) : '—' ?></strong></div>
<?php endforeach; ?>
</div>
<p class="residu-note">Annonces visibles, filtrées par date de publication. Les volumes sont exclus. Les attributions correspondent aux demandes acceptées de ces annonces, quelle que soit la date d’envoi.</p>
</section>
<?php foreach (['types'=>'Répartition par type', 'months'=>'Évolution par mois de publication'] as $key=>$label): ?>
<section class="residu-panel residu-chart">
<h2><?= e($label) ?></h2>
<div class="residu-chart__canvas"><canvas data-residus-chart="<?= e($key) ?>" aria-label="<?= e($label) ?>" role="img" hidden></canvas></div>
<ul class="residu-legend" data-residus-series="<?= e($key) ?>">
<?php foreach ($result[$key] ?? [] as $row): ?>
<li><?= e($row['label']) ?> · <?= e((string) $row['publie']) ?> kg publiés</li>
<?php endforeach; ?>
</ul>
<div class="residu-table-wrap">
<table class="residu-table"><thead><tr><th>Période ou type</th><th>Publiée (kg)</th><th>Attribuée (kg)</th><th>Disponible (kg)</th></tr></thead>
<tbody data-impact-table="<?= e($key) ?>">
<?php foreach ($result[$key] ?? [] as $row): ?><tr>
<th scope="row"><?= e($row['label']) ?></th>
<td data-label="Publiée (kg)"><?= e((string) $row['publie']) ?></td>
<td data-label="Attribuée (kg)"><?= e((string) $row['attribue']) ?></td>
<td data-label="Disponible (kg)"><?= e((string) $row['disponible']) ?></td>
</tr><?php endforeach; ?>
</tbody></table></div>
</section>
<?php endforeach; ?>
</div>
<script src="public/js/residus.js" defer></script>
