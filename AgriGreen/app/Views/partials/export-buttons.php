<?php
/**
 * Menu d'export unifié AgriGreen : Excel (.xlsx), PDF (.pdf) et Word (.doc)
 * avec info-bulle au survol détaillant le contenu exact de chaque export.
 */
$expEn = function_exists('currentLang') && currentLang() === 'en';
$xlsxUrl = (string) ($exportXlsxUrl ?? '#');
$pdfUrl  = preg_replace('/(export=[a-z-]*?)xlsx\b/i', '$1pdf', $xlsxUrl) ?: $xlsxUrl;
$wordUrl = preg_replace('/(export=[a-z-]*?)xlsx\b/i', '$1word', $xlsxUrl) ?: $xlsxUrl;
$btnLabel = isset($exportLabel) && is_string($exportLabel) && $exportLabel !== ''
    ? $exportLabel
    : ($expEn ? 'Export' : 'Exporter');
$isCompact = !empty($exportCompact);

// Determine exact module content description from the export URL
$expPage = '';
if (preg_match('/[?&]page=([^&]+)/', $xlsxUrl, $m)) {
    $expPage = strtolower(urldecode($m[1]));
}
$contentDescMap = [
    'parcelles' => $expEn ? 'Contains: active & archived plots, surface areas (ha), occupancy rate, and active crops.' : 'Contient : parcelles actives/archivées, surfaces (ha), taux d’occupation et cultures.',
    'cultures' => $expEn ? 'Contains: plots, crop varieties, planted areas (ha), planting dates, and statuses.' : 'Contient : parcelles, cultures actives, surfaces plantées (ha), dates et statuts.',
    'statistiques' => $expEn ? 'Contains: plots & crops summary, total area, occupancy rate, and active records.' : 'Contient : synthèse parcelles & cultures, surface totale, occupation et archives.',
    'admin-exploitations' => $expEn ? 'Contains: all farmers’ plots, crops, areas (ha), occupancy rates, and platform totals.' : 'Contient : toutes les parcelles et cultures de la plateforme avec surfaces et totaux.',
    'irrigation' => $expEn ? 'Contains: watering history, water volumes (m³), durations, active plans & KPIs.' : 'Contient : historique des arrosages, volumes d’eau (m³), durées, plans et KPI.',
    'admin-irrigation' => $expEn ? 'Contains: global watering logs across all farms, water totals (m³), and overdue plans.' : 'Contient : tous les arrosages globaux, volumes d’eau (m³) et plans en retard.',
    'admin-suivi-modules' => $expEn ? 'Contains: global irrigation tracking, watering sessions, volumes (m³), and statistics.' : 'Contient : suivi global irrigation, arrosages, volumes d’eau (m³) et statistiques.',
    'elevage' => $expEn ? 'Contains: livestock lots, species, headcount, health status, vet logs & production.' : 'Contient : lots d’élevage, espèces, effectifs, état sanitaire, soins véto et productions.',
    'admin-elevage' => $expEn ? 'Contains: all farms’ livestock herds, health rates, veterinary care & production totals.' : 'Contient : tout le cheptel de la plateforme, taux de santé, soins et productions.',
    'equipements' => $expEn ? 'Contains: machinery inventory, operational status, health score & maintenance history.' : 'Contient : parc matériel, états opérationnels, score santé et maintenances.',
    'admin-equipements' => $expEn ? 'Contains: all registered farm equipment, operational status & maintenance logs.' : 'Contient : tous les équipements agricoles enregistrés, états et maintenances.',
    'admin-maintenance' => $expEn ? 'Contains: complete machinery maintenance schedule, costs, and repair history.' : 'Contient : calendrier global des maintenances, coûts et historique des réparations.',
    'depenses' => $expEn ? 'Contains: itemized expenses (DT), categories, dates, monthly totals & budget status.' : 'Contient : dépenses détaillées (DT), catégories, dates, totaux mensuels et budget.',
    'budget-depenses' => $expEn ? 'Contains: monthly budget ceiling, expenses by category (DT), alerts & totals.' : 'Contient : plafond budgétaire mensuel, dépenses par catégorie (DT), alertes et totaux.',
    'admin-budget' => $expEn ? 'Contains: platform-wide farm expenses (DT), category breakdowns & monthly trends.' : 'Contient : dépenses globales (DT), répartition par catégorie et évolution mensuelle.',
    'admin-categories' => $expEn ? 'Contains: expense categories, usage counts, total amounts (DT) & analytics.' : 'Contient : catégories de dépenses, volumes d’utilisation et montants cumulés (DT).',
    'residus' => $expEn ? 'Contains: residue listings, stock quantities (kg), locations & exchange requests.' : 'Contient : annonces de résidus, quantités en stock (kg), lieux et demandes d’échange.',
    'admin-annonces' => $expEn ? 'Contains: all residue listings, moderation statuses, stock (kg) & farmer exchanges.' : 'Contient : toutes les annonces résidus, statuts de modération, stocks et échanges.',
    'admin-residus-statistiques' => $expEn ? 'Contains: residue valorization stats, published listings, stock & accepted volumes.' : 'Contient : statistiques de valorisation, annonces publiées et volumes attribués.',
    'conseils' => $expEn ? 'Contains: published agroecological guides, categories, authors & readership stats.' : 'Contient : guides agroécologiques publiés, catégories, auteurs et lectures.',
    'admin-articles' => $expEn ? 'Contains: all ecological articles (published & drafts), categories & view counts.' : 'Contient : tous les articles écologiques (publiés et brouillons), catégories et vues.',
    'boutique' => $expEn ? 'Contains: marketplace listings, prices (DT), stock, and your buy/sell orders.' : 'Contient : annonces de la boutique, prix (DT), stocks et vos commandes.',
    'admin-boutique' => $expEn ? 'Contains: all marketplace listings, seller info, prices (DT) & platform orders.' : 'Contient : toutes les annonces Boutique, vendeurs, prix (DT) et commandes.',
    'forum' => $expEn ? 'Contains: forum topics, categories, open/resolved status & community reply counts.' : 'Contient : sujets du forum, catégories, statuts (ouvert/résolu) et réponses.',
    'admin-forum' => $expEn ? 'Contains: all forum discussions, authors, moderation status & reply statistics.' : 'Contient : toutes les discussions du forum, auteurs, modération et réponses.',
    'agriculteur' => $expEn ? 'Contains: full farm executive summary — plots, crops, livestock, irrigation, equipment & expenses.' : 'Contient : bilan complet de votre ferme — parcelles, élevage, irrigation, matériel et dépenses.',
    'admin' => $expEn ? 'Contains: global platform report across all 9 modules, users, irrigation & finances.' : 'Contient : rapport global de toute la plateforme (9 modules, utilisateurs, eau et finances).',
    'admin-audit' => $expEn ? 'Contains: security audit log events, actor roles, IPs, severity levels & SHA-256 certified reports registry.' : 'Contient : journal d’audit sécurité, acteurs, adresses IP, niveaux de criticité et registre des certificats SHA-256.',
];
$exportContents = $contentDescMap[$expPage] ?? ($expEn ? 'Contains: structured AgriGreen module tables, KPIs, and summary totals.' : 'Contient : tableaux structurés du module AgriGreen, indicateurs KPI et totaux.');
$xlsHover = ($expEn ? 'Excel (.xlsx) — Multi-sheet workbook with formulas. ' : 'Excel (.xlsx) — Classeur multi-onglets avec formules. ') . $exportContents;
$pdfHover = ($expEn ? 'PDF (.pdf) — A4 executive report ready to save/print. ' : 'PDF (.pdf) — Rapport A4 prêt à enregistrer/imprimer. ') . $exportContents;
$docHover = ($expEn ? 'Word (.doc) — Styled editable document with tables. ' : 'Word (.doc) — Document Word éditable mis en page. ') . $exportContents;
?>
<div class="ag-export-actions ag-export-menu<?= $isCompact ? ' ag-export-menu--compact' : '' ?>" data-export-menu>
  <button type="button" class="<?= $isCompact ? 'dk-export-chip ag-export-trigger' : 'ag-btn-excel ag-export-trigger' ?>"
    data-export-trigger data-export-tip="<?= e($exportContents) ?>" aria-expanded="false" aria-haspopup="menu">
    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
      <polyline points="7 10 12 15 17 10"/>
      <line x1="12" y1="15" x2="12" y2="3"/>
    </svg>
    <span><?= e($btnLabel) ?></span>
    <svg class="ag-export-chev" viewBox="0 0 20 20" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M5.5 7.5 10 12l4.5-4.5"/>
    </svg>
  </button>

  <div class="ag-export-dropdown" data-export-dropdown role="menu" hidden>
    <a class="ag-export-opt" role="menuitem" href="<?= e($xlsxUrl) ?>" data-export-desc="<?= e($xlsHover) ?>">
      <span class="ag-export-ico ag-export-ico--xls" aria-hidden="true">XLS</span>
      <span>
        <strong>Excel (.xlsx)</strong>
        <small><?= $expEn ? 'Styled multi-sheet workbook' : 'Classeur stylisé multi-onglets' ?></small>
      </span>
    </a>
    <a class="ag-export-opt" role="menuitem" href="<?= e($pdfUrl) ?>" target="_blank" rel="noopener" data-export-desc="<?= e($pdfHover) ?>">
      <span class="ag-export-ico ag-export-ico--pdf" aria-hidden="true">PDF</span>
      <span>
        <strong>PDF (.pdf)</strong>
        <small><?= $expEn ? 'A4 executive print report' : 'Rapport A4 mis en page' ?></small>
      </span>
    </a>
    <a class="ag-export-opt" role="menuitem" href="<?= e($wordUrl) ?>" data-export-desc="<?= e($docHover) ?>">
      <span class="ag-export-ico ag-export-ico--doc" aria-hidden="true">DOC</span>
      <span>
        <strong>Word (.doc)</strong>
        <small><?= $expEn ? 'Editable designed document' : 'Document Word éditable' ?></small>
      </span>
    </a>
    <div class="ag-export-preview" data-export-preview data-default-desc="<?= e($exportContents) ?>"><?= e($exportContents) ?></div>
  </div>
</div>
<?php unset($exportLabel, $exportCompact); ?>
