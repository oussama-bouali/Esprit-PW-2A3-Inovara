<?php
/** Tableau de bord Administrateur — style DashboardKit avec données réelles MySQL sur les 6 modules. */
$activeParcels = count(array_filter($data['parcelle_records'] ?? [], static fn(array $r): bool => ($r['archived_at'] ?? null) === null));
$activeCrops = count(array_filter($data['culture_records'] ?? [], static fn(array $r): bool => ($r['archived_at'] ?? null) === null));
$publishedListings = count(array_filter($data['annonce_records'] ?? [], static fn(array $r): bool => ($r['statut'] ?? '') === 'Publiée'));
$totalListings = count($data['annonce_records'] ?? []);
$publishedArticles = count(array_filter($data['article_records'] ?? [], static fn(array $r): bool => ($r['statut'] ?? '') === 'Publié'));
$categoriesCount = count($data['category_records'] ?? []);
$equipementsCount = count($data['equipement_records'] ?? []);
$maintenancesCount = count($data['maintenance_records'] ?? []);
$totalParcelsHa = array_sum(array_map(static fn(array $r): float => ($r['archived_at'] ?? null) === null ? (float) ($r['superficie'] ?? 0) : 0.0, $data['parcelle_records'] ?? []));
$totalResiduesKg = array_sum(array_map(static fn(array $r): float => (float) ($r['quantite'] ?? 0), $data['annonce_records'] ?? []));
$totalArticleViews = array_sum(array_map(static fn(array $r): int => (int) ($r['views'] ?? 0), $data['article_records'] ?? []));
$totalMaintCost = array_sum(array_map(static fn(array $r): float => (float) ($r['cout'] ?? 0), $data['maintenance_records'] ?? []));
$opEquipCount = count(array_filter($data['equipement_records'] ?? [], static fn(array $r): bool => ($r['etat'] ?? '') === 'Opérationnel'));
$usersCount = (int) ($data['users_count'] ?? 0);
$farmersCount = (int) ($data['farmers_count'] ?? 0);
$expensesCount = (int) ($data['expenses_count'] ?? 0);
$expensesTotal = (float) ($data['expenses_total'] ?? 0);
$expensesMonthly = array_reverse($data['expenses_monthly'] ?? []);
$taskStats = $data['equipment_task_stats'] ?? ['total' => 0, 'open' => 0, 'overdue' => 0, 'due_soon' => 0];
$upcomingTasks = $data['upcoming_equipment_tasks'] ?? [];
$healthStats = $data['equipment_health_stats'] ?? [];
$healthRows = $data['platform_equipment'] ?? [];
$activityRows = $data['platform_logs'] ?? [];

$ik = $data['irrigation_kpis'] ?? [];
$totalWater = (float) ($ik['total_water'] ?? 0);
$totalArrosages = (int) ($ik['total_arrosages'] ?? 0);
$activePlans = (int) ($ik['active_plans'] ?? 0);
$totalPlans = (int) ($ik['total_plans'] ?? 0);
$overduePlans = (int) ($ik['overdue_plans'] ?? 0);
$avgWater = (float) ($ik['avg_water_per_arrosage'] ?? 0);
$monthlyWater = $ik['monthly'] ?? [];

$maxMonthWater = 0.0;
foreach ($monthlyWater as $m) {
    $maxMonthWater = max($maxMonthWater, (float) ($m['total_eau'] ?? 0));
}

$maxExpMonth = 0.0;
foreach ($expensesMonthly as $em) {
    $maxExpMonth = max($maxExpMonth, (float) ($em['total'] ?? 0));
}

