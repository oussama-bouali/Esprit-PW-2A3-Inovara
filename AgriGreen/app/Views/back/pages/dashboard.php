<?php
/** Tableau de bord Administrateur — style DashboardKit avec données réelles MySQL sur les 6 modules. */
$activeParcels = count(array_filter($data['parcelle_records'] ?? [], static fn(array $r): bool => ($r['archived_at'] ?? null) === null));
$activeCrops = count(array_filter($data['culture_records'] ?? [], static fn(array $r): bool => ($r['archived_at'] ?? null) === null));
$publishedListings = count(array_filter($data['annonce_records'] ?? [], static fn(array $r): bool => ($r['statut'] ?? '') === 'Publiée'));
$totalListings = count($data['annonce_records'] ?? []);
$publishedArticles = count(array_filter($data['article_records'] ?? [], static fn(array $r): bool => ($r['statut'] ?? '') === 'Publié'));
$equipementsCount = count($data['equipement_records'] ?? []);
$usersCount = (int) ($data['users_count'] ?? 0);
$expensesTotal = (float) ($data['expenses_total'] ?? 0);

$maintenancesCount = count($data['maintenance_records'] ?? []);
$ik = $data['irrigation_kpis'] ?? [];
$ek = $data['elevage_kpis'] ?? [];
$elevageLots = (int) ($ek['total_lots'] ?? 0);
$totalArrosages = (int) ($ik['total_arrosages'] ?? 0);
$totalWater = (float) ($ik['total_water'] ?? 0);
$totalPlans = (int) ($ik['total_plans'] ?? 0);
$overduePlans = (int) ($ik['overdue_plans'] ?? 0);
$monthlyWater = $ik['monthly'] ?? [];

$maxMonthWater = 0.0;
foreach ($monthlyWater as $m) {
    $maxMonthWater = max($maxMonthWater, (float) ($m['total_eau'] ?? 0));
}

