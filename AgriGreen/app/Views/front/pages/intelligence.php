<?php
/** Centre d'Intelligence Agronomique (FAO-56, Régression OLS, Z-Score, Radar 5 Axes) & Labo Vision par Ordinateur. */
$d = $context['data'] ?? [];
$intel = $d['intel'] ?? [];
$diseaseGuides = $d['disease_guides'] ?? [];
$isAdmin = !empty($d['is_admin']);
$en = function_exists('currentLang') && currentLang() === 'en';

$radar = $intel['radar'] ?? ['global_score' => 0, 'grade' => 'B', 'axes' => []];
$irr = $intel['irrigation'] ?? ['plots' => [], 'total_need_7d_m3' => 0, 'total_actual_7d_m3' => 0, 'stressed_count' => 0, 'overall_coverage_pct' => 100];
$fin = $intel['finance'] ?? ['series' => [], 'fitted' => [], 'slope' => 0, 'r2' => 0, 'next_month_label' => '', 'next_month_forecast' => 0, 'monthly_budget' => 0, 'budget_ratio_pct' => 0, 'projected_eom_spend' => 0, 'projected_budget_pct' => 0];
$anoms = $intel['anomalies'] ?? [];
$carb = $intel['carbon'] ?? ['total_kg' => 0, 'co2_saved_kg' => 0, 'trees_equivalent' => 0, 'compost_tons' => 0];
$recs = $intel['recommendations'] ?? [];
$baseEt0 = (float) ($intel['base_et0'] ?? 3.4);
$money = static fn(float $v): string => number_format($v, 0, ',', ' ') . ' DT';
$defaultGuideUrl = $diseaseGuides['olive_peacock']['url'] ?? route($isAdmin ? 'admin-articles' : 'conseils');
?>
<div class="intel-page" id="ag-intel-app" data-intel-payload="<?= e(json_encode([
    'baseEt0' => $baseEt0,
    'radar' => $radar,
    'plots' => $irr['plots'],
    'finance' => $fin,
    'carteUrl' => route($isAdmin ? 'admin-carte' : 'carte'),
    'guidesFallbackUrl' => route($isAdmin ? 'admin-articles' : 'conseils'),
    'diseaseGuides' => $diseaseGuides,
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP)) ?>">

  <!-- Executive Hero -->
  <section class="hero ag-mod-hero intel-hero" data-hero="intelligence">
    <div class="eyebrow"><?= $isAdmin ? ($en ? 'Administration › Predictive Agronomic Intelligence' : 'Administration › Intelligence Agronomique & IA') : ($en ? 'AgriGreen Lab › Predictive Intelligence & Computer Vision' : 'AgriGreen Lab › Intelligence Prédictive & Vision IA') ?></div>
    <h1><?= $en ? 'Agronomic Intelligence & Disease Vision Lab' : 'Centre d’Intelligence Agronomique & Labo Vision IA' ?></h1>
    <p><?= $en
      ? 'Real-time FAO-56 evapotranspiration modeling, OLS linear expense forecasting, Z-score anomaly detection, 5-axis sustainability radar, and pixel-level leaf disease computer vision segmentation.'
      : 'Modélisation FAO-56 d’évapotranspiration, prévision financière par régression linéaire (OLS), détection d’anomalies Z-score, radar de durabilité 5 axes et diagnostic visuel des maladies foliaires par analyse d’image.' ?></p>
    <div class="intel-hero-actions">
      <a class="primary-btn" href="#cv-disease-lab">📸 <?= $en ? 'Open Leaf Vision Lab' : 'Ouvrir le Labo Vision Foliaire' ?></a>
      <a class="outline-btn" href="#fao56-simulator">💧 <?= $en ? 'FAO-56 Water Simulator' : 'Simulateur Hydrique FAO-56' ?></a>
      <a class="outline-btn" href="<?= e(route($isAdmin ? 'admin-carte' : 'carte')) ?>">🗺️ <?= $en ? 'AgriMap GPS' : 'Carte GPS AgriMap' ?></a>
    </div>
  </section>

  <!-- 4 Scientific KPI Cards -->
  <section class="ag-kpi-strip" aria-label="<?= $en ? 'Predictive Intelligence KPIs' : 'Indicateurs prédictifs' ?>">
    <article class="ag-kpi-card">
      <span class="ag-kpi-label"><?= $en ? 'Farm Health Index' : 'Indice Santé Globale' ?></span>
      <strong class="ag-kpi-val"><?= (int) $radar['global_score'] ?>/100 <span class="intel-grade"><?= e($radar['grade']) ?></span></strong>
      <span class="ag-kpi-sub"><?= $en ? 'Composite 5-axis live score' : 'Score composite 5 axes en direct' ?></span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--teal">
      <span class="ag-kpi-label"><?= $en ? 'FAO-56 7-Day Water Need' : 'Besoin Hydrique 7j (FAO-56)' ?></span>
      <strong class="ag-kpi-val" data-kpi-need><?= number_format((float) $irr['total_need_7d_m3'], 1, ',', ' ') ?> m³</strong>
      <span class="ag-kpi-sub"><?= $en ? 'Baseline ET₀' : 'ET₀ de référence' ?> : <?= number_format($baseEt0, 1, ',', ' ') ?> mm/j · <?= (int) $irr['stressed_count'] ?> <?= $en ? 'plot(s) at risk' : 'parcelle(s) en alerte' ?></span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--gold">
      <span class="ag-kpi-label"><?= $en ? 'OLS Forecast' : 'Prévision OLS' ?> (<?= e($fin['next_month_label']) ?>)</span>
      <strong class="ag-kpi-val"><?= e($money((float) $fin['next_month_forecast'])) ?></strong>
      <span class="ag-kpi-sub"><?= $en ? 'Slope' : 'Tendance' ?> : <?= $fin['slope'] >= 0 ? '+' : '' ?><?= number_format((float) $fin['slope'], 0, ',', ' ') ?> DT/<?= $en ? 'mo' : 'mois' ?> · R² = <?= number_format((float) $fin['r2'], 2, ',', ' ') ?></span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--forest">
      <span class="ag-kpi-label"><?= $en ? 'Carbon Footprint Saved' : 'Carbone Évité (CO₂e)' ?></span>
      <strong class="ag-kpi-val"><?= number_format((float) $carb['co2_saved_kg'], 0, ',', ' ') ?> kg</strong>
      <span class="ag-kpi-sub">≈ <?= (int) $carb['trees_equivalent'] ?> <?= $en ? 'mature olive trees / yr' : 'oliviers matures / an' ?> · <?= number_format((float) $carb['compost_tons'], 2, ',', ' ') ?> t compost</span>
    </article>
  </section>

  <!-- Row 1: 5-Axis Radar Chart + Prioritized Smart Recommendations -->
  <div class="intel-two-col">
    <section class="sheet intel-card">
      <div class="intel-card-head">
        <div>
          <h2>🎯 <?= $en ? '5-Axis Sustainability & Performance Radar' : 'Radar de Durabilité & Performance (5 Axes)' ?></h2>
          <p><?= $en ? 'Computed dynamically from live MySQL records across plots, irrigation, livestock, machinery & residues.' : 'Calculé en temps réel depuis vos données MySQL (parcelles, eau, cheptel, matériel et résidus).' ?></p>
        </div>
        <span class="intel-pill-badge"><?= (int) $radar['global_score'] ?>/100 · <?= e($radar['grade']) ?></span>
      </div>
      <div class="intel-radar-wrap">
        <div class="intel-radar-svg" data-intel-radar></div>
        <ul class="intel-radar-legend">
          <?php foreach ($radar['axes'] as $ax): ?>
            <li>
              <span><?= e($en ? $ax['label_en'] : $ax['label_fr']) ?></span>
              <div class="intel-axis-bar"><i style="width:<?= (int) $ax['score'] ?>%"></i></div>
              <strong><?= (int) $ax['score'] ?>%</strong>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section class="sheet intel-card">
      <div class="intel-card-head">
        <div>
          <h2>⚡ <?= $en ? 'Prioritized Decision Engine' : 'Recommandations Agronomiques Prioritaires' ?></h2>
          <p><?= $en ? 'Automated cross-module insights ranked by agronomic and financial urgency.' : 'Décisions croisées générées automatiquement par ordre de priorité.' ?></p>
        </div>
      </div>
      <div class="intel-rec-list">
        <?php foreach ($recs as $rc): ?>
          <a class="intel-rec intel-rec--<?= e($rc['priority']) ?>" href="<?= e(route($rc['route'])) ?>">
            <span class="intel-rec-ico" aria-hidden="true"><?= e($rc['icon']) ?></span>
            <div>
              <strong><?= e($en ? $rc['title_en'] : $rc['title_fr']) ?></strong>
              <p><?= e($en ? $rc['body_en'] : $rc['body_fr']) ?></p>
            </div>
            <span class="intel-rec-arrow" aria-hidden="true">→</span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  </div>

  <!-- Row 2: OLS Linear Regression Expense Forecast + Z-Score Statistical Anomalies -->
  <div class="intel-two-col">
    <section class="sheet intel-card">
      <div class="intel-card-head">
        <div>
          <h2>📈 <?= $en ? 'Financial Forecasting (OLS Linear Regression)' : 'Prévision Financière (Régression Linéaire OLS)' ?></h2>
          <p><?= $en ? '6-month expense trend y = α + βx with projected next-month spend and budget ceiling.' : 'Tendance sur 6 mois y = α + βx avec projection du mois suivant et plafond budgétaire.' ?></p>
        </div>
        <span class="intel-pill-badge">R² = <?= number_format((float) $fin['r2'], 2, ',', ' ') ?></span>
      </div>
      <div class="intel-ols-chart" data-intel-ols></div>
      <div class="intel-ols-foot">
        <span><?= $en ? 'Current month' : 'Mois en cours' ?> : <strong><?= e($money((float) $fin['current_month_spend'])) ?></strong> / <?= e($money((float) $fin['monthly_budget'])) ?></span>
        <span><?= $en ? 'End-of-month projection' : 'Projection fin de mois' ?> : <strong><?= e($money((float) $fin['projected_eom_spend'])) ?> (<?= number_format((float) $fin['projected_budget_pct'], 0) ?>%)</strong></span>
      </div>
    </section>

    <section class="sheet intel-card">
      <div class="intel-card-head">
        <div>
          <h2>🔍 <?= $en ? 'Statistical Anomaly Detection (Z-Score)' : 'Détection d’Anomalies Financières (Z-Score)' ?></h2>
          <p><?= $en ? 'Automatically flags transactions exceeding +1.35σ above your historical mean.' : 'Signale automatiquement toute dépense dépassant +1,35σ au-dessus de votre moyenne.' ?></p>
        </div>
        <span class="intel-pill-badge"><?= count($anoms) ?> <?= $en ? 'flagged' : 'signalée(s)' ?></span>
      </div>
      <?php if (!$anoms): ?>
        <p class="intel-clean-msg">✓ <?= $en ? 'All recent farm expenses fall within normal statistical bounds.' : 'Toutes vos dépenses récentes restent dans les écarts statistiques normaux.' ?></p>
      <?php else: ?>
        <div class="intel-anom-list">
          <?php foreach ($anoms as $an): ?>
            <div class="intel-anom-row">
              <div class="intel-anom-main">
                <div class="intel-anom-top">
                  <span class="tag"><?= e($an['categorie']) ?></span>
                  <span class="intel-z-badge">Z = +<?= number_format((float) $an['z_score'], 2) ?>σ (<?= e((string) $an['ratio']) ?>×)</span>
                </div>
                <strong><?= e($an['description']) ?></strong>
                <small><?= e($an['date_depense']) ?> · <?= $en ? 'Mean' : 'Moyenne' ?> : <?= number_format((float) $an['mean'], 0, ',', ' ') ?> DT</small>
              </div>
              <strong class="intel-anom-amt"><?= number_format((float) $an['montant'], 2, ',', ' ') ?> DT</strong>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- Row 3: Interactive FAO-56 Irrigation Simulator -->
  <section class="sheet intel-card" id="fao56-simulator">
    <div class="intel-card-head">
      <div>
        <h2>💧 <?= $en ? 'Interactive FAO-56 Irrigation & Climate Simulator' : 'Simulateur Hydrique FAO-56 (Climat & Stress Hydrique)' ?></h2>
        <p><?= $en ? 'Adjust temperature anomaly (heatwave / Chergui) and expected rainfall to recalculate crop evapotranspiration (ETc = ET₀ × Kc) per plot in real time.' : 'Simulez une vague de chaleur (Chergui) ou des précipitations pour recalculer en temps réel l’évapotranspiration (ETc = ET₀ × Kc) par parcelle.' ?></p>
      </div>
      <div class="intel-sim-controls">
        <label class="intel-slider-box">
          <span>🌡️ <?= $en ? 'Temp. shift' : 'Écart temp.' ?>: <strong data-sim-temp-val>+0 °C</strong></span>
          <input type="range" min="-4" max="12" step="1" value="0" data-sim-temp>
        </label>
        <label class="intel-slider-box">
          <span>🌧️ <?= $en ? '7-day rain' : 'Pluie 7j' ?>: <strong data-sim-rain-val>0 mm</strong></span>
          <input type="range" min="0" max="40" step="2" value="0" data-sim-rain>
        </label>
        <button type="button" class="outline-btn" data-sim-reset><?= $en ? 'Reset' : 'Réinitialiser' ?></button>
      </div>
    </div>

    <div class="table-wrap">
      <table class="intel-fao-table">
        <thead>
          <tr>
            <th><?= $en ? 'Plot' : 'Parcelle' ?></th>
            <th><?= $en ? 'Crops (Kc)' : 'Cultures (Kc)' ?></th>
            <th><?= $en ? 'Area' : 'Surface' ?></th>
            <th>ETc (mm/j)</th>
            <th><?= $en ? '7-Day Need' : 'Besoin 7j' ?></th>
            <th><?= $en ? 'Recent 7j Supply' : 'Apport 7j récent' ?></th>
            <th><?= $en ? 'Recommended Action' : 'Recommandation' ?></th>
          </tr>
        </thead>
        <tbody data-fao-tbody></tbody>
      </table>
    </div>
  </section>

  <!-- Row 4: 📸 Computer Vision Leaf Disease Diagnostic Lab -->
  <section class="sheet intel-card intel-cv-section" id="cv-disease-lab">
    <div class="intel-card-head">
      <div>
        <h2>📸 <?= $en ? 'Computer Vision Leaf & Crop Disease Lab (RGB/HSV Segmentation)' : 'Laboratoire de Diagnostic Visuel Foliaire (Vision IA RGB/HSV)' ?></h2>
        <p><?= $en ? 'Upload any leaf photo or launch a built-in Tunisian field sample to run real pixel-level chlorophyll, chlorosis, fungal necrosis & mildew segmentation with a live disease heatmap.' : 'Importez une photo de feuille/culture ou testez un échantillon tunisien intégré pour lancer une segmentation pixel par pixel (chlorophylle, chlorose, nécroses fongiques, oïdium) avec carte thermique.' ?></p>
      </div>
      <div class="intel-cv-demos">
        <button type="button" class="outline-btn" data-cv-demo="olive_peacock">🫒 <?= $en ? 'Sample: Olive Peacock Spot' : 'Test : Œil de paon (Olivier)' ?></button>
        <button type="button" class="outline-btn" data-cv-demo="tomato_blight">🍅 <?= $en ? 'Sample: Tomato Blight' : 'Test : Mildiou (Tomate)' ?></button>
        <button type="button" class="outline-btn" data-cv-demo="citrus_chlorosis">🍊 <?= $en ? 'Sample: Citrus Chlorosis' : 'Test : Chlorose (Agrumes)' ?></button>
      </div>
    </div>

    <div class="intel-cv-grid">
      <!-- Upload + Dual Canvas Visualizer -->
      <div class="intel-cv-left">
        <label class="intel-cv-dropzone">
          <input type="file" accept="image/jpeg,image/png,image/webp" data-cv-file>
          <span>📷 <?= $en ? 'Drop or click to upload a leaf / plant photo (JPG, PNG, WEBP)' : 'Déposez ou cliquez pour importer une photo de feuille / plante (JPG, PNG, WEBP)' ?></span>
        </label>

        <div class="intel-cv-canvases">
          <div class="intel-cv-frame">
            <span class="intel-cv-tag"><?= $en ? 'Original Capture' : 'Image Originale' ?></span>
            <canvas width="360" height="270" data-cv-src></canvas>
          </div>
          <div class="intel-cv-frame">
            <span class="intel-cv-tag"><?= $en ? 'CV Segmentation Heatmap' : 'Carte Thermique Vision IA' ?></span>
            <canvas width="360" height="270" data-cv-heat></canvas>
          </div>
        </div>

        <div class="intel-cv-heatbar">
          <label>
            <span><?= $en ? 'Heatmap overlay opacity' : 'Opacité de la carte thermique' ?>: <strong data-cv-opacity-val>72%</strong></span>
            <input type="range" min="0" max="100" value="72" data-cv-opacity>
          </label>
          <div class="intel-cv-legend">
            <span><i style="background:#10b981"></i> <?= $en ? 'Healthy' : 'Sain' ?></span>
            <span><i style="background:#f59e0b"></i> <?= $en ? 'Chlorosis' : 'Chlorose' ?></span>
            <span><i style="background:#ef4444"></i> <?= $en ? 'Fungal/Necrosis' : 'Nécrose/Fongique' ?></span>
            <span><i style="background:#38bdf8"></i> <?= $en ? 'Mildew' : 'Oïdium' ?></span>
          </div>
        </div>
      </div>

      <!-- Real-Time Spectral Metrics & Diagnosis Report -->
      <div class="intel-cv-right" data-cv-report>
        <div class="intel-cv-diag-head">
          <span class="intel-cv-sev" data-cv-sev-badge>—</span>
          <h3 data-cv-diag-title><?= $en ? 'Select a sample or upload a leaf photo to start analysis' : 'Choisissez un échantillon ou importez une photo pour lancer l’analyse' ?></h3>
          <p data-cv-diag-sub><?= $en ? 'Real-time pixel classification executes locally in your browser via HTML5 Canvas HSV spectral analysis.' : 'La classification spectrale HSV s’exécute instantanément dans votre navigateur sur chaque pixel de la feuille.' ?></p>
        </div>

        <div class="intel-cv-metrics">
          <div class="intel-cv-metric">
            <small><?= $en ? 'Healthy Chlorophyll' : 'Chlorophylle Saine' ?></small>
            <strong data-cv-m-green>—</strong>
          </div>
          <div class="intel-cv-metric">
            <small><?= $en ? 'Yellowing / Chlorosis' : 'Jaunissement / Chlorose' ?></small>
            <strong data-cv-m-yellow>—</strong>
          </div>
          <div class="intel-cv-metric">
            <small><?= $en ? 'Fungal / Necrotic Spots' : 'Taches Fongiques / Nécroses' ?></small>
            <strong data-cv-m-brown>—</strong>
          </div>
          <div class="intel-cv-metric">
            <small><?= $en ? 'ExG Vegetation Index' : 'Indice Végétal ExG' ?></small>
            <strong data-cv-m-exg>—</strong>
          </div>
        </div>

        <div class="intel-cv-protocol">
          <h4>🌿 <?= $en ? 'Recommended Organic Protocol (Tunisia)' : 'Protocole Agroécologique Recommandé (Tunisie)' ?></h4>
          <p data-cv-protocol><?= $en ? 'Upload a leaf image or click one of the 3 built-in samples above to inspect full diagnostic steps.' : 'Importez une photo de feuille ou cliquez sur l’un des 3 échantillons ci-dessus pour afficher le protocole complet.' ?></p>
        </div>

        <div class="intel-cv-actions">
          <a class="primary-btn" href="<?= e($defaultGuideUrl) ?>" data-cv-guide-link>📖 <?= $en ? 'Open Matching Ecological Guide' : 'Ouvrir le Guide Écologique Associé' ?></a>
          <button type="button" class="outline-btn intel-cv-pdf-btn" data-cv-export-pdf>📄 <?= $en ? 'Export Lab Report (PDF + SHA-256)' : 'Exporter Rapport Labo (PDF + SHA-256)' ?></button>
          <a class="outline-btn" href="<?= e(route($isAdmin ? 'admin-carte' : 'carte')) ?>">🗺️ <?= $en ? 'Find Nearest Phyto Shop (GPS)' : 'Pharmacie / Intrants la plus proche (GPS)' ?></a>
        </div>

        <form method="post" action="<?= e(route($isAdmin ? 'admin-intelligence' : 'intelligence')) ?>" target="_blank" hidden data-cv-pdf-form>
          <input type="hidden" name="csrf" value="<?= e((string) ($_SESSION['csrf'] ?? '')) ?>">
          <input type="hidden" name="action" value="export_leaf_pdf">
          <input type="hidden" name="src_img" value="">
          <input type="hidden" name="heat_img" value="">
          <input type="hidden" name="diag_title" value="">
          <input type="hidden" name="diag_sub" value="">
          <input type="hidden" name="protocol" value="">
          <input type="hidden" name="pathogen" value="">
          <input type="hidden" name="sev_txt" value="">
          <input type="hidden" name="sev_cls" value="">
          <input type="hidden" name="pct_green" value="">
          <input type="hidden" name="pct_yellow" value="">
          <input type="hidden" name="pct_brown" value="">
          <input type="hidden" name="pct_mildew" value="">
          <input type="hidden" name="avg_exg" value="">
          <input type="hidden" name="guide_label" value="">
          <input type="hidden" name="guide_url" value="">
        </form>
      </div>
    </div>

    <?php if (!empty($diseaseGuides)): ?>
    <div class="intel-disease-guides" aria-label="<?= $en ? 'Ecological Disease Guides' : 'Guides écologiques des maladies foliaires' ?>">
      <div class="intel-dg-head">
        <div>
          <h3>🌿 <?= $en ? 'Ecological Disease Guides (1-Click Full Protocol)' : 'Guides Écologiques des Maladies (Accès Direct)' ?></h3>
          <p><?= $en ? 'Click any disease guide below to open its full Tunisian agroecological treatment sheet immediately — automatically highlighted when matched by your leaf scan.' : 'Cliquez sur une maladie ci-dessous pour ouvrir immédiatement sa fiche agroécologique complète — mise en évidence automatiquement après votre scan foliaire.' ?></p>
        </div>
        <a class="outline-btn" href="<?= e(route($isAdmin ? 'admin-articles' : 'conseils')) ?>"><?= $en ? 'All Ecological Guides →' : 'Tous les guides →' ?></a>
      </div>
      <div class="intel-dg-grid">
        <?php foreach ($diseaseGuides as $gk => $dg): ?>
          <a class="intel-dg-card" href="<?= e($dg['url']) ?>" data-cv-guide-card="<?= e($gk) ?>">
            <div class="intel-dg-top">
              <span class="intel-dg-ico" aria-hidden="true"><?= e($dg['icon']) ?></span>
              <span class="intel-dg-tag"><?= e($dg['pathogen']) ?></span>
              <span class="intel-dg-match" hidden>✓ <?= $en ? 'AI Match' : 'Match IA' ?></span>
            </div>
            <strong><?= e($en ? $dg['short_en'] : $dg['short_fr']) ?></strong>
            <small class="intel-dg-crop"><?= e($en ? $dg['crop_en'] : $dg['crop_fr']) ?></small>
            <p><?= e($en ? $dg['summary_en'] : $dg['summary_fr']) ?></p>
            <span class="intel-dg-go"><?= $en ? 'Read full ecological guide →' : 'Lire le guide écologique →' ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </section>
</div>
