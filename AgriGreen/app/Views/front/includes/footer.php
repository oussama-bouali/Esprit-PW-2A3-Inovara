<footer class="site-footer">
  <div style="display:flex;align-items:center;justify-content:center;gap:10px;flex-wrap:wrap">
    <img src="public/img/01_logo_agrigreen.png" alt="AgriGreen" style="width:24px;height:24px;opacity:.6">
    <span>© <?=date('Y')?> AgriGreen — Prototype pédagogique Technologies Web 2A.</span>
    <span style="color:#b0c5b8">·</span>
    <span>Les données affichées sont des exemples.</span>
    <a href="#">↑ Retour en haut</a>
    <span style="color:#b0c5b8">·</span>
    <a href="<?=route('admin')?>">Back Office (démo)</a>
  </div>
</footer>
<div class="toast" role="status" aria-live="polite"></div>
<div class="modal-backdrop" role="dialog" aria-modal="true" aria-label="Confirmation de suppression"><div class="modal"><h3 style="color:#b02020">⚠ Confirmer la suppression</h3><p>Supprimer définitivement « <strong id="modal-target">cet élément</strong> » ? Cette action ne pourra pas être annulée.</p><div class="modal-actions"><button class="ghost-btn" data-modal-close>Annuler</button><button class="danger-btn" id="modal-confirm">Supprimer</button></div></div></div>
