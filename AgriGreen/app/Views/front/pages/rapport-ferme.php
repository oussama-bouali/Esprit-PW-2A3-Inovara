<?php
$repEn = function_exists('currentLang') && currentLang() === 'en';
$account = currentAccount();
$farmerName = (string) ($account['name'] ?? 'Agriculteur');
$parcelles = $data['parcelles'] ?? [];
$cultures = $data['cultures'] ?? [];
$plans = $data['plans'] ?? [];
$depenses = $data['depenses'] ?? [];
$equipements = $data['equipements'] ?? [];
$elevageKpis = $data['elevage_kpis'] ?? [];
$elevageAnimals = $data['elevage_animals'] ?? [];
$ik = $data['irrigation_kpis'] ?? [];

$totalSurface = array_sum(array_map(static fn(array $p): float => (float) ($p['superficie'] ?? 0), $parcelles));
$totalDepenses = array_sum(array_map(static fn(array $d): float => (float) ($d['montant'] ?? 0), $depenses));
$totalWater = (float) ($ik['total_water'] ?? 0);
$totalHeads = (int) ($elevageKpis['total_heads'] ?? 0);
?>
<div class="ag-report-shell">
  <div class="ag-report-toolbar">
    <a class="outline-btn" href="<?= e(route('agriculteur') . '&mode=2d') ?>">← <?= $repEn ? 'Back to dashboard' : 'Retour au tableau de bord' ?></a>
    <button type="button" class="primary-btn" data-print-report>🖨️ <?= $repEn ? 'Print / Save as PDF' : 'Imprimer / Enregistrer en PDF' ?></button>
  </div>

  <article class="sheet ag-report-paper">
    <header class="ag-report-header">
      <div>
        <span class="eyebrow">AgriGreen Tunisie · INOVARA</span>
        <h1><?= $repEn ? 'Executive Farm Report' : 'Rapport exécutif de l’exploitation' ?></h1>
        <p style="margin:0;color:var(--muted)"><?= $repEn ? 'Comprehensive snapshot of plots, crops, livestock, irrigation, equipment, and expenses.' : 'Synthèse complète des parcelles, cultures, élevage, irrigation, équipements et dépenses.' ?></p>
      </div>
      <div class="ag-report-meta">
        <div><strong><?= e($farmerName) ?></strong></div>
        <div><?= e((string) ($account['email'] ?? '')) ?></div>
        <div><?= date('d/m/Y · H:i') ?></div>
      </div>
    </header>

    <section class="ag-report-kpis">
      <div class="ag-report-kpi">
        <span><?= $repEn ? 'Active plots / Area' : 'Parcelles actives / Surface' ?></span>
        <strong><?= count($parcelles) ?> · <?= number_format($totalSurface, 2, ',', ' ') ?> ha</strong>
      </div>
      <div class="ag-report-kpi">
        <span><?= $repEn ? 'Tracked crops' : 'Cultures suivies' ?></span>
        <strong><?= count($cultures) ?></strong>
      </div>
      <div class="ag-report-kpi">
        <span><?= $repEn ? 'Livestock heads' : 'Têtes d’élevage' ?></span>
        <strong><?= $totalHeads ?></strong>
      </div>
      <div class="ag-report-kpi">
        <span><?= $repEn ? 'Irrigation plans / Water' : 'Plans irrigation / Eau' ?></span>
        <strong><?= count($plans) ?> · <?= number_format($totalWater, 1, ',', ' ') ?> m³</strong>
      </div>
      <div class="ag-report-kpi">
        <span><?= $repEn ? 'Agricultural equipment' : 'Équipements agricoles' ?></span>
        <strong><?= count($equipements) ?></strong>
      </div>
      <div class="ag-report-kpi">
        <span><?= $repEn ? 'Total recorded expenses' : 'Dépenses cumulées' ?></span>
        <strong><?= number_format($totalDepenses, 2, ',', ' ') ?> DT</strong>
      </div>
    </section>

    <section class="ag-report-section">
      <h2><?= $repEn ? 'Plots & Crops' : 'Parcelles & Cultures' ?></h2>
      <?php if (empty($parcelles)): ?>
        <p><?= $repEn ? 'No plots recorded yet.' : 'Aucune parcelle enregistrée.' ?></p>
      <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th><?= $repEn ? 'Plot' : 'Parcelle' ?></th>
              <th><?= $repEn ? 'Area (ha)' : 'Superficie (ha)' ?></th>
              <th><?= $repEn ? 'Location' : 'Localisation' ?></th>
              <th><?= $repEn ? 'Status' : 'Statut' ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($parcelles as $p): ?>
              <tr>
                <td><strong><?= e((string) ($p['nom'] ?? '')) ?></strong></td>
                <td><?= number_format((float) ($p['superficie'] ?? 0), 2, ',', ' ') ?></td>
                <td><?= e((string) ($p['localisation'] ?? '—')) ?></td>
                <td><?= e((string) ($p['statut'] ?? 'Active')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

    <section class="ag-report-section">
      <h2><?= $repEn ? 'Livestock Summary' : 'Synthèse Élevage' ?></h2>
      <?php if (empty($elevageAnimals)): ?>
        <p><?= $repEn ? 'No livestock lots recorded yet.' : 'Aucun lot d’élevage enregistré.' ?></p>
      <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th><?= $repEn ? 'Lot / Name' : 'Lot / Nom' ?></th>
              <th><?= $repEn ? 'Species' : 'Espèce' ?></th>
              <th><?= $repEn ? 'Headcount' : 'Effectif' ?></th>
              <th><?= $repEn ? 'Health status' : 'État sanitaire' ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($elevageAnimals as $a): ?>
              <tr>
                <td><strong><?= e((string) ($a['nom'] ?? '')) ?></strong></td>
                <td><?= e((string) ($a['espece'] ?? '')) ?></td>
                <td><?= (int) ($a['effectif'] ?? 0) ?></td>
                <td><?= e((string) ($a['etat_sante'] ?? 'Sain')) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>

    <section class="ag-report-section">
      <h2><?= $repEn ? 'Recent Expenses' : 'Dépenses récentes' ?></h2>
      <?php if (empty($depenses)): ?>
        <p><?= $repEn ? 'No expenses recorded yet.' : 'Aucune dépense enregistrée.' ?></p>
      <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th><?= $repEn ? 'Category' : 'Catégorie' ?></th>
              <th><?= $repEn ? 'Description' : 'Libellé' ?></th>
              <th><?= $repEn ? 'Amount (DT)' : 'Montant (DT)' ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_slice($depenses, 0, 12) as $d): ?>
              <tr>
                <td><?= e((string) ($d['categorie'] ?? '—')) ?></td>
                <td><?= e((string) ($d['description'] ?? $d['titre'] ?? '—')) ?></td>
                <td><strong><?= number_format((float) ($d['montant'] ?? 0), 2, ',', ' ') ?> DT</strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </article>
</div>
