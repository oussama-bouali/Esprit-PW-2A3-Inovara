<section class="residu-panel" id="catalogue-residus" data-residus-catalogue>
<header class="residu-heading"><div><h2><?= $admin ? 'Annonces à consulter' : 'Catalogue des résidus' ?></h2><p>Filtrez les annonces par matière, localisation ou quantité.</p></div></header>
<form method="get" action="index.php" class="residu-search" data-residus-search>
    <input type="hidden" name="page" value="<?= e($page) ?>">
    <div class="residu-search__main">
        <label class="form-control residu-search__title">Titre de l’annonce
            <span class="residu-search__input"><span aria-hidden="true">⌕</span><input name="titre" maxlength="120" placeholder="Ex. paille de blé" value="<?= e($filters['titre'] ?? '') ?>"></span>
        </label>
        <div class="residu-actions"><button class="primary-btn">Rechercher</button>
        <a class="outline-btn" data-residus-reset href="<?= e(route($page)) ?>">Réinitialiser</a></div>
    </div>
    <details class="residu-filter-details"<?= (!$admin && !array_filter(array_intersect_key($filters, array_flip(['type','localisation','min','max'])))) ? '' : ' open' ?>>
        <summary>Filtres avancés</summary>
        <div class="form-grid">
        <?php foreach (['type' => ['Type de résidu',80], 'localisation' => ['Localisation',150]] as $name => [$label,$length]): ?>
            <label class="form-control"><?= e($label) ?><input name="<?= e($name) ?>" maxlength="<?= $length ?>" value="<?= e($filters[$name] ?? '') ?>"></label>
        <?php endforeach; ?>
            <label class="form-control">Quantité minimale<input type="number" name="min" min="0.01" step="0.01" value="<?= e($filters['min'] ?? '') ?>"></label>
            <label class="form-control">Quantité maximale<input type="number" name="max" min="0.01" step="0.01" value="<?= e($filters['max'] ?? '') ?>"></label>
            <label class="form-control">Unité<select name="unite">
            <?php foreach (AnnonceResidu::UNITS as $unit): ?><option<?= ($filters['unite'] ?? 'kg') === $unit ? ' selected' : '' ?>><?= e($unit) ?></option><?php endforeach; ?>
            </select></label>
            <label class="form-control">Date de publication<select name="tri">
                <option value="recent">Plus récentes</option>
                <option value="ancien"<?= ($filters['tri'] ?? '') === 'ancien' ? ' selected' : '' ?>>Plus anciennes</option>
            </select></label>
            <?php if ($admin): ?><label class="form-control">Statut<select name="statut">
            <?php foreach ([''=>'Tous','publiee'=>'Publiée','fermee'=>'Fermée','masquee'=>'Masquée'] as $value=>$label): ?>
                <option value="<?= e($value) ?>"<?= ($filters['statut'] ?? '') === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
            </select></label><?php endif; ?>
        </div>
    </details>
</form>
<p class="residu-live" role="status" aria-live="polite" data-residus-search-status></p>
<div class="residu-skeleton" data-residu-skeleton aria-hidden="true" hidden><i></i><i></i><i></i></div>
<div data-residus-results><?php require __DIR__ . '/catalogue.php'; ?></div>
</section>
