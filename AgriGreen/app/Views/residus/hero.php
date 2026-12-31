<?php $isStats = $page === 'admin-residus-statistiques'; ?>
<section class="hero ag-mod-hero residu-unified-hero<?= $admin ? ' residu-unified-hero--admin' : '' ?>" data-hero="residus" data-residu-hero>
    <div class="eyebrow"><?= $admin ? 'Administration › Résidus agricoles' : 'Accueil › Résidus agricoles' ?></div>
    <h1><?= e($title) ?></h1>
    <p><?= $isStats
        ? 'Suivez les publications et les demandes selon la période choisie.'
        : ($admin
            ? 'Consultez les annonces et les échanges associés avant de décider de leur visibilité.'
            : 'Valorisez vos sous-produits agricoles, explorez le catalogue local et échangez directement entre agriculteurs.') ?></p>
    <nav class="residu-unified-actions" aria-label="Navigation Résidus">
        <?php if ($admin): ?>
            <a class="<?= $isStats ? 'outline-btn' : 'primary-btn' ?>" href="<?= e(route('admin-annonces')) ?>"<?= $isStats ? '' : ' aria-current="page"' ?>>Modération</a>
            <a class="<?= $isStats ? 'primary-btn' : 'outline-btn' ?>" href="<?= e(route('admin-residus-statistiques')) ?>"<?= $isStats ? ' aria-current="page"' : '' ?>>Statistiques</a>
            <a class="outline-btn" href="<?= e(route('admin-residus-impact')) ?>">Impact environnemental</a>
        <?php else: ?>
            <a class="primary-btn" href="<?= e(route($page)) ?>#catalogue-residus">Explorer le catalogue</a>
            <a class="outline-btn" href="<?= e(route($page)) ?>#publier-residu">Publier une annonce</a>
            <a class="outline-btn" href="<?= e(route('residus-recommandations')) ?>">Recommandations</a>
            <a class="outline-btn" href="<?= e(route('residus-statistiques')) ?>">Mes statistiques</a>
        <?php endif; ?>
    </nav>
</section>
<?php if (!$admin): ?>
<nav class="residu-jump residu-unified-jump" aria-label="Sections du module">
    <a href="<?= e(route($page)) ?>#catalogue-residus">Catalogue</a>
    <a href="<?= e(route($page)) ?>#mes-annonces">Mes annonces</a>
    <a href="<?= e(route($page)) ?>#demandes-envoyees">Demandes envoyées</a>
    <a href="<?= e(route($page)) ?>#demandes-recues">Demandes reçues</a>
</nav>
<?php endif; ?>
