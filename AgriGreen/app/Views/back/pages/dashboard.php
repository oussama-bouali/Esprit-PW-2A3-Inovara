<?php
/** Tableau de bord Administrateur — console exécutive complète avec données temps réel MySQL. */
$admEn = function_exists('currentLang') && currentLang() === 'en';
$activeParcels = count(array_filter($data['parcelle_records'] ?? [], static fn(array $r): bool => ($r['archived_at'] ?? null) === null));
$activeCrops = count(array_filter($data['culture_records'] ?? [], static fn(array $r): bool => ($r['archived_at'] ?? null) === null));
$publishedListings = count(array_filter($data['annonce_records'] ?? [], static fn(array $r): bool => ($r['statut'] ?? '') === 'Publiée'));
$totalListings = count($data['annonce_records'] ?? []);
$pendingListings = max(0, $totalListings - $publishedListings);
$publishedArticles = count(array_filter($data['article_records'] ?? [], static fn(array $r): bool => ($r['statut'] ?? '') === 'Publié'));
$totalArticles = count($data['article_records'] ?? []);
$equipements = $data['equipement_records'] ?? [];
$equipementsCount = count($equipements);
$equipAlerts = count(array_filter($equipements, static fn(array $eq): bool => ($eq['etat'] ?? 'Opérationnel') !== 'Opérationnel'));
$usersCount = (int) ($data['users_count'] ?? 0);
$farmersCount = (int) ($data['farmers_count'] ?? 0);
$bannedUsers = (int) ($data['banned_users_count'] ?? 0);
$recentUsers = $data['recent_users'] ?? [];
$expensesTotal = (float) ($data['expenses_total'] ?? 0);
$expensesCount = (int) ($data['expenses_count'] ?? 0);
$expensesMonthly = $data['expenses_monthly'] ?? [];

$maintenancesCount = count($data['maintenance_records'] ?? []);
$ik = $data['irrigation_kpis'] ?? [];
$ek = $data['elevage_kpis'] ?? [];
$fk = $data['forum_kpis'] ?? [];
$bk = $data['boutique_kpis'] ?? [];
$supportUnread = (int) ($data['support_unread'] ?? 0);

$elevageLots = (int) ($ek['total_lots'] ?? 0);
$elevageHeads = (int) ($ek['total_heads'] ?? 0);
$elevageHealthyRate = (float) ($ek['healthy_rate'] ?? 100);
$totalArrosages = (int) ($ik['total_arrosages'] ?? 0);
$totalWater = (float) ($ik['total_water'] ?? 0);
$totalPlans = (int) ($ik['total_plans'] ?? 0);
$overduePlans = (int) ($ik['overdue_plans'] ?? 0);
$monthlyWater = $ik['monthly'] ?? [];

$forumTopics = (int) ($fk['total_topics'] ?? 0);
$forumOpen = (int) ($fk['open_topics'] ?? 0);
$forumReplies = (int) ($fk['total_replies'] ?? 0);
$btqProducts = (int) ($bk['total_products'] ?? 0);
$btqOrders = (int) ($bk['total_orders'] ?? 0);

