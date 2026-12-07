<div class="residu-ui" data-c-module>
<section class="residu-panel" data-residus-catalogue>
<header class="residu-heading"><div><h1><?= e($title) ?></h1><p>Le score combine le type (40 %), la localisation (30 %) et la quantité disponible (30 %).</p></div></header>
<p><a href="<?= e(route('residus')) ?>">‹ Retour aux annonces</a></p>
<?php if ($context['error']): ?><p role="alert"><?= e($context['error']) ?></p><?php endif; ?>
<form method="get" action="index.php" class="residu-search" data-residus-search>
<input type="hidden" name="page" value="<?= e($page) ?>">
<div class="form-grid">
<label class="form-control">Type<input required name="type" maxlength="80" value="<?= e($type) ?>"></label>
<label class="form-control">Localisation<input required name="localisation" maxlength="150" value="<?= e($location) ?>"></label>
<label class="form-control">Quantité<input required name="quantite" type="number" min="0.01" step="0.01" max="9999999999.99" value="<?= e($amount) ?>"></label>
<label class="form-control">Unité<select name="unite"><?php foreach (AnnonceResidu::UNITS as $option): ?>
<option<?= $option === $unit ? ' selected' : '' ?>><?= e($option) ?></option><?php endforeach; ?></select></label>
</div>
<div class="residu-actions"><button class="primary-btn">Voir les recommandations</button>
<a class="outline-btn" data-residus-reset href="<?= e(route($page)) ?>">Réinitialiser</a></div>
</form>
<p class="residu-live" role="status" aria-live="polite" data-residus-search-status></p>
<div class="residu-skeleton" data-residu-skeleton aria-hidden="true" hidden><i></i><i></i><i></i></div>
<div data-residus-results><?php require __DIR__ . '/../../residus/recommendation-results.php'; ?></div>
</section></div>
<script src="public/js/residus.js" defer></script>
