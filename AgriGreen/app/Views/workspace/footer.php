<footer class="space-footer">
  <a href="<?= route('accueil') ?>">AgriGreen <span>· Tunisie</span></a>
  <span>Agriculture durable · Données en direct</span>
  <span class="team-credit-pill"><span>Conçu par</span><img class="inovara-logo-light" src="public/img/inovara-team-logo.png" alt="Équipe INOVARA" width="39" height="50" loading="lazy"><img class="inovara-logo-dark" src="public/img/inovara-team-logo-dark.png" alt="Équipe INOVARA" width="39" height="50" loading="lazy"></span>
  <a href="#haut">Retour en haut ↑</a>
</footer>
<div class="toast" role="status" aria-live="polite"></div>
<div class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="delete-heading">
  <div class="modal">
    <h3 id="delete-heading">Confirmer la suppression</h3>
    <p>Supprimer « <strong id="modal-target"></strong> » ?</p>
    <div class="modal-actions"><button class="ghost-btn" data-modal-close>Annuler</button><button class="danger-btn" id="modal-confirm">Supprimer</button></div>
  </div>
</div>
<?php require __DIR__ . '/support-widget.php'; ?>
