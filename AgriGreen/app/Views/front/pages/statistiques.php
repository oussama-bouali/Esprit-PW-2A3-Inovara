<?php
$parcelles = $data['parcelles'] ?? [];
$cultures = $data['cultures'] ?? [];
$parcelCount = count($parcelles);
$cropCount = count($cultures);
$totalArea = array_sum(array_map(static fn(array $p): float => (float) ($p['superficie'] ?? 0), $parcelles));
$cultivatedArea = array_sum(array_map(static fn(array $c): float => (float) ($c['superficie'] ?? 0), $cultures));

$statusCounts = ['production' => 0, 'preparation' => 0, 'jachere' => 0];
foreach ($parcelles as $p) {
    $st = (string) ($p['statut'] ?? 'production');
    if (isset($statusCounts[$st])) {
        $statusCounts[$st]++;
    } else {
        $statusCounts['production']++;
    }
}
$prodPct = $parcelCount > 0 ? (int) round(($statusCounts['production'] / $parcelCount) * 100) : 0;
$prepPct = $parcelCount > 0 ? (int) round(($statusCounts['preparation'] / $parcelCount) * 100) : 0;
$jachPct = $parcelCount > 0 ? max(0, 100 - $prodPct - $prepPct) : 0;
$donutStyle = $parcelCount > 0
    ? sprintf('background:conic-gradient(#28734b 0 %d%%,#b37d10 %d%% %d%%,#298ca6 %d%% 100%%)', $prodPct, $prodPct, $prodPct + $prepPct, $prodPct + $prepPct)
    : 'background:conic-gradient(#d9ddd5 0 100%)';

$byParcelArea = [];
foreach ($cultures as $c) {
    $pid = (int) ($c['parcelle_id'] ?? 0);
    $byParcelArea[$pid] = ($byParcelArea[$pid] ?? 0.0) + (float) ($c['superficie'] ?? 0);
}
?>
<section class="hero" data-hero="statistiques"><div class="eyebrow">Accueil › Parcelles › Statistiques</div><h1>Statistiques — Parcelles et cultures</h1><p>Visualisez en temps réel les surfaces, l'état des parcelles et la répartition géographique de votre exploitation.</p></section>

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">▦</div><div><strong><?= $parcelCount ?></strong><span>Parcelles actives</span></div></div>
  <div class="kpi"><div class="kpi-icon">◫</div><div><strong><?= number_format($totalArea, 2, ',', ' ') ?> ha</strong><span>Surface totale</span></div></div>
  <div class="kpi"><div class="kpi-icon">🌱</div><div><strong><?= $cropCount ?></strong><span>Cultures actives</span></div></div>
  <div class="kpi"><div class="kpi-icon">↗</div><div><strong><?= number_format($cultivatedArea, 2, ',', ' ') ?> ha</strong><span>Surface cultivée</span></div></div>
</div>

<div class="two-grid">
  <section class="sheet">
    <h2 class="section-title">Occupation des parcelles</h2>
    <p class="subtitle" style="margin-bottom:12px">Part de superficie cultivée par parcelle active</p>
    <?php if (!$parcelles): ?>
      <p class="fine">Aucune parcelle enregistrée pour le moment. <a href="<?= route('ajouter-parcelle') ?>">Ajouter une parcelle</a>.</p>
    <?php else: ?>
      <div class="chartbars">
        <?php foreach (array_slice($parcelles, 0, 6) as $p):
          $pArea = (float) ($p['superficie'] ?? 0);
          $used = (float) ($byParcelArea[(int) ($p['id'] ?? 0)] ?? 0);
          $pct = $pArea > 0 ? min(100, max(8, (int) round(($used / $pArea) * 100))) : 8;
        ?>
          <span style="--h:<?= $pct ?>%" title="<?= e((string) ($p['nom'] ?? '')) ?> : <?= number_format($used, 2, ',', ' ') ?> / <?= number_format($pArea, 2, ',', ' ') ?> ha"><small><?= e(mb_substr((string) ($p['nom'] ?? ''), 0, 10, 'UTF-8')) ?></small></span>
        <?php endforeach; ?>
      </div>
      <p class="fine" style="margin-top:14px">Calculé en temps réel à partir de vos parcelles et cultures enregistrées.</p>
    <?php endif; ?>
  </section>

  <section class="sheet">
    <h2 class="section-title">Statut des parcelles</h2>
    <p class="subtitle" style="margin-bottom:12px">Répartition réelle de l'exploitation</p>
    <div class="donut" style="<?= e($donutStyle) ?>"></div>
    <?php if ($parcelCount === 0): ?>
      <p class="fine" style="text-align:center;margin-top:14px">Aucune parcelle active à répartir.</p>
    <?php else: ?>
      <div style="display:flex;justify-content:center;gap:16px;margin-top:14px;flex-wrap:wrap">
        <span style="font-size:12px;font-weight:700;color:#28734b">● Production (<?= $prodPct ?>%)</span>
        <span style="font-size:12px;font-weight:700;color:#b37d10">● Préparation (<?= $prepPct ?>%)</span>
        <span style="font-size:12px;font-weight:700;color:#298ca6">● Jachère (<?= $jachPct ?>%)</span>
      </div>
    <?php endif; ?>
  </section>
</div>

<section class="sheet" style="margin-top:18px">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Répartition géographique des exploitations</h2>
      <p class="subtitle">Implantation de vos parcelles actives sur le territoire tunisien</p>
    </div>
  </div>
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:center" class="two-grid">
    <div style="display:flex;justify-content:center;align-items:center;padding:12px">
      <img src="public/img/15_carte_tunisie.png" alt="Carte de Tunisie" style="max-height:240px;object-fit:contain;filter:drop-shadow(0 4px 12px rgba(0,0,0,.08))">
    </div>
    <div class="stack">
      <?php if (!$parcelles): ?>
        <div class="mini-item">
          <div><strong>Aucune parcelle enregistrée</strong><div class="fine">Ajoutez vos parcelles pour visualiser leur implantation régionale.</div></div>
        </div>
      <?php else: ?>
        <?php foreach ($parcelles as $p): ?>
          <div class="mini-item" style="display:flex;justify-content:space-between;align-items:center">
            <div><strong><?= e((string) ($p['localisation'] ?? 'Tunisie')) ?></strong><div class="fine"><?= e((string) ($p['nom'] ?? '')) ?></div></div>
            <span class="status"><?= number_format((float) ($p['superficie'] ?? 0), 2, ',', ' ') ?> ha</span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>
