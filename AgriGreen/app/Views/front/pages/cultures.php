<?php
$cultures = $data['cultures'] ?? [];
$parcelsCount = count(array_unique(array_filter(array_map(static fn(array $c): string => (string) ($c['parcelle_id'] ?? $c['parcelle'] ?? ''), $cultures))));
$totalSurface = array_sum(array_map(static fn(array $c): float => (float) ($c['superficie'] ?? 0), $cultures));
?>
<section class="hero" data-hero="cultures"><div class="eyebrow">Accueil › Parcelles et cultures › Mes cultures</div><h1>Mes cultures</h1><p>Consultez et gérez les cultures associées à vos parcelles agricoles.</p></section>

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">🌱</div><div><strong><?= count($cultures) ?></strong><span>Cultures au total</span></div></div>
  <div class="kpi"><div class="kpi-icon">▦</div><div><strong><?= $parcelsCount ?></strong><span>Parcelles concernées</span></div></div>
  <div class="kpi"><div class="kpi-icon">◫</div><div><strong><?= number_format($totalSurface, 2, ',', ' ') ?> ha</strong><span>Surface cultivée</span></div></div>
</div>

<section class="sheet">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Catalogue des cultures</h2>
      <p class="subtitle">Suivi du calendrier de plantation</p>
    </div>
    <div class="action-bar">
      <a class="primary-btn" href="<?= e(route('ajouter-culture')) ?>">＋ Ajouter une culture</a>
    </div>
  </div>
  <?php if (!$cultures): ?>
    <p class="fine">Aucune culture enregistrée pour le moment.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table" id="table-cultures">
        <thead><tr><th>Culture</th><th>Parcelle</th><th>Surface</th><th>Plantation</th></tr></thead>
        <tbody>
          <?php foreach ($cultures as $c): ?>
          <tr>
            <td><strong><?= e((string) ($c['nom'] ?? '')) ?></strong></td>
            <td><span class="muted-pill"><?= e((string) ($c['parcelle'] ?? '')) ?></span></td>
            <td><strong><?= number_format((float) ($c['superficie'] ?? 0), 2, ',', ' ') ?> ha</strong></td>
            <td><?= e((string) ($c['plantation'] ?? '—')) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
