<section class="residu-panel residu-detail">
    <div class="residu-detail__image"><span class="residu-art residu-art--<?= e(residuArt($details['type'])) ?>" aria-hidden="true"></span></div>
    <div class="residu-detail__body">
        <a class="residu-back" href="<?= e(route($page)) ?>#catalogue-residus">‹ Retour au catalogue</a>
        <p class="residu-card__type"><?= e($details['type']) ?></p>
        <h2><?= e($details['titre']) ?></h2>
        <?php if ($admin || (int) $details['user_id'] === $actor): ?>
            <?php residuBadge($details['statut'], (bool) $details['masquee']); ?>
        <?php endif; ?>
        <dl class="residu-facts">
            <div><dt>Localisation</dt><dd><?= e($details['localisation']) ?></dd></div>
            <div><dt>Agriculteur</dt><dd><?= e($details['auteur']) ?></dd></div>
            <div><dt>Publication</dt><dd><?= e($details['publie_le'] ?? 'Date inconnue') ?></dd></div>
            <div><dt>Quantité déclarée</dt><dd><?= e($details['quantite']) ?> <?= e($details['unite']) ?></dd></div>
        </dl>
        <?php $row = $details; require __DIR__ . '/stock.php'; ?>
        <?php if (!$admin && (int) $details['user_id'] === $actor && AnnonceResidu::isPublic($details)): ?>
            <div class="residu-actions"><a class="primary-btn" href="<?= e(route('residus-affiche') . '&id=' . (int) $details['id']) ?>">Télécharger l’affiche avec QR code</a></div>
        <?php endif; ?>
        <?php if ($admin && $details['statut'] !== AnnonceResidu::CLOSED): ?>
            <?php $visible = AnnonceResidu::isPublic($details); $formStart($visible ? 'hide' : 'show', (int) $details['id']); ?>
            <button class="<?= $visible ? 'danger-btn' : 'primary-btn' ?>"><?= $visible ? 'Masquer l’annonce' : 'Rétablir l’annonce' ?></button></form>
        <?php endif; ?>
    </div>
</section>
<?php if (!$admin && (int) $details['user_id'] !== $actor && AnnonceResidu::isPublic($details) && (float) $details['disponible'] > 0): ?>
<section class="residu-panel residu-publish" id="demander-residu">
    <header class="residu-heading"><div><h2>Envoyer une demande</h2><p>Précisez votre quantité et votre besoin à l’agriculteur.</p></div></header>
    <?php $formStart('request', (int) $details['id']); $demandFields($details['unite'], $details['disponible']); ?>
    <div class="residu-actions"><button class="primary-btn">Envoyer une demande</button></div></form>
</section>
<?php endif; ?>
<?php if ($admin): ?>
<section class="residu-panel" data-residu-reveal>
<header class="residu-heading"><h2>Demandes associées (<?= count($associated) ?>)</h2></header>
    <?php if (!$associated): ?><div class="residu-empty"><span aria-hidden="true">↔</span><h3>Aucune demande pour cette annonce.</h3></div>
    <?php else: ?>
    <div class="residu-table-wrap" tabindex="0" role="region" aria-label="Demandes associées">
    <table class="residu-table"><thead><tr><th scope="col">Expéditeur</th><th scope="col">Quantité</th><th scope="col">Statut</th><th scope="col">Date</th><th scope="col">Message</th></tr></thead><tbody>
    <?php foreach ($associated as $row): ?><tr>
        <th scope="row"><?= e($row['expediteur']) ?></th>
        <td data-label="Quantité"><?= e($row['quantite']) ?> <?= e($row['unite']) ?></td>
        <td data-label="Statut"><?php residuBadge($row['statut']); ?></td>
        <td data-label="Date"><?= e($row['envoyee_le'] ?? 'Date inconnue') ?></td>
        <td data-label="Message"><?= e($row['message'] ?? 'Message non renseigné') ?></td>
    </tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
</section>
<?php endif; ?>