$distribution = [
    ['Parcelles actives', $activeParcels, '#006c49'],
    ['Cultures actives', $activeCrops, '#133320'],
    ['Lots d’élevage', $elevageLots, '#0e7490'],
    ['Plans irrigation', $totalPlans, '#2b8a9e'],
    ['Équipements', $equipementsCount, '#735c00'],
    ['Annonces résidus', $totalListings, '#3da370'],
    ['Articles publiés', $publishedArticles, '#b5892a'],
];
$distTotal = array_sum(array_column($distribution, 1));
?>
<div class="dk-grid">
  <!-- En-tête exécutif du tableau de bord -->
  <section class="dk-hero-bar" aria-label="Synthèse administration">
    <div class="dk-hero-copy">
      <span class="dk-hero-eyebrow">Console Admin</span>
      <h1>Tableau de bord</h1>
      <p>Vue d’ensemble en temps réel des exploitations, modules et indicateurs AgriGreen.</p>
    </div>
    <div class="dk-hero-actions">
      <a class="ag-btn-excel" href="<?= e(route('admin') . '&export=xlsx') ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13l4 5m0-5-4 5m8-5v5"/></svg>
        <span>Exporter le bilan</span>
      </a>
    </div>
  </section>

  <div class="dk-switch" role="group" aria-label="Vues du tableau de bord" hidden>
    <button aria-controls="synthese" aria-pressed="true">Synthèse</button>
    <button aria-controls="activite" aria-pressed="false">Activité</button>
    <button aria-controls="exports" aria-pressed="false">Exports Excel</button>
  </div>
  <div id="synthese" class="adm-overview">
    <div class="adm-totals">
      <?php foreach ([
        ['admin-utilisateurs', 'Utilisateurs', $usersCount, 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75'],
        ['admin-exploitations', 'Parcelles actives', $activeParcels, 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'],
        ['admin-exploitations', 'Cultures actives', $activeCrops, 'M12 22V10M12 10C12 5.5 8.5 3 4 3c0 4.5 2.5 7 8 7ZM12 13c0-4.5 3.5-7 8-7 0 4.5-2.5 7-8 7Z'],
        ['admin-elevage', 'Lots d’élevage', $elevageLots, 'M3 4l4 3h10l4-3-1 6-3 1v6l-3 4h-4l-3-4v-6l-3-1ZM10 16h4'],
      ] as [$target, $label, $count, $iconPath]): ?>
        <a href="<?= route($target) ?>">
          <span class="adm-total-head">
            <span class="adm-total-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="<?= e($iconPath) ?>"/></svg></span>
            <span><?= e($label) ?></span>
          </span>
          <strong><?= $count ?></strong>
        </a>
      <?php endforeach ?>
    </div>
    <section class="dk-card dk-report-card">
      <div>
        <h2 class="dk-card-title">Irrigation sur six mois</h2>
        <div class="adm-water">
          <strong><?= number_format(array_sum(array_column($monthlyWater, 'total_eau')), 1, ',', ' ') ?> m³ au total</strong>
          <a href="<?= route('admin-irrigation') ?>"><?= $overduePlans === 0 ? 'Voir les plans' : $overduePlans . ($overduePlans === 1 ? ' plan en retard' : ' plans en retard') ?> →</a>
        </div>
      </div>

      <?php if (!$monthlyWater): ?>
        <p class="dk-card-sub">Aucun arrosage enregistré sur cette période.</p>
      <?php else: ?>
      <div class="dk-chart-box">
        <div class="dk-bars-chart">
          <?php foreach ($monthlyWater as $m):
            $vol = (float) ($m['total_eau'] ?? 0);
            $pct = $maxMonthWater > 0 && $vol > 0 ? max(10, (int) round(($vol / $maxMonthWater) * 100)) : 6;
          ?>
          <div class="dk-bar-item" title="<?= e((string) $m['label']) ?> : <?= number_format($vol, 2, ',', ' ') ?> m³ (<?= (int) ($m['nb_arrosages'] ?? 0) ?> arrosage(s))">
            <span class="dk-bar-val"><?= $vol > 0 ? number_format($vol, 1, ',', ' ') : '0' ?></span>
            <div class="dk-bar-pill <?= $vol <= 0 ? 'dk-bar-pill--empty' : '' ?>" style="height:<?= $pct ?>%"></div>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="dk-bar-labels">
          <?php foreach ($monthlyWater as $m): ?>
            <span><?= e((string) $m['label']) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- Rangée inférieure : Donut répartition (gauche) | 4 Cartes d'accent 2x2 (droite) -->
  <div id="activite" class="dk-row-bottom">
    <section class="dk-card">
      <h2 class="dk-card-title">Répartition des activités AgriGreen</h2>
      <p class="dk-card-sub">Distribution en temps réel des données enregistrées dans les 6 modules</p>
      <div class="dk-donut-layout" data-adm-donut>
        <?php
        $radius = 56;
        $circ = 2 * M_PI * $radius;
        $offset = 0.0;
        ?>
        <svg class="dk-donut-svg" width="168" height="168" viewBox="0 0 164 164" role="img" aria-label="Répartition des activités AgriGreen">
          <circle class="dk-donut-track" cx="82" cy="82" r="<?= $radius ?>" fill="none" stroke="#e4ebe6" stroke-width="22"></circle>
          <?php if ($distTotal > 0): foreach ($distribution as $segIdx => [$lbl, $cnt, $col]):
            if ($cnt <= 0) continue;
            $seg = ($cnt / $distTotal) * $circ;
          ?>
          <circle class="dk-donut-seg"
                  data-donut-idx="<?= (int) $segIdx ?>"
                  data-donut-seg="<?= number_format($seg, 2, '.', '') ?>"
                  data-donut-circ="<?= number_format($circ, 2, '.', '') ?>"
                  cx="82" cy="82" r="<?= $radius ?>" fill="none"
                  stroke="<?= e($col) ?>" stroke-width="22"
                  stroke-dasharray="<?= number_format($seg, 2, '.', '') ?> <?= number_format($circ, 2, '.', '') ?>"
                  stroke-dashoffset="<?= number_format(-$offset, 2, '.', '') ?>"
                  transform="rotate(-90 82 82)"></circle>
          <?php $offset += $seg; endforeach; endif; ?>
          <text class="dk-donut-total" x="82" y="79" text-anchor="middle" font-size="21" font-weight="800" fill="#133320"><?= $distTotal ?></text>
          <text class="dk-donut-sub" x="82" y="97" text-anchor="middle" font-size="11" fill="#55675d">enregistrements</text>
        </svg>

        <div class="dk-donut-legend">
          <?php foreach ($distribution as $segIdx => [$lbl, $cnt, $col]):
            $pct = $distTotal > 0 ? round(($cnt / $distTotal) * 100, 1) : 0.0;
          ?>
          <div class="dk-legend-item" data-donut-legend="<?= (int) $segIdx ?>">
            <span class="dk-legend-left">
              <span class="dk-legend-dot" style="background:<?= e($col) ?>"></span>
              <?= e($lbl) ?>
            </span>
            <span class="dk-legend-num"><?= $cnt ?> (<?= number_format($pct, 0) ?>%)</span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <div class="dk-highlight-grid">
      <a class="dk-hi-card" href="<?= route('admin-annonces') ?>">
        <div>
          <span>Annonces résidus</span>
          <strong><?= $publishedListings ?> / <?= $totalListings ?></strong>
          <small>Annonces publiées</small>
        </div>
        <span class="dk-hi-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M7 19a3 3 0 1 1 0-6h10a3 3 0 1 1 0 6H7ZM4 8l4-4 4 4"/></svg>
        </span>
      </a>

      <a class="dk-hi-card dk-hi-card--accent" href="<?= route('admin-irrigation') ?>">
        <div>
          <span>Volume d'eau total</span>
          <strong><?= number_format($totalWater, 1, ',', ' ') ?> m³</strong>
          <small><?= $totalArrosages ?> arrosages</small>
        </div>
        <span class="dk-hi-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M12 2.7C12 2.7 6 9.5 6 14a6 6 0 1 0 12 0c0-4.5-6-11.3-6-11.3Z"/></svg>
        </span>
      </a>

      <a class="dk-hi-card dk-hi-card--emerald" href="<?= route('admin-budget') ?>">
        <div>
          <span>Dépenses cumulées</span>
          <strong><?= number_format($expensesTotal, 2, ',', ' ') ?> DT</strong>
          <small>Budgets &amp; alertes seuils</small>
        </div>
        <span class="dk-hi-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M3 7h18v12H3zM16 13h2M3 10h18"/></svg>
        </span>
      </a>

      <a class="dk-hi-card" href="<?= route('admin-equipements') ?>">
        <div>
          <span>Parc équipements</span>
          <strong><?= $equipementsCount ?></strong>
          <small><?= $maintenancesCount ?> maintenance(s) suivie(s)</small>
        </div>
        <span class="dk-hi-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4Z"/></svg>
        </span>
      </a>
    </div>
  </div>

  <!-- Accès rapides & Exports Excel harmonisés pour les 6 modules -->
  <section id="exports" class="dk-card">
    <h2 class="dk-card-title">Exports Excel</h2>
    <div class="dk-export-strip" aria-label="Exports Excel rapides par module">
      <a class="dk-export-chip" href="<?= e(route('admin-exploitations') . '&export=xlsx') ?>">Excel Parcelles</a>
      <a class="dk-export-chip" href="<?= e(route('admin-elevage') . '&export=xlsx') ?>">Excel Élevage</a>
      <a class="dk-export-chip" href="<?= e(route('admin-irrigation') . '&export=xlsx') ?>">Excel Irrigation</a>
      <a class="dk-export-chip" href="<?= e(route('admin-annonces') . '&export=xlsx') ?>">Excel Résidus</a>
      <a class="dk-export-chip" href="<?= e(route('admin-articles') . '&export=xlsx') ?>">Excel Conseils</a>
      <a class="dk-export-chip" href="<?= e(route('admin-equipements') . '&export=xlsx') ?>">Excel Équipements</a>
      <a class="dk-export-chip" href="<?= e(route('admin-budget') . '&export=xlsx') ?>">Excel Dépenses</a>
      <a class="dk-export-chip" href="<?= e(route('admin-boutique') . '&export=xlsx') ?>">Excel Boutique</a>
      <a class="dk-export-chip" href="<?= e(route('admin-forum') . '&export=xlsx') ?>">Excel Forum</a>
    </div>
  </section>
</div>
