<?php
$equipements = $data['equipements'] ?? [];
$operationnels = count(array_filter($equipements, static fn(array $eq): bool => ($eq['etat'] ?? '') === 'Opérationnel'));
$enMaintenance = count(array_filter($equipements, static fn(array $eq): bool => ($eq['etat'] ?? '') !== 'Opérationnel'));
$maintenances = $data['maintenances'] ?? [];
?>
<section class="hero" data-hero="equipements"><div class="eyebrow">Accueil › Équipements</div><h1>Équipements agricoles</h1><p>Gérez votre parc matériel, planifiez les révisions et suivez l'historique de maintenance.</p></section>

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">⚙</div><div><strong><?= count($equipements) ?></strong><span>Équipements</span></div></div>
  <div class="kpi"><div class="kpi-icon">✅</div><div><strong><?= $operationnels ?></strong><span>Opérationnels</span></div></div>
  <div class="kpi"><div class="kpi-icon">🛠</div><div><strong><?= $enMaintenance ?></strong><span>À réviser</span></div></div>
  <div class="kpi"><div class="kpi-icon">▤</div><div><strong><?= count($maintenances) ?></strong><span>Maintenances suivies</span></div></div>
</div>

<section class="sheet">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Parc matériel</h2>
      <p class="subtitle">Inventaire des machines et équipements de votre exploitation</p>
    </div>
    <a class="primary-btn" href="<?= route('equipements') ?>">Gérer mes équipements</a>
  </div>
  <?php if (!$equipements): ?>
    <p class="fine">Aucun équipement enregistré pour le moment.</p>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table">
        <thead><tr><th>Équipement</th><th>Type</th><th>État</th><th>Date d'acquisition</th></tr></thead>
        <tbody>
          <?php foreach ($equipements as $eq): ?>
          <tr>
            <td><strong><?= e((string) ($eq['nom'] ?? '')) ?></strong></td>
            <td><span class="muted-pill"><?= e((string) ($eq['type'] ?? '')) ?></span></td>
            <td><span class="status <?= (($eq['etat'] ?? '') === 'Opérationnel' ? '' : 'warning') ?>"><?= e((string) ($eq['etat'] ?? '')) ?></span></td>
            <td><?= e((string) ($eq['date_acquisition'] ?? $eq['maintenance'] ?? '—')) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
