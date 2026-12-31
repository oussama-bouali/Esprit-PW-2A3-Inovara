<?php
require_once __DIR__ . '/../../residus/presentation.php';
require __DIR__ . '/../../residus/forms.php';
?>
<div class="residu-ui" data-c-module>
<?php require __DIR__ . '/../../residus/hero.php'; ?>
<?php require __DIR__ . '/../../residus/feedback.php'; ?>
<?php if (!$details):
  $resMyTotal = count($mine);
  $resMyQty = array_sum(array_map(static fn(array $r): float => (float) ($r['quantite'] ?? 0), $mine));
  $resDemTotal = count($sent) + count($received);
  $resAccQty = array_sum(array_map(static fn(array $r): float => ($r['statut'] ?? '') === DemandeResidu::ACCEPTED ? (float) ($r['quantite'] ?? 0) : 0.0, array_merge($sent, $received)));
  $exportXlsxUrl = route('residus') . '&export=xlsx';
  $exportCsvUrl = route('residus') . '&export=csv';
?>
<section class="ag-kpi-strip" aria-label="Indicateurs résidus agricoles">
  <article class="ag-kpi-card"><span class="ag-kpi-label">Mes annonces</span><strong class="ag-kpi-val"><?= $resMyTotal ?></strong><span class="ag-kpi-sub">Annonces publiées &amp; suivies</span></article>
  <article class="ag-kpi-card ag-kpi-card--forest"><span class="ag-kpi-label">Stock disponible</span><strong class="ag-kpi-val"><?= number_format($resMyQty, 1, ',', ' ') ?> kg</strong><span class="ag-kpi-sub">Sur vos annonces</span></article>
  <article class="ag-kpi-card ag-kpi-card--teal"><span class="ag-kpi-label">Demandes échangées</span><strong class="ag-kpi-val"><?= $resDemTotal ?></strong><span class="ag-kpi-sub"><?= count($sent) ?> envoyée(s) · <?= count($received) ?> reçue(s)</span></article>
  <article class="ag-kpi-card ag-kpi-card--gold"><span class="ag-kpi-label">Volume attribué</span><strong class="ag-kpi-val"><?= number_format($resAccQty, 1, ',', ' ') ?> kg</strong><span class="ag-kpi-sub">Demandes acceptées</span></article>
</section>
<div class="ag-export-bar" style="margin-bottom:14px">
  <span></span>
  <?php require __DIR__ . '/../../partials/export-buttons.php'; ?>
</div>
<?php endif; ?>
<?php if ($details): ?>
    <?php require __DIR__ . '/../../residus/detail.php'; ?>
<?php else: ?>
<?php require __DIR__ . '/../../residus/filters.php'; ?>
<section class="residu-panel residu-publish" id="publier-residu" data-residu-reveal>
<header class="residu-heading"><div><h2>Publier une annonce</h2><p>Indiquez le résidu, sa quantité et le lieu où il est disponible.</p></div></header>
<?php $formStart('create'); $listingFields(); ?>
<div class="residu-actions"><button class="primary-btn" name="affiche" value="1">Publier et créer l’affiche</button><button class="outline-btn">Publier sans affiche</button></div></form>
<?php $posterRows = array_filter($mine, static fn(array $row): bool => AnnonceResidu::isPublic($row)); ?>
<?php if ($posterRows): ?>
<div class="residu-affiches">
    <h3>Affiches de vos annonces</h3>
    <ul>
    <?php foreach ($posterRows as $row): ?>
        <li><span><strong><bdi><?= e($row['titre']) ?></bdi></strong> · <?= e($row['quantite'] . ' ' . $row['unite']) ?></span><a class="outline-btn" href="<?= e(route('residus-affiche') . '&id=' . (int) $row['id']) ?>">Télécharger l’affiche</a></li>
    <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../residus/phone-link.php'; ?>
</section>
<section class="residu-panel" id="mes-annonces" data-residu-reveal>
<header class="residu-heading"><h2>Mes annonces</h2><span class="residu-count"><?= count($mine) ?></span></header>
<?php if (!$mine): ?><div class="residu-empty"><span aria-hidden="true">+</span><h3>Vous n’avez publié aucune annonce.</h3><a class="outline-btn" href="#publier-residu">Publier ma première annonce</a></div><?php endif; ?>
<div class="residu-stack">
<?php foreach ($mine as $row): ?>
<details class="residu-record"><summary>
    <span class="residu-record__art residu-art residu-art--<?= e(residuArt($row['type'])) ?>" aria-hidden="true"></span>
    <span><strong><?= e($row['titre']) ?></strong><small><?= (int) $row['demandes'] ?> demande(s) · <?= e($row['localisation']) ?></small></span>
    <?php residuBadge($row['statut'], (bool) $row['masquee']); ?>
