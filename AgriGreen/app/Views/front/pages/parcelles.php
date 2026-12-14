<?php
$parcelles = $data['parcelles'] ?? [];
$cultures = $data['cultures'] ?? [];
$totalArea = array_sum(array_map(static fn(array $p): float => (float) ($p['superficie'] ?? 0), $parcelles));
?>
<section class="hero" data-hero="parcelles"><div class="eyebrow">Accueil › Parcelles et cultures</div><h1>Parcelles et cultures</h1><p>Enregistrez, organisez et suivez vos parcelles et leurs cultures avec précision.</p></section>

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">▦</div><div><strong><?= count($parcelles) ?></strong><span>Parcelles</span></div></div>
  <div class="kpi"><div class="kpi-icon">🌱</div><div><strong><?= count($cultures) ?></strong><span>Cultures actives</span></div></div>
  <div class="kpi"><div class="kpi-icon">◫</div><div><strong><?= number_format($totalArea, 2, ',', ' ') ?> ha</strong><span>Superficie totale</span></div></div>
</div>

<section class="sheet">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Mes parcelles</h2>
      <p class="subtitle">Gérez vos parcelles enregistrées et leurs caractéristiques agronomiques.</p>
    </div>
    <div class="action-bar">
      <a class="primary-btn" href="<?= route('ajouter-parcelle') ?>">＋ Ajouter une parcelle</a>
    </div>
  </div>
  <?php if (!$parcelles): ?>
    <p class="fine">Aucune parcelle enregistrée pour le moment.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table" id="table-parcelles">
        <thead><tr><th>Parcelle</th><th>Localisation</th><th>Surface</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($parcelles as $p): ?>
          <tr>
            <td><strong><?= e((string) ($p['nom'] ?? '')) ?></strong></td>
            <td>📍 <?= e((string) ($p['localisation'] ?? '')) ?></td>
            <td><strong><?= number_format((float) ($p['superficie'] ?? 0), 2, ',', ' ') ?> ha</strong></td>
            <td><a class="outline-btn" href="<?= e(route('parcelles') . '&id=' . (int) ($p['id'] ?? 0)) ?>">Détails</a></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