// Données du Donut de répartition des entités de la plateforme (palette AgriGreen)
$distribution = [
    ['Parcelles actives', $activeParcels, '#006c49'],
    ['Cultures actives', $activeCrops, '#133320'],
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
      <span class="dk-hero-eyebrow">Console d'administration · Données en temps réel</span>
      <h1>Tableau de bord global</h1>
      <p>Supervision unifiée des exploitations, irrigation, équipements, résidus agricoles, conseils et finances.</p>
    </div>
    <div class="dk-hero-actions">
      <a class="ag-btn-excel" href="<?= e(route('admin') . '&export=xlsx') ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13l4 5m0-5-4 5m8-5v5"/></svg>
        <span>Rapport global Excel (.xlsx)</span>
      </a>
      <a class="outline-btn" href="<?= route('admin-suivi-modules') ?>">Suivi des modules</a>
    </div>
  </section>

  <!-- Rangée supérieure : Matrice 2x3 + 2 cartes analytiques (gauche) | Rapport mensuel (droite) -->
  <div class="dk-row-top">
    <div class="dk-left-stack">
      <!-- Matrice 6 KPI (2x3) -->
      <section class="dk-card dk-card--flush" aria-label="Indicateurs globaux">
        <div class="dk-stat-matrix">
          <a class="dk-stat-cell" href="<?= route('admin-utilisateurs') ?>">
            <span class="dk-stat-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87"/></svg>
            </span>
            <div>
              <strong><?= $usersCount ?></strong>
              <span>Utilisateurs</span>
            </div>
          </a>

          <a class="dk-stat-cell" href="<?= route('admin-exploitations') ?>">
            <span class="dk-stat-icon dk-stat-icon--emerald" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></svg>
            </span>
            <div>
              <strong><?= $activeParcels ?></strong>
              <span>Parcelles</span>
            </div>
          </a>

          <a class="dk-stat-cell" href="<?= route('admin-exploitations') ?>">
            <span class="dk-stat-icon dk-stat-icon--emerald" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M12 22V10M12 10C12 5.5 8.5 3 4 3c0 4.5 2.5 7 8 7ZM12 13c0-4.5 3.5-7 8-7 0 4.5-2.5 7-8 7Z"/></svg>
            </span>
            <div>
              <strong><?= $activeCrops ?></strong>
              <span>Cultures</span>
            </div>
          </a>

          <a class="dk-stat-cell" href="<?= route('admin-irrigation') ?>">
            <span class="dk-stat-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M12 2.7C12 2.7 6 9.5 6 14a6 6 0 1 0 12 0c0-4.5-6-11.3-6-11.3Z"/></svg>
            </span>
            <div>
              <strong><?= $activePlans ?> / <?= $totalPlans ?></strong>
              <span>Plans actifs</span>
            </div>
          </a>

          <a class="dk-stat-cell" href="<?= route('admin-equipements') ?>">
            <span class="dk-stat-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4Z"/></svg>
            </span>
            <div>
              <strong><?= $equipementsCount ?></strong>
              <span>Équipements</span>
            </div>
          </a>

          <a class="dk-stat-cell" href="<?= route('admin-articles') ?>">
            <span class="dk-stat-icon dk-stat-icon--emerald" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M4 5h16v14H4zM8 9h8M8 13h8M8 17h5"/></svg>
            </span>
            <div>
              <strong><?= $publishedArticles ?></strong>
              <span>Conseils publiés</span>
            </div>
          </a>
        </div>
      </section>

      <!-- Deux cartes analytiques côte à côte -->
      <div class="dk-two-mini">
        <!-- Carte Irrigation & Eau -->
        <section class="dk-mini-card">
          <div class="dk-mini-head">
            <div class="dk-mini-big"><?= number_format($totalWater, 1, ',', ' ') ?> m³</div>
            <div class="dk-mini-sub">Suivi Irrigation Global</div>
            <p class="dk-mini-desc">Volume d'eau cumulé sur l'ensemble des parcelles suivies.</p>
          </div>
          <svg class="dk-mini-wave" viewBox="0 0 260 54" preserveAspectRatio="none" aria-hidden="true">
            <defs>
              <linearGradient id="dkWaveGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="#006c49" stop-opacity="0.32"/>
                <stop offset="100%" stop-color="#006c49" stop-opacity="0.03"/>
              </linearGradient>
            </defs>
            <g class="dk-wave-group">
              <path class="dk-wave-fill" d="M0,42 Q35,16 70,32 T140,22 T210,30 T260,14 L260,54 L0,54 Z" fill="url(#dkWaveGrad)"/>
              <path class="dk-wave-line" d="M0,42 Q35,16 70,32 T140,22 T210,30 T260,14" fill="none" stroke="#006c49" stroke-width="2.2" stroke-linecap="round"/>
            </g>
          </svg>
          <div class="dk-mini-band">
            <div><strong><?= $totalArrosages ?></strong><span>Arrosages</span></div>
            <div><strong><?= $activePlans ?></strong><span>Actifs</span></div>
            <div><strong><?= $overduePlans ?></strong><span>En retard</span></div>
          </div>
        </section>

        <!-- Carte Dépenses & Opérations -->
        <section class="dk-mini-card">
          <div class="dk-mini-head">
            <div class="dk-mini-big"><?= number_format($expensesTotal, 0, ',', ' ') ?> DT</div>
            <div class="dk-mini-sub dk-mini-sub--emerald">Dépenses &amp; Opérations</div>
            <p class="dk-mini-desc">Suivi financier global et maintenances documentées.</p>
          </div>
          <div class="dk-mini-metrics">
            <div><strong><?= $expensesCount ?></strong><span>Dépenses</span></div>
            <div><strong><?= $categoriesCount ?></strong><span>Catégories</span></div>
            <div><strong><?= $maintenancesCount ?></strong><span>Maintenances</span></div>
          </div>
          <div class="dk-spark-row" aria-hidden="true">
            <?php
            $bars = $expensesMonthly ?: array_fill(0, 8, ['total' => 0]);
            while (count($bars) < 8) {
                array_unshift($bars, ['total' => 0]);
            }
            foreach (array_slice($bars, -8) as $b):
                $val = (float) ($b['total'] ?? 0);
                $h = $maxExpMonth > 0 && $val > 0 ? max(18, (int) round(($val / $maxExpMonth) * 100)) : 14;
            ?>
              <span class="dk-spark-bar <?= $val <= 0 ? 'dk-spark-bar--muted' : '' ?>" style="height:<?= $h ?>%"></span>
            <?php endforeach; ?>
          </div>
        </section>
      </div>
    </div>

    <!-- Grande carte droite : Rapport mensuel d'irrigation -->
    <section class="dk-card dk-report-card">
      <div>
        <h2 class="dk-card-title">Rapport mensuel d'irrigation (6 derniers mois)</h2>
        <p class="dk-card-sub">Consommation globale d'eau enregistrée par tous les agriculteurs</p>
        <div class="dk-report-kpis">
          <div>
            <strong><?= number_format($totalWater, 2, ',', ' ') ?> m³</strong>
            <span>Volume total consommé</span>
          </div>
          <div>
            <strong><?= number_format($avgWater, 2, ',', ' ') ?> m³</strong>
            <span>Moyenne par arrosage</span>
          </div>
          <div>
            <strong><?= $farmersCount ?></strong>
            <span>Agriculteurs actifs</span>
          </div>
        </div>
      </div>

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
    </section>
  </div>

  <!-- Rangée inférieure : Donut répartition (gauche) | 4 Cartes d'accent 2x2 (droite) -->
  <div class="dk-row-bottom">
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
          <text x="82" y="97" text-anchor="middle" font-size="11" fill="#55675d">enregistrements</text>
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
          <small><?= $totalArrosages ?> arrosages · Exporter Excel</small>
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
  <section class="dk-card">
    <h2 class="dk-card-title">Accès rapide &amp; exports Excel des 6 modules</h2>
    <p class="dk-card-sub">Indicateurs consolidés et exportation directe en classeur Excel (.xlsx) pour chaque module AgriGreen</p>
    <div class="dk-quick-grid">
      <a class="dk-quick-link" href="<?= route('admin-exploitations') ?>">
        <div><strong>Parcelles &amp; Cultures</strong><small><?= $activeParcels ?> parcelles · <?= number_format($totalParcelsHa, 1, ',', ' ') ?> ha · <?= $activeCrops ?> cultures</small></div>
        <span class="dk-quick-arrow">→</span>
      </a>
      <a class="dk-quick-link" href="<?= route('admin-irrigation') ?>">
        <div><strong>Irrigation &amp; Arrosages</strong><small><?= number_format($totalWater, 1, ',', ' ') ?> m³ · <?= $totalArrosages ?> arrosages · <?= $activePlans ?> actifs</small></div>
        <span class="dk-quick-arrow">→</span>
      </a>
      <a class="dk-quick-link" href="<?= route('admin-residus-statistiques') ?>">
        <div><strong>Résidus &amp; Impact</strong><small><?= $publishedListings ?> / <?= $totalListings ?> publiées · <?= number_format($totalResiduesKg, 0, ',', ' ') ?> kg</small></div>
        <span class="dk-quick-arrow">→</span>
      </a>
      <a class="dk-quick-link" href="<?= route('admin-articles') ?>">
        <div><strong>Articles écologiques</strong><small><?= $publishedArticles ?> publiés · <?= $totalArticleViews ?> vues cumulées</small></div>
        <span class="dk-quick-arrow">→</span>
      </a>
      <a class="dk-quick-link" href="<?= route('admin-equipements') ?>">
        <div><strong>Équipements &amp; Maintenances</strong><small><?= $opEquipCount ?> / <?= $equipementsCount ?> opérationnels · <?= number_format($totalMaintCost, 0, ',', ' ') ?> DT</small></div>
        <span class="dk-quick-arrow">→</span>
      </a>
      <a class="dk-quick-link" href="<?= route('admin-budget') ?>">
        <div><strong>Budget &amp; Dépenses</strong><small><?= number_format($expensesTotal, 2, ',', ' ') ?> DT · <?= $expensesCount ?> dépenses · <?= $categoriesCount ?> catégories</small></div>
        <span class="dk-quick-arrow">→</span>
      </a>
    </div>
    <div class="dk-export-strip" aria-label="Exports Excel rapides par module">
      <a class="dk-export-chip" href="<?= e(route('admin-exploitations') . '&export=xlsx') ?>">Excel Parcelles</a>
      <a class="dk-export-chip" href="<?= e(route('admin-irrigation') . '&export=xlsx') ?>">Excel Irrigation</a>
      <a class="dk-export-chip" href="<?= e(route('admin-annonces') . '&export=xlsx') ?>">Excel Résidus</a>
      <a class="dk-export-chip" href="<?= e(route('admin-articles') . '&export=xlsx') ?>">Excel Conseils</a>
      <a class="dk-export-chip" href="<?= e(route('admin-equipements') . '&export=xlsx') ?>">Excel Équipements</a>
      <a class="dk-export-chip" href="<?= e(route('admin-budget') . '&export=xlsx') ?>">Excel Dépenses</a>
      <a class="dk-export-chip" href="<?= e(route('admin-boutique') . '&export=xlsx') ?>">Excel Boutique</a>
    </div>
  </section>
  <section class="dk-card">
    <div class="dk-card-header">
      <div>
        <h2 class="dk-card-title">Santé du parc et tâches d’équipement</h2>
        <p class="dk-card-sub">État réel du matériel, échéances et responsables</p>
      </div>
      <a class="outline-btn" href="<?=route('admin-taches-equipement')?>">Gérer les tâches</a>
    </div>
    <div class="dk-stat-matrix">
      <div class="dk-stat-cell"><div><strong><?=(int)($healthStats['average_score']??0)?> / 100</strong><span>Score moyen de santé</span></div></div>
      <div class="dk-stat-cell"><div><strong><?=(int)($healthStats['critical']??0)?></strong><span>Équipements critiques</span></div></div>
      <div class="dk-stat-cell"><div><strong><?=(int)$taskStats['open']?></strong><span>Tâches ouvertes</span></div></div>
      <div class="dk-stat-cell"><div><strong><?=(int)$taskStats['overdue']?></strong><span>Tâches en retard</span></div></div>
    </div>
    <?php if ($upcomingTasks): ?>
    <div class="dk-quick-grid">
      <?php foreach (array_slice($upcomingTasks, 0, 5) as $task): ?>
        <div class="dk-quick-link">
          <div>
            <strong><?=e($task['title'])?></strong>
            <small><?=e($task['equipment_name'])?> · <?=e($task['assignee_name'])?> · <?=$task['due_date'] ? e($task['due_date']) : 'Sans échéance'?></small>
          </div>
          <span class="task-status"><?=e($task['status'])?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
      <p class="dk-card-sub">Aucune tâche d’équipement en attente.</p>
    <?php endif; ?>
  </section>
  <?php if ($healthRows || $activityRows): ?>
  <section class="dk-two-mini">
    <article class="dk-mini-card">
      <h2 class="dk-card-title">Équipements à surveiller</h2>
      <?php if (!$healthRows): ?><p>Aucun équipement enregistré.</p><?php endif; ?>
      <?php foreach ($healthRows as $equipment): ?>
        <p><strong><?=e($equipment['nom'])?></strong> · <?=e($equipment['owner_name'])?> · <?=(int)$equipment['health_score']?>/100</p>
      <?php endforeach; ?>
    </article>
    <article class="dk-mini-card">
      <h2 class="dk-card-title">Activité récente</h2>
      <?php if (!$activityRows): ?><p>Aucune activité enregistrée.</p><?php endif; ?>
      <?php foreach ($activityRows as $activity): ?>
        <p><strong><?=e($activity['description'])?></strong><br><small><?=e($activity['actor_name']??'Système')?> · <?=e($activity['created_at'])?></small></p>
      <?php endforeach; ?>
    </article>
  </section>
  <?php endif; ?>
</div>