$maxMonthWater = 0.0;
foreach ($monthlyWater as $m) {
    $maxMonthWater = max($maxMonthWater, (float) ($m['total_eau'] ?? 0));
}
$maxMonthExpense = 0.0;
foreach ($expensesMonthly as $em) {
    $maxMonthExpense = max($maxMonthExpense, (float) ($em['total'] ?? 0));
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
$totalAttention = $supportUnread + $overduePlans + $equipAlerts + $pendingListings;
?>
<div class="dk-grid">
  <!-- En-tête exécutif du tableau de bord -->
  <section class="dk-hero-bar" aria-label="Synthèse administration">
    <div class="dk-hero-copy">
      <div class="dk-hero-badges">
        <span class="dk-hero-eyebrow">Console Admin</span>
        <span class="dk-status-live"><span class="dk-status-dot" aria-hidden="true"></span><?= $admEn ? 'Platform online · Live MySQL' : 'Plateforme active · MySQL en direct' ?></span>
      </div>
      <h1>Tableau de bord</h1>
      <p>Vue d’ensemble en temps réel des exploitations, modules et indicateurs AgriGreen.</p>
    </div>
    <div class="dk-hero-actions">
      <button type="button" class="outline-btn dk-pdf-btn" data-print-report>
        <span>🖨️ <?= $admEn ? 'Print / PDF' : 'Imprimer / PDF' ?></span>
      </button>
      <a class="ag-btn-excel" href="<?= e(route('admin') . '&export=xlsx') ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13l4 5m0-5-4 5m8-5v5"/></svg>
        <span>Exporter le bilan</span>
      </a>
    </div>
  </section>

  <!-- Centre d'actions & alertes nécessitant attention -->
  <section class="dk-action-strip" aria-label="<?= $admEn ? 'Action center' : 'Centre d’actions' ?>">
    <button type="button" class="dk-alert-chip <?= $supportUnread > 0 ? 'is-urgent' : 'is-ok' ?>" data-open-support>
      <span class="dk-alert-ico" aria-hidden="true">🎧</span>
      <div>
        <strong><?= $supportUnread ?> <?= $admEn ? 'unread support' : 'support non lu(s)' ?></strong>
        <small><?= $admEn ? 'Open corner inbox' : 'Ouvrir la messagerie' ?></small>
      </div>
    </button>

    <a class="dk-alert-chip <?= $overduePlans > 0 ? 'is-warn' : 'is-ok' ?>" href="<?= route('admin-irrigation') ?>">
      <span class="dk-alert-ico" aria-hidden="true">💧</span>
      <div>
        <strong><?= $overduePlans ?> <?= $admEn ? 'overdue irrigation' : 'irrigation(s) en retard' ?></strong>
        <small><?= $admEn ? 'Review schedules' : 'Vérifier les plans' ?></small>
      </div>
    </a>

    <a class="dk-alert-chip <?= $equipAlerts > 0 ? 'is-warn' : 'is-ok' ?>" href="<?= route('admin-equipements') ?>">
      <span class="dk-alert-ico" aria-hidden="true">🚜</span>
      <div>
        <strong><?= $equipAlerts ?> <?= $admEn ? 'equipment alert(s)' : 'alerte(s) matériel' ?></strong>
        <small><?= $admEn ? 'Maintenance / repair' : 'Maintenance / panne' ?></small>
      </div>
    </a>

    <a class="dk-alert-chip <?= $pendingListings > 0 ? 'is-info' : 'is-ok' ?>" href="<?= route('admin-annonces') ?>">
      <span class="dk-alert-ico" aria-hidden="true">♻️</span>
      <div>
        <strong><?= $pendingListings ?> <?= $admEn ? 'residue(s) to review' : 'annonce(s) à modérer' ?></strong>
        <small><?= $totalAttention === 0 ? ($admEn ? 'Everything clear ✓' : 'Tout est à jour ✓') : ($admEn ? 'Moderation queue' : 'File de modération') ?></small>
      </div>
    </a>
  </section>

  <!-- Bandeau KPI exécutif 4 colonnes -->
  <div id="synthese" class="adm-overview">
    <div class="adm-totals">
      <?php foreach ([
        ['admin-utilisateurs', 'Utilisateurs', $usersCount, $admEn ? ($farmersCount . ' farmers') : ($farmersCount . ' agriculteur(s)'), 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75'],
        ['admin-exploitations', 'Parcelles actives', $activeParcels, $admEn ? 'Active farmland' : 'Exploitations suivies', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'],
        ['admin-exploitations', 'Cultures actives', $activeCrops, $admEn ? 'Tracked seasons' : 'Saisons en cours', 'M12 22V10M12 10C12 5.5 8.5 3 4 3c0 4.5 2.5 7 8 7ZM12 13c0-4.5 3.5-7 8-7 0 4.5-2.5 7-8 7Z'],
        ['admin-elevage', 'Cheptel & élevage', $elevageHeads, $admEn ? ($elevageLots . ' lot(s) · ' . round($elevageHealthyRate) . '% healthy') : ($elevageLots . ' lot(s) · ' . round($elevageHealthyRate) . '% sain'), 'M3 4l4 3h10l4-3-1 6-3 1v6l-3 4h-4l-3-4v-6l-3-1ZM10 16h4'],
      ] as [$target, $label, $count, $sub, $iconPath]): ?>
        <a href="<?= route($target) ?>">
          <span class="adm-total-head">
            <span class="adm-total-ico" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="<?= e($iconPath) ?>"/></svg></span>
            <span><?= e($label) ?></span>
          </span>
          <strong><?= $count ?></strong>
          <small class="adm-total-sub"><?= e($sub) ?></small>
        </a>
      <?php endforeach ?>
    </div>

    <!-- Graphiques côte à côte : Irrigation 6 mois | Dépenses 6 mois -->
    <div class="dk-charts-duo">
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

      <section class="dk-card dk-report-card">
        <div>
          <h2 class="dk-card-title"><?= $admEn ? 'Platform expenses (6 months)' : 'Dépenses agricoles (6 mois)' ?></h2>
          <div class="adm-water">
            <strong><?= number_format($expensesTotal, 2, ',', ' ') ?> DT (<?= $expensesCount ?>)</strong>
            <a href="<?= route('admin-budget') ?>"><?= $admEn ? 'Budget analytics' : 'Analyses budget' ?> →</a>
          </div>
        </div>

        <?php if (!$expensesMonthly): ?>
          <p class="dk-card-sub"><?= $admEn ? 'No expenses recorded yet.' : 'Aucune dépense enregistrée sur cette période.' ?></p>
        <?php else: ?>
        <div class="dk-chart-box">
          <div class="dk-bars-chart" style="grid-template-columns:repeat(<?= max(1, count($expensesMonthly)) ?>, minmax(0, 1fr))">
            <?php foreach ($expensesMonthly as $em):
              $tot = (float) ($em['total'] ?? 0);
              $pct = $maxMonthExpense > 0 && $tot > 0 ? max(10, (int) round(($tot / $maxMonthExpense) * 100)) : 6;
            ?>
            <div class="dk-bar-item" title="<?= e((string) $em['ym']) ?> : <?= number_format($tot, 2, ',', ' ') ?> DT (<?= (int) ($em['cnt'] ?? 0) ?>)">
              <span class="dk-bar-val"><?= $tot >= 1000 ? number_format($tot / 1000, 1, ',', ' ') . 'k' : number_format($tot, 0, ',', ' ') ?></span>
              <div class="dk-bar-pill dk-bar-pill--gold <?= $tot <= 0 ? 'dk-bar-pill--empty' : '' ?>" style="height:<?= $pct ?>%"></div>
            </div>
            <?php endforeach; ?>
          </div>
          <div class="dk-bar-labels" style="grid-template-columns:repeat(<?= max(1, count($expensesMonthly)) ?>, minmax(0, 1fr))">
            <?php foreach ($expensesMonthly as $em): ?>
              <span><?= e(substr((string) ($em['ym'] ?? ''), 2)) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endif; ?>
      </section>
    </div>
  </div>

  <!-- Rangée analytique : Donut répartition (gauche) | 4 Cartes d'accent 2x2 (droite) -->
  <div id="activite" class="dk-row-bottom">
    <section class="dk-card">
      <h2 class="dk-card-title">Répartition des activités AgriGreen</h2>
      <p class="dk-card-sub">Distribution en temps réel des données enregistrées dans les modules</p>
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

  <!-- Intelligence communautaire & derniers comptes inscrits -->
  <div class="dk-intel-grid">
    <section class="dk-card">
      <div class="dk-card-head-row">
        <div>
          <h2 class="dk-card-title"><?= $admEn ? 'Recent accounts' : 'Derniers comptes inscrits' ?></h2>
          <p class="dk-card-sub"><?= $admEn ? ($farmersCount . ' farmers · ' . max(0, $usersCount - $farmersCount) . ' admin(s)' . ($bannedUsers > 0 ? ' · ' . $bannedUsers . ' banned' : '')) : ($farmersCount . ' agriculteur(s) · ' . max(0, $usersCount - $farmersCount) . ' admin(s)' . ($bannedUsers > 0 ? ' · ' . $bannedUsers . ' banni(s)' : '')) ?></p>
        </div>
        <a class="dk-mini-link" href="<?= route('admin-utilisateurs') ?>"><?= $admEn ? 'Manage all →' : 'Gérer →' ?></a>
      </div>

      <?php if (empty($recentUsers)): ?>
        <p class="dk-card-sub"><?= $admEn ? 'No accounts yet.' : 'Aucun compte enregistré.' ?></p>
      <?php else: ?>
        <div class="dk-user-list">
          <?php foreach ($recentUsers as $ru):
            $ruName = (string) ($ru['username'] ?? 'User');
            $ruIni = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $ruName) ?: 'AG', 0, 2));
            $ruAdmin = ($ru['role'] ?? '') === 'admin';
            $ruBanned = !empty($ru['is_banned']);
          ?>
            <div class="dk-user-row">
              <span class="dk-user-ini" aria-hidden="true"><?= e($ruIni) ?></span>
              <div class="dk-user-info">
                <strong><?= e($ruName) ?></strong>
                <small><?= e((string) ($ru['email'] ?? '')) ?></small>
              </div>
              <span class="dk-role-pill <?= $ruBanned ? 'is-banned' : ($ruAdmin ? 'is-admin' : 'is-farmer') ?>">
                <?= $ruBanned ? ($admEn ? 'Banned' : 'Banni') : ($ruAdmin ? 'Admin' : ($admEn ? 'Farmer' : 'Agriculteur')) ?>
              </span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <section class="dk-card">
      <div class="dk-card-head-row">
        <div>
          <h2 class="dk-card-title"><?= $admEn ? 'Community & Store Pulse' : 'Activité Communauté & Boutique' ?></h2>
          <p class="dk-card-sub"><?= $admEn ? 'Marketplace, Farmer Forum, Ecological Guides & Livestock' : 'Boutique agricole, Forum d’entraide, Guides écologiques & Élevage' ?></p>
        </div>
      </div>

      <div class="dk-pulse-grid">
        <a class="dk-pulse-tile" href="<?= route('admin-boutique') ?>">
          <span class="dk-pulse-ico" aria-hidden="true">🏪</span>
          <div>
            <strong><?= $btqProducts ?> <?= $admEn ? 'listings' : 'annonces' ?></strong>
            <small><?= $btqOrders ?> <?= $admEn ? 'order(s) · Marketplace' : 'commande(s) · Boutique' ?></small>
          </div>
        </a>

        <a class="dk-pulse-tile" href="<?= route('admin-forum') ?>">
          <span class="dk-pulse-ico" aria-hidden="true">💬</span>
          <div>
            <strong><?= $forumTopics ?> <?= $admEn ? 'topics' : 'sujets' ?></strong>
            <small><?= $forumReplies ?> <?= $admEn ? 'replies · ' . $forumOpen . ' open' : 'réponses · ' . $forumOpen . ' ouvert(s)' ?></small>
          </div>
        </a>

        <a class="dk-pulse-tile" href="<?= route('admin-articles') ?>">
          <span class="dk-pulse-ico" aria-hidden="true">🌿</span>
          <div>
            <strong><?= $publishedArticles ?> / <?= $totalArticles ?></strong>
            <small><?= $admEn ? 'Published eco guides' : 'Guides écologiques publiés' ?></small>
          </div>
        </a>

        <a class="dk-pulse-tile" href="<?= route('admin-elevage') ?>">
          <span class="dk-pulse-ico" aria-hidden="true">🐄</span>
          <div>
            <strong><?= round($elevageHealthyRate) ?>% <?= $admEn ? 'healthy' : 'sain' ?></strong>
            <small><?= $elevageHeads ?> <?= $admEn ? 'heads across ' . $elevageLots . ' lot(s)' : 'têtes sur ' . $elevageLots . ' lot(s)' ?></small>
          </div>
        </a>
      </div>
    </section>
  </div>

  <!-- Accès rapides & Exports Excel harmonisés pour tous les modules -->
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
