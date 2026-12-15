<?php
$depenses = $data['depenses'] ?? [];
$total = array_sum(array_map(static fn(array $d): float => (float) ($d['montant'] ?? 0), $depenses));
$categories = array_unique(array_filter(array_map(static fn(array $d): string => (string) ($d['categorie'] ?? ''), $depenses)));
?>
<section class="hero" data-hero="depenses"><div class="eyebrow">Accueil › Dépenses</div><h1>Dépenses agricoles</h1><p>Enregistrez et analysez les dépenses réelles de votre exploitation.</p></section>
<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">◉</div><div><strong><?= number_format($total, 2, ',', ' ') ?> DT</strong><span>Total des dépenses</span></div></div>
  <div class="kpi"><div class="kpi-icon">▦</div><div><strong><?= count($depenses) ?></strong><span>Dépenses enregistrées</span></div></div>
  <div class="kpi"><div class="kpi-icon">▤</div><div><strong><?= count($categories) ?></strong><span>Catégories utilisées</span></div></div>
</div>
<section class="sheet">
  <div class="section-heading">
    <h2 class="section-title">Mes dépenses</h2>
    <a class="primary-btn" href="<?= route('budget-depenses') ?>">Consulter mon budget</a>
  </div>
  <?php if (!$depenses): ?>
    <p class="fine">Aucune dépense enregistrée pour le moment.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table">
        <thead><tr><th>Date</th><th>Catégorie</th><th>Description</th><th>Montant</th></tr></thead>
        <tbody>
          <?php foreach ($depenses as $d): ?>
          <tr>
            <td><?= e((string) ($d['date_depense'] ?? $d['date'] ?? '')) ?></td>
            <td><span class="tag"><?= e((string) ($d['categorie'] ?? '')) ?></span></td>
            <td><?= e((string) ($d['description'] ?? '')) ?></td>
            <td><strong><?= number_format((float) ($d['montant'] ?? 0), 2, ',', ' ') ?> DT</strong></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
