<?php require_once __DIR__ . '/../../residus/presentation.php'; ?>
<div class="residu-ui" data-c-module>
<section class="residu-panel">
<h1>QR et affiche · <?= e($row['titre']) ?></h1>
<nav class="residu-actions">
<a class="outline-btn" href="<?= e(route($isAdmin ? 'admin-annonces' : 'residus') . '&id=' . $id) ?>">Retour à l’annonce</a>
<a class="outline-btn" href="<?= e($publicUrl) ?>">Ouvrir le lien</a>
<a class="outline-btn" href="<?= e(route($page) . '&id=' . $id . '&format=png&download=1') ?>">Télécharger le QR en PNG</a>
<?php if ($isAdmin): ?><a class="outline-btn" href="<?= e(route('admin-residus-qr') . '&id=' . $id) ?>">Statistiques QR</a><?php endif; ?>
<button type="button" class="outline-btn" data-copy-link>Copier le lien</button>
<button type="button" class="outline-btn" data-share-link>Partager</button>
</nav>
<label class="form-control">Lien stable de l’annonce<input readonly data-public-link value="<?= e($publicUrl) ?>"></label>
<p role="status" data-share-notice></p>
<p>Pour cette annonce : <?= (int) $listingTotals['visites'] ?> visite(s) QR · <?= (int) $listingTotals['demandes'] ?> demande(s) attribuée(s) · <?= (int) $listingTotals['acceptees'] ?> acceptée(s).</p>
<?php if ((int) $row['masquee'] || $row['statut'] === AnnonceResidu::SUSPENDED): ?>
<p role="status">Cette annonce est masquée. Le lien public renvoie une page introuvable.</p>
<?php endif; ?>
<form method="post" action="<?= e(route($page) . '&id=' . $id) ?>" data-poster-options>
<input type="hidden" name="csrf" value="<?= e($csrf) ?>">
<div class="form-grid">
<label class="form-control">Format<select name="papier"><?php foreach (ResiduPoster::PAPER as $label=>[$w,$h]): ?><option value="<?= $label ?>"><?= $label ?> (<?= $w ?> × <?= $h ?> mm)</option><?php endforeach; ?></select></label>
<label class="form-control">Orientation<select name="orientation"><option value="portrait">Portrait</option><option value="paysage">Paysage</option></select></label>
<label class="form-control">Modèle<select name="modele"><?php foreach (ResiduPoster::MODELS as $value=>$label): ?><option value="<?= $value ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
<label class="form-control">Couleur<select name="couleur"><option value="foret">Forêt</option><option value="olive">Olive</option><option value="terre">Terre</option></select></label>
<label class="form-control">Illustration<select name="illustration"><option value="type">Type du résidu</option><option value="champs">Champs</option><option value="aucune">Aucune</option></select></label>
<label class="form-control">QR (38–75 mm)<input required type="number" name="taille" value="48" min="38" max="75"></label>
<label class="form-control">Titre de l’affiche<input name="titre" maxlength="120" value="<?= e($row['titre']) ?>"></label>
<label class="form-control">Description de l’affiche<textarea name="texte" maxlength="280"><?= e($row['description'] ?? '') ?></textarea></label>
<label class="form-control">Position du QR<select name="disposition"><option value="droite">À droite</option><option value="gauche">À gauche</option></select></label>
<label><input type="checkbox" name="quantite" value="1" checked> Afficher la quantité disponible</label>
<label><input type="checkbox" name="description" value="1" checked> Afficher la description</label>
</div>
<div class="residu-actions"><button class="primary-btn" name="sortie" value="pdf">Télécharger l’affiche en PDF</button>
<button class="outline-btn" type="button" data-poster-png>Télécharger l’affiche PNG · 300 ppp</button>
<button class="outline-btn" name="sortie" value="imprimer" formtarget="_blank">Ouvrir le PDF pour imprimer</button>
<button class="outline-btn" type="button" data-print-poster>Imprimer l’aperçu</button></div>
</form>
</section>
<section class="residu-poster-preview" data-poster-preview data-paper="A4" data-orientation="portrait" data-modele="nature" data-couleur="foret">
<p class="residu-poster-logo">AgriGreen</p>
<h2 data-poster-title><?= e($row['titre']) ?></h2>
<p><?= e($row['type']) ?> · <?= e($row['localisation']) ?></p>
<p data-poster-quantity>Disponible à la génération : <?= e($row['disponible']) ?> <?= e($row['unite']) ?></p>
<p data-poster-description><?= e($row['description'] ?? '') ?></p>
<p>Publié le <?= e($row['publie_le'] ? substr($row['publie_le'],0,10) : 'date inconnue') ?> · Réf. <?= $id ?></p>
<div class="residu-art residu-art--<?= e(residuArt($row['type'])) ?>" data-poster-art></div>
<div class="residu-poster-qr"><p>Scannez pour découvrir l’annonce. Consultez la disponibilité et envoyez une demande.</p>
<img alt="QR de l’annonce" src="<?= e(route($page) . '&id=' . $id . '&format=png') ?>"></div>
</section></div>
<script src="public/js/residus-share.js" defer></script>
<script src="public/js/residus-poster-png.js" defer></script>
