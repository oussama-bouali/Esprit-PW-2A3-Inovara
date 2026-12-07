<?php
require_once __DIR__ . '/presentation.php';
$linkFor = static function (int $number) use ($page, $filters): string {
    return '?' . http_build_query(['page' => $page, ...$filters, 'p' => $number]);
};
?>
<p class="residu-result-count"><?= (int) $catalogue['count'] ?> résultat(s)</p>
<?php if (!$catalogue['rows']): ?>
<div class="residu-empty"><span aria-hidden="true">⌕</span><h3>Aucun résultat.</h3><p>Essayez un autre terme ou élargissez les filtres.</p></div>
<?php elseif ($admin): ?>
<div class="residu-table-wrap" tabindex="0" role="region" aria-label="Tableau des annonces">
<table class="residu-table">
    <thead><tr><th scope="col">Annonce</th><th scope="col">Agriculteur</th><th scope="col">Disponible</th><th scope="col">Statut</th><th scope="col">Demandes</th><th scope="col">Action</th></tr></thead>
    <tbody>
    <?php foreach ($catalogue['rows'] as $row): ?>
    <tr>
        <th scope="row"><a href="<?= e(route($page) . '&id=' . (int) $row['id']) ?>"><?= e($row['titre']) ?></a>
            <small><?= e($row['type']) ?> · <?= e($row['localisation']) ?><br><?= e($row['publie_le'] ? substr($row['publie_le'], 0, 10) : 'Date inconnue') ?></small></th>
        <td data-label="Agriculteur"><?= e($row['auteur']) ?></td>
        <td data-label="Disponible"><?= e((string) ($row['disponible'] ?? $row['quantite'])) ?> <?= e($row['unite']) ?></td>
        <td data-label="Statut"><?php residuBadge($row['statut'], (bool) $row['masquee']); ?></td>
        <td data-label="Demandes"><?= (int) $row['demandes'] ?> demande(s)</td>
        <td><a class="outline-btn" href="<?= e(route($page) . '&id=' . (int) $row['id']) ?>">Consulter</a></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php else: ?>
<div class="residu-grid">
<?php foreach ($catalogue['rows'] as $row): ?>
<?php
$detailUrl = route($page) . '&id=' . (int) $row['id'];
$available = (string) $row['disponible'];
?>
<article class="residu-card">
    <div class="residu-card__image"><span class="residu-art residu-art--<?= e(residuArt($row['type'])) ?>" aria-hidden="true"></span>
        <?php residuBadge($row['statut']); ?></div>
    <div class="residu-card__body">
        <p class="residu-card__type"><?= e($row['type']) ?></p>
        <h3><a href="<?= e($detailUrl) ?>"><?= e($row['titre']) ?></a></h3>
        <div class="residu-card__meta"><span><?= e($row['localisation']) ?></span><span><?= e($row['publie_le'] ? substr($row['publie_le'], 0, 10) : 'Date inconnue') ?></span></div>
        <p class="residu-card__author"><?= e($row['auteur']) ?></p>
        <p class="residu-stock"><strong><?= e($available) ?> <?= e($row['unite']) ?></strong> <span>disponibles</span></p>
        <div class="residu-actions">
            <a class="outline-btn" href="<?= e($detailUrl) ?>">Voir les détails</a>
            <?php if ((int) $row['user_id'] !== $actor && (float) $available > 0): ?>
            <a class="primary-btn" href="<?= e($detailUrl) ?>#demander-residu">Envoyer une demande</a>
            <?php endif; ?>
        </div>
    </div>
</article>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if ($catalogue['pages'] > 1): ?>
<nav class="residu-pagination" aria-label="Pagination du catalogue">
    <?php if ($catalogue['page'] > 1): ?><a class="outline-btn" data-residus-page href="<?= e($linkFor($catalogue['page'] - 1)) ?>">‹ Précédente</a><?php endif; ?>
    <span>Page <?= $catalogue['page'] ?> sur <?= $catalogue['pages'] ?></span>
    <?php
    $pageLinks = array_unique([1, ...range(max(1, $catalogue['page'] - 2), min($catalogue['pages'], $catalogue['page'] + 2)), $catalogue['pages']]);
    foreach ($pageLinks as $number):
    ?>
    <a class="outline-btn" data-residus-page href="<?= e($linkFor($number)) ?>"<?= $number === $catalogue['page'] ? ' aria-current="page"' : '' ?>><?= $number ?></a>
    <?php endforeach; ?>
    <?php if ($catalogue['page'] < $catalogue['pages']): ?><a class="outline-btn" data-residus-page href="<?= e($linkFor($catalogue['page'] + 1)) ?>">Suivante ›</a><?php endif; ?>
</nav>
<?php endif; ?>
