<?php
$parcelles = $data['parcelles'] ?? [];
$cultures = $data['cultures'] ?? [];
?>
<section class="hero" data-hero="archives"><div class="eyebrow">Accueil › Parcelles et cultures › Archives</div><h1>Archives</h1><p>Consultez, restaurez ou supprimez définitivement vos parcelles et cultures archivées.</p></section>

<div class="two-grid">
  <section class="sheet">
    <div class="section-heading">
      <div><h2 class="section-title">Parcelles archivées</h2><p class="subtitle">Historique des terrains archivés</p></div>
    </div>
    <?php if (!$parcelles): ?>
      <p class="fine">Aucune parcelle archivée.</p>
    <?php else: ?>
      <div class="stack">
        <?php foreach ($parcelles as $p): ?>
        <div class="mini-item">
          <strong><?= e((string) ($p['nom'] ?? '')) ?></strong>
          <p class="small"><?= e((string) ($p['localisation'] ?? '')) ?> · <?= number_format((float) ($p['superficie'] ?? 0), 2, ',', ' ') ?> ha</p>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <section class="sheet">
    <div class="section-heading">
      <div><h2 class="section-title">Cultures archivées</h2><p class="subtitle">Campagnes et récoltes antérieures</p></div>
    </div>
    <?php if (!$cultures): ?>
      <p class="fine">Aucune culture archivée.</p>
    <?php else: ?>
      <div class="stack">
        <?php foreach ($cultures as $c): ?>
        <div class="mini-item">
          <strong><?= e((string) ($c['nom'] ?? '')) ?></strong>
          <p class="small"><?= number_format((float) ($c['superficie'] ?? 0), 2, ',', ' ') ?> ha</p>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
