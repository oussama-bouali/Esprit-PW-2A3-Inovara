<?php
require_once __DIR__ . '/../../residus/presentation.php';
require __DIR__ . '/../../residus/forms.php';
$scanForm = static function (string $action, int $target) use ($csrf, $id): void { ?>
<form method="post" action="<?= e(route('residus-scan') . '&id=' . $id) ?>" data-residus-write>
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="action" value="<?= e($action) ?>">
    <input type="hidden" name="id" value="<?= $target ?>">
<?php };
$pending = array_filter($demands, static fn(array $row): bool => $row['statut'] === DemandeResidu::PENDING);
?>
<div class="residu-ui" data-c-module>
<?php require __DIR__ . '/../../residus/feedback.php'; ?>
<?php if (!$details): ?>
<section class="residu-panel"><div class="residu-empty"><span aria-hidden="true">⌕</span><h1>Cette annonce n’est plus disponible.</h1><p>Elle a été fermée ou retirée par l’agriculteur.</p><a class="primary-btn" href="<?= e(route('residus')) ?>">Voir les autres annonces</a></div></section>
<?php else: ?>
<section class="residu-panel residu-detail">
    <div class="residu-detail__image"><span class="residu-art residu-art--<?= e(residuArt($details['type'])) ?>" aria-hidden="true"></span></div>
    <div class="residu-detail__body">
        <p class="residu-card__type"><?= e($details['type']) ?></p>
        <h1><?= e($details['titre']) ?></h1>
        <p class="residu-stock"><strong><?= e($details['disponible']) ?> <?= e($details['unite']) ?></strong> <span>disponibles</span></p>
        <?php if (trim((string) $details['description']) !== ''): ?><p><?= e($details['description']) ?></p><?php endif; ?>
        <dl class="residu-facts">
            <div><dt>Localisation</dt><dd><?= e($details['localisation']) ?></dd></div>
            <div><dt>Agriculteur</dt><dd><?= e($details['auteur']) ?></dd></div>
        </dl>
    </div>
</section>
<?php if (!$actor && AnnonceResidu::isPublic($details)): ?>
<section class="residu-panel residu-publish">
    <header class="residu-heading"><div><h2>Cette annonce vous intéresse ?</h2><p>Connectez-vous pour l’accepter ou la refuser. Vous reviendrez directement ici.</p></div></header>
    <div class="residu-actions"><a class="primary-btn" href="<?= e(route('connexion')) ?>">Se connecter</a><a class="outline-btn" href="<?= e(route('inscription')) ?>">Créer un compte</a></div>
</section>
<?php endif; ?>
<?php if ($actor && !$owner && AnnonceResidu::isPublic($details) && !$pending && (float) $details['disponible'] > 0): ?>
<section class="residu-panel residu-publish">
    <header class="residu-heading"><div><h2>Cette annonce vous intéresse ?</h2><p><?= $decision === ResidusAffiche::DECLINED
        ? 'Vous avez refusé cette annonce. Vous pouvez encore l’accepter.'
        : 'Indiquez la quantité souhaitée. L’agriculteur confirmera ensuite votre demande.' ?></p></div></header>
    <?php $scanForm('request', $id); $demandFields($details['unite'], $details['disponible'],
        ['quantite' => $details['disponible'], 'message' => 'Je suis intéressé par votre annonce vue sur l’affiche.']); ?>
    <div class="residu-actions"><button class="primary-btn">Accepter l’annonce</button></div></form>
    <?php if ($decision !== ResidusAffiche::DECLINED): ?>
    <?php $scanForm('decline', $id); ?><div class="residu-actions"><button class="danger-btn">Refuser l’annonce</button></div></form>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($owner || $demands): ?>
<section class="residu-panel">
    <header class="residu-heading"><h2><?= $owner ? 'Demandes reçues' : 'Mes demandes' ?></h2><span class="residu-count"><?= count($demands) ?></span></header>
    <?php if (!$demands): ?><div class="residu-empty"><span aria-hidden="true">↔</span><h3>Aucune demande pour cette annonce.</h3></div><?php endif; ?>
    <div class="residu-stack">
    <?php foreach ($demands as $row): ?>
    <article class="residu-request">
        <header><h3><?= e($owner ? $row['expediteur'] : $row['quantite'] . ' ' . $row['unite']) ?></h3><?php residuBadge($row['statut']); ?></header>
        <?php if ($owner): ?><p class="residu-request__meta"><?= e($row['quantite'] . ' ' . $row['unite']) ?></p><?php endif; ?>
        <p class="residu-request__message"><?= e($row['message'] ?? 'Message non renseigné') ?></p>
        <?php if ($row['statut'] === DemandeResidu::PENDING): ?>
        <div class="residu-actions">
        <?php if ($owner): ?>
            <?php if (AnnonceResidu::isPublic($details) && (float) $row['stock'] >= (float) $row['quantite']): ?><?php $scanForm('accept', (int) $row['id']); ?><button class="primary-btn">Accepter</button></form><?php endif; ?>
            <?php $scanForm('reject', (int) $row['id']); ?><button class="outline-btn">Refuser</button></form>
        <?php else: ?>
            <?php $scanForm('cancel', (int) $row['id']); ?><button class="outline-btn">Annuler la demande</button></form>
        <?php endif; ?>
        </div>
        <?php endif; ?>
    </article>
    <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php if ($actor): ?><div class="residu-actions"><a class="outline-btn" href="<?= e(route('residus')) ?>">Voir toutes les annonces</a></div><?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../../residus/dialog.php'; ?>
</div>
<script src="<?= e(asset('public/js/residus.js')) ?>" defer></script>
