<div class="residu-ui" data-c-module>
<section class="residu-panel">
<h1>Statistiques QR</h1>
<p>Une visite est comptée par navigateur, annonce et jour. Ce lien peut aussi être partagé sans scan physique.</p>
<form method="get" action="index.php" class="residu-period">
<input type="hidden" name="page" value="<?= e($page) ?>">
<div class="form-grid">
<label class="form-control">Du<input type="date" name="du" value="<?= e($from) ?>"></label>
<label class="form-control">Au<input type="date" name="au" value="<?= e($to) ?>"></label>
<label class="form-control">Annonce<input name="id" type="number" min="1" value="<?= $id ?? '' ?>"></label>
<label class="form-control">Type<input name="type" maxlength="80" value="<?= e($type) ?>"></label>
</div><button class="primary-btn">Appliquer</button></form>
<div class="residu-kpis">
<?php foreach (['codes' => ['Annonces avec QR', $qrConfigured ? $data['codes'] : 'Configuration requise'],
    'visites'=>['Visites QR',$data['totals']['visites']], 'demandes'=>['Demandes attribuées au QR',$data['totals']['demandes']],
    'acceptees'=>['Demandes acceptées',$data['totals']['acceptees']],
    'taux'=>['Taux de conversion',$data['totals']['taux'] === null ? '—' : $data['totals']['taux'].' %']] as [$label,$number]): ?>
<div class="residu-kpi"><span><?= e($label) ?></span><strong><?= e((string) $number) ?></strong></div>
<?php endforeach; ?>
</div>
<p>Conversion : visites distinctes ayant produit au moins une demande dans les 24 h, divisées par les visites de la période. Les générations PDF sont comptées par date de génération.</p>
</section>
<?php foreach (['jours'=>'Visites par jour','mois'=>'Visites par mois','types'=>'Visites par type','annonces'=>'Annonces les plus consultées','affiches'=>'Affiches générées par format'] as $key=>$label): ?>
<section class="residu-panel"><h2><?= e($label) ?></h2>
<?php if (!$data['series'][$key]): ?><p>Aucune donnée.</p><?php else: ?>
<canvas data-qr-chart="<?= e(json_encode($data['series'][$key], JSON_THROW_ON_ERROR)) ?>" aria-label="<?= e($label) ?>" hidden></canvas>
<ul><?php foreach ($data['series'][$key] as $point): ?><li><?= e($point['label']) ?> · <?= (int) $point['total'] ?></li><?php endforeach; ?></ul>
<?php endif; ?></section>
<?php endforeach; ?>
</div><script src="public/js/residus-share.js" defer></script>
