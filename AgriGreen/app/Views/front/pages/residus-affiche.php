<?php
require_once __DIR__ . '/../../residus/presentation.php';
// Photo et partie à cadrer (0 = gauche, 1 = droite).
[$photo, $crop] = match (residuArt($details['type'])) {
    'paille' => ['public/stitch/assets/images/hero-slide-3-circular.jpg', .4],
    'olivier' => ['public/stitch/assets/images/Gestion des résidus agricoles à l’oliveraie.png', .8],
    'mais', 'vegetaux' => ['public/stitch/assets/images/residus-agricoles-agrigreen.jpg', .5],
    default => ['public/img/residus-editorial.jpg', .1],
};
$available = rtrim(rtrim(number_format((float) $details['disponible'], 2, ',', ' '), '0'), ',') . ' ' . $details['unite'];
$poster = [
    'id' => (int) $details['id'],
    'titre' => $details['titre'],
    'disponible' => $available,
    'jour' => date('d/m/Y'),
    'faits' => [
        ['Type de résidu', $details['type']],
        ['Localisation', $details['localisation']],
        ['Agriculteur', $details['auteur']],
        ['Publiée le', $details['publie_le'] ? date('d/m/Y', strtotime($details['publie_le'])) : 'Date inconnue'],
    ],
    'description' => trim((string) $details['description']),
    'photo' => $photo,
    'cadrage' => $crop,
    'feuille' => 'public/img/13_feuille_verte.png',
    'logo' => 'public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png',
    'url' => $target,
];
?>
<div class="residu-ui" data-c-module>
<section class="residu-panel affiche-tools">
    <a class="residu-back" href="<?= e(route('residus') . '&id=' . (int) $details['id']) ?>">‹ Retour à l’annonce</a>
    <header class="residu-heading"><div><h1><?= e($title) ?></h1><p>Imprimez l’affiche en A4 et collez-la devant les commerces. Le QR code ouvre votre annonce sur le téléphone.</p></div></header>
    <?php if (!AnnonceResidu::isPublic($details)): ?>
    <div class="residu-feedback residu-feedback--error" role="alert"><p>Cette annonce n’est plus publiée : les personnes qui scannent l’affiche ne pourront pas y répondre.</p></div>
    <?php endif; ?>
    <?php if ($base === null): ?>
    <div class="residu-feedback residu-feedback--error" role="alert"><p><strong>Ce QR code ne marche pas encore sur un téléphone.</strong> Lancez <strong>Demarrer-Mobile.cmd</strong>, puis rechargez cette page avant d’imprimer.</p></div>
    <?php elseif ($temporary): ?>
    <div class="residu-feedback residu-feedback--error" role="note"><p><strong>Adresse de test.</strong> Ce QR code s’arrête quand vous fermez Demarrer-Mobile. Pour une affiche durable, hébergez le site avant d’imprimer.</p></div>
    <?php endif; ?>
    <div class="residu-actions">
        <button type="button" class="primary-btn" data-affiche-download="pdf" disabled>Télécharger l’affiche (PDF)</button>
        <button type="button" class="outline-btn" data-affiche-download="png" disabled>Télécharger en image</button>
        <button type="button" class="outline-btn" data-affiche-print disabled>Imprimer</button>
        <a class="outline-btn" href="<?= e(route('residus-scan') . '&id=' . (int) $details['id']) ?>">Voir la page du QR code</a>
    </div>
    <?php require __DIR__ . '/../../residus/phone-link.php'; ?>
    <p class="residu-live" role="status" data-affiche-status>Préparation de l’affiche…</p>
</section>
<canvas class="affiche-canvas" data-affiche="<?= e(json_encode($poster, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)) ?>" role="img"
    aria-label="<?= e('Affiche : ' . $details['titre'] . ', ' . $available . ' disponibles à ' . $details['localisation']) ?>"></canvas>
</div>
<script src="<?= e(asset('public/vendor/qrcode/qrcode.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/residus-affiche.js')) ?>" defer></script>
<script src="<?= e(asset('public/js/residus-telephone.js')) ?>" defer></script>
