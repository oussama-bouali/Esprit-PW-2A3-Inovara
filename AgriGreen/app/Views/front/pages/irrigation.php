<?php
$plans = $data['plans'] ?? [];
$activePlans = count(array_filter($plans, static fn(array $p): bool => ($p['statut'] ?? '') === 'Actif'));
$arrosages = $data['arrosages'] ?? [];
$parcelsConcerned = count(array_unique(array_filter(array_map(static fn(array $p): string => (string) ($p['parcelle_id'] ?? $p['parcelle'] ?? ''), $plans))));
?>
<section class="hero" data-hero="irrigation"><div class="eyebrow">Accueil › Irrigation</div><h1>Gestion de l'irrigation</h1><p>Planifiez, suivez et gérez les arrosages de vos parcelles.</p></section>
<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">💧</div><div><strong><?= count($plans) ?></strong><span>Plans d'irrigation</span></div></div>
  <div class="kpi"><div class="kpi-icon">☘</div><div><strong><?= $activePlans ?></strong><span>Plans actifs</span></div></div>
  <div class="kpi"><div class="kpi-icon">▦</div><div><strong><?= $parcelsConcerned ?></strong><span>Parcelles concernées</span></div></div>
  <div class="kpi"><div class="kpi-icon">▤</div><div><strong><?= count($arrosages) ?></strong><span>Arrosages enregistrés</span></div></div>
</div>
<section class="sheet">
  <div class="section-heading">
    <div><h2 class="section-title">Mes plans d'irrigation</h2><p class="subtitle">Suivi des plans d'irrigation enregistrés sur votre exploitation.</p></div>
    <a class="primary-btn" href="<?= route('irrigation') ?>">Gérer mes plans</a>
  </div>
  <?php if (!$plans): ?>
    <p class="fine">Aucun plan d'irrigation enregistré pour le moment.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table" id="table-plans">
        <thead><tr><th>Plan</th><th>Méthode</th><th>Fréquence</th><th>Statut</th></tr></thead>
        <tbody>
          <?php foreach ($plans as $p): ?>
          <tr>
            <td><strong><?= e((string) ($p['nom'] ?? '')) ?></strong></td>
            <td><?= e((string) ($p['methode'] ?? '')) ?></td>
            <td><?= e((string) ($p['frequence'] ?? $p['freq'] ?? '')) ?></td>
            <td><span class="status <?= (($p['statut'] ?? '') === 'Actif' ? '' : 'muted') ?>"><?= e((string) ($p['statut'] ?? '')) ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
