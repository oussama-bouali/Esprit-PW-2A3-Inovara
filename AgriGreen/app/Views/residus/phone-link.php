<?php $phoneUrl = ResidusAffiche::publicBase(); ?>
<div class="residu-telephone" data-phone-link>
    <div>
        <h3>Ouvrir le site sur un téléphone</h3>
        <?php if ($phoneUrl === null): ?>
        <p>Lancez <strong>Demarrer-Mobile.cmd</strong> dans le dossier AgriGreen, puis rechargez cette page : le lien à copier apparaîtra ici.</p>
        <?php else: ?>
        <p>Scannez ce code avec l’iPhone, ou copiez le lien et collez-le dans Safari.</p>
        <div class="residu-telephone__copy">
            <input type="text" readonly value="<?= e($phoneUrl . '/') ?>" aria-label="Lien du site pour téléphone" data-phone-url>
            <button type="button" class="outline-btn" data-phone-copy>Copier le lien</button>
        </div>
        <p class="residu-live" role="status" data-phone-status></p>
        <?php endif; ?>
    </div>
    <?php if ($phoneUrl !== null): ?><canvas width="296" height="296" role="img" aria-label="QR code du site" data-phone-qr></canvas><?php endif; ?>
</div>