</summary>
<div class="residu-record__body">
    <p><a href="<?= e(route($page) . '&id=' . (int) $row['id']) ?>">Voir le détail</a></p>
    <?php if (AnnonceResidu::isPublic($row)): ?><div class="residu-actions"><a class="outline-btn" href="<?= e(route('residus-affiche') . '&id=' . (int) $row['id']) ?>">Télécharger l’affiche avec QR code</a></div><?php endif; ?>
    <?php if ($row['statut'] !== AnnonceResidu::CLOSED): ?>
        <?php $formStart('update', (int) $row['id']); $listingFields($row); ?>
        <div class="residu-actions"><button class="primary-btn">Enregistrer les modifications</button></div></form>
    <?php endif; ?>
    <div class="residu-actions residu-record__actions">
        <?php if ($row['statut'] !== AnnonceResidu::CLOSED): ?>
            <?php $formStart('close', (int) $row['id']); ?><button class="outline-btn">Fermer l’annonce</button></form>
        <?php endif; ?>
        <?php if (!(int) $row['demandes']): ?>
            <?php $formStart('delete', (int) $row['id']); ?><button class="danger-btn">Supprimer définitivement</button></form>
        <?php else: ?><p>La fermeture conserve les demandes liées.</p><?php endif; ?>
    </div>
</div></details>
<?php endforeach; ?>
</div>
</section>
<div class="residu-demandes" id="mes-demandes">
<?php foreach (['demandes-envoyees' => ['Demandes envoyées', $sent], 'demandes-recues' => ['Demandes reçues', $received]] as $anchor => [$heading, $rows]): ?>
<section class="residu-panel" id="<?= e($anchor) ?>" data-residu-reveal>
<header class="residu-heading"><h2><?= e($heading) ?></h2><span class="residu-count"><?= count($rows) ?></span></header>
<?php if (!$rows): ?><div class="residu-empty"><span aria-hidden="true">↔</span><h3>Aucune demande dans cette liste.</h3></div><?php endif; ?>
<div class="residu-stack">
<?php foreach ($rows as $row): ?>
<article class="residu-request">
    <header><h3><?= e($row['titre']) ?></h3><?php residuBadge($row['statut']); ?></header>
    <p class="residu-request__meta"><?= e($row['quantite']) ?> <?= e($row['unite']) ?> · <?= e((int) $row['demandeur_id'] === $actor ? $row['auteur'] : $row['expediteur']) ?></p>
    <p class="residu-request__message"><?= e($row['message'] ?? 'Message non renseigné') ?></p>
    <?php if ($row['statut'] === DemandeResidu::PENDING): ?>
        <?php $visible = $row['annonce_statut'] === AnnonceResidu::PUBLISHED && !(int) $row['masquee']; ?>
        <?php if ((int) $row['demandeur_id'] === $actor): ?>
            <?php if ($visible && (float) $row['stock'] > 0): ?>
                <details class="residu-request__edit"><summary>Modifier la demande</summary>
                <?php $formStart('edit-request', (int) $row['id']); $demandFields($row['unite'], $row['stock'], $row); ?>
                <button class="primary-btn">Enregistrer la demande</button></form></details>
            <?php endif; ?>
            <?php $formStart('cancel', (int) $row['id']); ?><button class="outline-btn">Annuler la demande</button></form>
        <?php else: ?>
            <div class="residu-actions">
            <?php if ($visible && (float) $row['stock'] >= (float) $row['quantite']): ?><?php $formStart('accept', (int) $row['id']); ?><button class="primary-btn">Accepter</button></form><?php endif; ?>
            <?php $formStart('reject', (int) $row['id']); ?><button class="outline-btn">Refuser</button></form>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</article>
<?php endforeach; ?>
</div>
</section>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../residus/dialog.php'; ?>
</div>
<script src="public/js/residus.js" defer></script>
<?php if (!$details): ?>
<script src="<?= e(asset('public/vendor/qrcode/qrcode.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/residus-telephone.js')) ?>" defer></script>
<?php endif; ?>
