<?php $isStats = $page === 'admin-residus-statistiques'; ?>
<section class="residu-hero<?= $admin ? ' residu-hero--admin' : '' ?>" data-residu-hero>
    <div class="residu-hero__image residu-art residu-art--paysage" aria-hidden="true"></div>
    <div class="residu-hero__shade"></div>
    <div class="residu-hero__leaves" aria-hidden="true"><i></i><i></i><i></i></div>
    <div class="residu-hero__body">
        <p class="residu-overline"><?= $admin ? 'Administration / Module C' : 'AgriGreen / Module C' ?></p>
        <h1><?= e($title) ?></h1>
        <p class="residu-hero__intro"><?= $isStats ? 'Suivez les publications et les demandes selon la période choisie.' : ($admin ? 'Consultez les annonces et les échanges associés avant de décider de leur visibilité.' : 'Trouvez des matières à valoriser et proposez vos résidus aux autres agriculteurs.') ?></p>
        <nav class="residu-hero__actions" aria-label="Navigation Résidus">
            <?php if ($admin): ?>
                <a class="<?= $isStats ? '' : 'residu-hero__primary' ?>" href="<?= e(route('admin-annonces')) ?>"<?= $isStats ? '' : ' aria-current="page"' ?>>Modération</a>
                <a class="<?= $isStats ? 'residu-hero__primary' : '' ?>" href="<?= e(route('admin-residus-statistiques')) ?>"<?= $isStats ? ' aria-current="page"' : '' ?>>Statistiques</a>
                <a href="<?= e(route('admin-residus-impact')) ?>">Impact environnemental</a>
                <a href="<?= e(route('admin-residus-qr')) ?>">Statistiques QR</a>
            <?php else: ?>
                <a class="residu-hero__primary" href="<?= e(route($page)) ?>#catalogue-residus">Explorer le catalogue</a>
                <a href="<?= e(route($page)) ?>#publier-residu">Publier une annonce</a>
                <a href="<?= e(route('residus-recommandations')) ?>">Recommandations</a>
            <?php endif; ?>
        </nav>
    </div>
</section>
<?php if (!$admin): ?>
<nav class="residu-jump" aria-label="Sections du module">
    <a href="<?= e(route($page)) ?>#catalogue-residus">Catalogue</a>
    <a href="<?= e(route($page)) ?>#mes-annonces">Mes annonces</a>
    <a href="<?= e(route($page)) ?>#demandes-envoyees">Demandes envoyées</a>
    <a href="<?= e(route($page)) ?>#demandes-recues">Demandes reçues</a>
</nav>
<?php endif; ?>
