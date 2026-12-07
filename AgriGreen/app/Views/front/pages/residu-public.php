<?php require_once __DIR__ . '/../../residus/presentation.php'; ?>
<div class="residu-ui" data-c-module>
<section class="residu-panel residu-detail" data-public-listing data-refresh="<?= e(route($page) . '&id=' . $id . '&format=json') ?>">
    <div class="residu-detail__image"><span class="residu-art residu-art--<?= e(residuArt($row['type'])) ?>" aria-hidden="true"></span></div>
    <div class="residu-detail__body">
        <p><?= e($row['type']) ?> · <?= e($row['localisation']) ?></p>
        <h1><?= e($row['titre']) ?></h1>
        <p><?= e($row['description'] ?? '') ?></p>
        <p>Statut : <strong data-public-status><?= e($row['statut']) ?></strong></p>
        <?php require __DIR__ . '/../../residus/stock.php'; ?>
        <p role="status" data-public-message><?= !AnnonceResidu::isPublic($row) || (float) $row['disponible'] <= 0 ? 'Cette annonce ne reçoit plus de demandes.' : '' ?></p>
        <div class="residu-actions">
        <?php if (AnnonceResidu::isPublic($row) && (float) $row['disponible'] > 0 && !$isAdmin && (int) $row['user_id'] !== $actor): ?>
            <a data-public-request class="primary-btn" href="<?= e($actor ? route('residus') . '&id=' . $id . '#demander-residu' : route('connexion')) ?>">Envoyer une demande<?= $actor ? '' : ' après connexion' ?></a>
        <?php endif; ?>
        <?php if (!$actor): ?><a class="outline-btn" href="<?= e(route('connexion')) ?>">Connexion</a><a class="outline-btn" href="<?= e(route('inscription')) ?>">Inscription</a><?php endif; ?>
        <a class="outline-btn" href="<?= e(route($isAdmin ? 'admin-annonces' : 'residus')) ?>">Autres annonces</a>
        <a class="outline-btn" href="<?= e(route('accueil')) ?>">Accueil</a>
        </div>
    </div>
</section>
<p role="status" data-public-removed hidden>Cette annonce n’est plus accessible.</p>
</div>
<script src="public/js/residus-share.js" defer></script>
