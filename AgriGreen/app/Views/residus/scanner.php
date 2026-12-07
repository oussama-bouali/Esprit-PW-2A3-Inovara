<?php
$scanBase = '';
try { $scanBase = ResiduPoster::url(1); } catch (DomainException) {}
?>
<details class="residu-panel" id="scanner-residu" data-residu-scanner data-canonical="<?= e($scanBase) ?>">
<summary>Scanner un QR Code AgriGreen</summary>
<p>Sur un téléphone en Wi-Fi, ouvrez aussi le QR avec l’appareil photo du téléphone. La caméra intégrée au site demande généralement HTTPS.</p>
<form data-scan-form>
<label class="form-control">Lien de l’annonce<input type="url" required data-scan-link placeholder="https://…"></label>
<div class="residu-actions"><button class="primary-btn">Ouvrir l’annonce</button>
<button type="button" class="outline-btn" data-scan-camera>Activer la caméra</button>
<button type="button" class="outline-btn" data-scan-stop hidden>Arrêter la caméra</button></div>
</form>
<label class="form-control residu-scan-drop" data-scan-drop>Déposez une image de l’affiche ou choisissez un fichier PNG, JPG ou WebP
<input type="file" accept="image/png,image/jpeg,image/webp" data-scan-image></label>
<img alt="Aperçu de l’image sélectionnée" data-scan-preview hidden>
<video playsinline muted data-scan-video hidden></video>
<p data-scan-status role="status"></p>
</details>
<script src="public/vendor/jsqr/jsQR.js" defer></script>
<script src="public/js/residus-scanner.js" defer></script>
