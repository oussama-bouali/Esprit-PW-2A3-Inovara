<?php
/**
 * AgriGreen — Certified Computer Vision Leaf Disease Diagnostic Report (A4 Print / PDF + SHA-256 QR Seal).
 * Strictly CSP-compliant (zero inline <script> or inline handlers; uses data-print-page via pro-ux.js).
 */
$en = function_exists('currentLang') && currentLang() === 'en';
$r = $leafReport ?? [];
$cert = $leafCert ?? [];
$qrSvg = ReportCertificateModel::renderSvgMatrix((string) ($cert['sha256_hash'] ?? ''), 88);

$sevCls = in_array($r['sev_cls'] ?? '', ['is-high', 'is-mid', 'is-low'], true) ? $r['sev_cls'] : 'is-mid';
$pctGreen = max(0.0, min(100.0, (float) ($r['pct_green'] ?? 0)));
$pctYellow = max(0.0, min(100.0, (float) ($r['pct_yellow'] ?? 0)));
$pctBrown = max(0.0, min(100.0, (float) ($r['pct_brown'] ?? 0)));
$pctMildew = max(0.0, min(100.0, (float) ($r['pct_mildew'] ?? 0)));
$avgExg = (float) ($r['avg_exg'] ?? 0);
$verifyUrl = (string) ($cert['verify_url'] ?? route('verifier-rapport'));
$guideUrl = (string) ($r['guide_url'] ?? route('conseils'));
$issuedDate = !empty($cert['created_at']) ? date($en ? 'Y-m-d H:i' : 'd/m/Y à H:i', strtotime((string) $cert['created_at'])) : date('Y-m-d H:i');
?><!doctype html>
<html lang="<?= $en ? 'en' : 'fr' ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($en ? 'Leaf Vision Lab Report' : 'Rapport Labo Vision Foliaire') ?> · <?= e((string) ($cert['code'] ?? 'AgriGreen')) ?></title>
  <link rel="icon" type="image/png" href="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png">
  <link rel="stylesheet" href="<?= e(asset('public/css/leaf-report-pdf.css')) ?>">
  <script src="<?= e(asset('public/js/pro-ux.js')) ?>" defer></script>
</head>
<body>
  <div class="lr-toolbar" role="region" aria-label="<?= $en ? 'Report actions' : 'Actions du rapport' ?>">
    <div class="lr-toolbar-left">
      <span class="lr-toolbar-badge">🔒 <?= e((string) ($cert['code'] ?? '')) ?></span>
      <span><?= $en ? 'SHA-256 Certified Computer Vision Laboratory Sheet' : 'Fiche de Laboratoire Vision IA Certifiée SHA-256' ?></span>
    </div>
    <div class="lr-toolbar-actions">
      <button type="button" class="lr-btn lr-btn--primary" data-print-page>🖨️ <?= $en ? 'Print / Save as PDF' : 'Imprimer / Enregistrer PDF' ?></button>
      <a class="lr-btn lr-btn--outline" href="<?= e($verifyUrl) ?>" target="_blank" rel="noopener">✓ <?= $en ? 'Verify Certificate' : 'Vérifier le certificat' ?></a>
      <a class="lr-btn lr-btn--ghost" href="<?= e($guideUrl) ?>">📖 <?= $en ? 'Ecological Guide' : 'Guide Écologique' ?></a>
    </div>
  </div>

  <main class="lr-sheet">
    <!-- Top Laboratory Banner -->
    <header class="lr-header">
      <div class="lr-brand">
        <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="AgriGreen" width="54" height="54">
        <div>
          <span class="lr-eyebrow">AGRIGREEN TUNISIE · INOVARA LAB</span>
          <h1><?= $en ? 'Computer Vision Leaf & Crop Disease Diagnostic Report' : 'Rapport de Diagnostic Foliaire par Vision par Ordinateur' ?></h1>
          <p><?= $en ? 'Pixel-Level RGB/HSV Spectral Segmentation & Agroecological Treatment Protocol' : 'Segmentation Spectrale RGB/HSV Pixel par Pixel & Protocole Agroécologique' ?></p>
        </div>
      </div>
      <div class="lr-meta-box">
        <div><small><?= $en ? 'CERTIFICATE ID' : 'N° CERTIFICAT' ?></small><strong><?= e((string) ($cert['code'] ?? '—')) ?></strong></div>
        <div><small><?= $en ? 'ISSUED ON' : 'ÉMIS LE' ?></small><strong><?= e($issuedDate) ?></strong></div>
        <div><small><?= $en ? 'ISSUED FOR' : 'ÉTABLI POUR' ?></small><strong><?= e((string) ($cert['issuer_name'] ?? 'AgriGreen')) ?></strong></div>
      </div>
    </header>

    <!-- Primary Diagnosis Summary -->
    <section class="lr-diag">
      <div class="lr-diag-top">
        <span class="lr-sev <?= e($sevCls) ?>"><?= e((string) ($r['sev_txt'] ?? ($en ? 'Analyzed' : 'Analysé'))) ?></span>
        <?php if (!empty($r['pathogen'])): ?>
          <span class="lr-pathogen">🔬 <?= e((string) $r['pathogen']) ?></span>
        <?php endif; ?>
        <span class="lr-method"><?= $en ? 'Engine: HTML5 Canvas HSV + ExG Index' : 'Moteur : Analyse Spectrale HSV + Indice ExG' ?></span>
      </div>
      <h2><?= e((string) ($r['diag_title'] ?? '')) ?></h2>
      <p><?= e((string) ($r['diag_sub'] ?? '')) ?></p>
    </section>

    <!-- Side-by-Side Optical Capture vs CV Heatmap -->
    <section class="lr-visuals">
      <figure class="lr-frame">
        <figcaption><span>01</span> <?= $en ? 'Original Leaf Capture (RGB)' : 'Capture Foliaire Originale (RGB)' ?></figcaption>
        <?php if (!empty($r['src_img'])): ?>
          <img src="<?= e((string) $r['src_img']) ?>" alt="<?= $en ? 'Original leaf capture' : 'Image originale de la feuille' ?>">
        <?php else: ?>
          <div class="lr-frame-empty"><?= $en ? 'Capture unavailable' : 'Capture indisponible' ?></div>
        <?php endif; ?>
      </figure>
      <figure class="lr-frame">
        <figcaption><span>02</span> <?= $en ? 'Computer Vision HSV Segmentation Heatmap' : 'Carte Thermique de Segmentation HSV' ?></figcaption>
        <?php if (!empty($r['heat_img'])): ?>
          <img src="<?= e((string) $r['heat_img']) ?>" alt="<?= $en ? 'HSV segmentation heatmap' : 'Carte thermique HSV' ?>">
        <?php else: ?>
          <div class="lr-frame-empty"><?= $en ? 'Heatmap unavailable' : 'Carte thermique indisponible' ?></div>
        <?php endif; ?>
      </figure>
    </section>

    <!-- Spectral Legend + Composition Bar -->
    <section class="lr-spectral">
      <div class="lr-spectral-head">
        <h3>📊 <?= $en ? 'Quantitative Foliar Spectral Metrics' : 'Métriques Spectrales Foliaires Quantitatives' ?></h3>
        <div class="lr-legend">
          <span><i class="c-green"></i><?= $en ? 'Healthy' : 'Sain' ?></span>
          <span><i class="c-yellow"></i><?= $en ? 'Chlorosis' : 'Chlorose' ?></span>
          <span><i class="c-red"></i><?= $en ? 'Necrosis / Fungal' : 'Nécrose / Fongique' ?></span>
          <span><i class="c-blue"></i><?= $en ? 'Powdery Mildew' : 'Oïdium' ?></span>
        </div>
      </div>

      <div class="lr-bar" aria-label="<?= $en ? 'Leaf spectral composition' : 'Composition spectrale foliaire' ?>">
        <span class="c-green" style="width:<?= number_format($pctGreen, 2, '.', '') ?>%"></span>
        <span class="c-yellow" style="width:<?= number_format($pctYellow, 2, '.', '') ?>%"></span>
        <span class="c-red" style="width:<?= number_format($pctBrown, 2, '.', '') ?>%"></span>
        <span class="c-blue" style="width:<?= number_format($pctMildew, 2, '.', '') ?>%"></span>
      </div>

      <div class="lr-kpis">
        <div class="lr-kpi lr-kpi--green">
          <small><?= $en ? 'Healthy Chlorophyll' : 'Chlorophylle Saine' ?></small>
          <strong><?= number_format($pctGreen, 1, $en ? '.' : ',', ' ') ?> %</strong>
          <span><?= $en ? 'Active photosynthetic area' : 'Surface photosynthétique active' ?></span>
        </div>
        <div class="lr-kpi lr-kpi--yellow">
          <small><?= $en ? 'Yellowing / Chlorosis' : 'Jaunissement / Chlorose' ?></small>
          <strong><?= number_format($pctYellow, 1, $en ? '.' : ',', ' ') ?> %</strong>
          <span><?= $en ? 'Nutrient or halo stress' : 'Stress chlorotique / carence' ?></span>
        </div>
        <div class="lr-kpi lr-kpi--red">
          <small><?= $en ? 'Fungal / Necrotic Spots' : 'Taches Fongiques / Nécroses' ?></small>
          <strong><?= number_format($pctBrown, 1, $en ? '.' : ',', ' ') ?> %</strong>
          <span><?= $en ? 'Damaged lesion tissue' : 'Tissu foliaire nécrosé' ?></span>
        </div>
        <div class="lr-kpi lr-kpi--forest">
          <small><?= $en ? 'ExG Vegetation Index' : 'Indice Végétal ExG' ?></small>
          <strong><?= number_format($avgExg, 3, $en ? '.' : ',', ' ') ?></strong>
          <span>(2G − R − B) / (2G + R + B)</span>
        </div>
      </div>
    </section>

    <!-- Recommended Agroecological Protocol -->
    <section class="lr-protocol">
      <div class="lr-protocol-head">
        <h3>🌿 <?= $en ? 'Recommended Organic Agroecological Protocol (Tunisia)' : 'Protocole Agroécologique Recommandé (Tunisie)' ?></h3>
        <?php if (!empty($r['guide_label'])): ?>
          <span class="lr-guide-chip">📖 <?= e((string) $r['guide_label']) ?></span>
        <?php endif; ?>
      </div>
      <p><?= e((string) ($r['protocol'] ?? '')) ?></p>
      <p class="lr-disclaimer"><?= $en
        ? 'Note: This computer-vision screening supports rapid field scouting and agroecological decision-making. For severe outbreaks, confirm with a regional CRDA agronomist or certified plant-protection advisor.'
        : 'Remarque : Ce diagnostic par vision par ordinateur facilite le dépistage précoce au champ. En cas d’attaque sévère, confirmez l’intervention avec un ingénieur agronome ou votre CRDA régional.' ?></p>
    </section>

    <!-- Cryptographic SHA-256 QR Verification Seal -->
    <footer class="lr-seal">
      <div class="lr-seal-qr"><?= $qrSvg ?></div>
      <div class="lr-seal-info">
        <div class="lr-seal-title">
          <strong>🔐 <?= $en ? 'SHA-256 Cryptographic Authenticity Seal' : 'Sceau d’Authenticité Cryptographique SHA-256' ?></strong>
          <span><?= $en ? 'Registered in AgriGreen Audit Ledger' : 'Enregistré dans le registre d’audit AgriGreen' ?></span>
        </div>
        <div class="lr-seal-grid">
          <div><small><?= $en ? 'Verification Code' : 'Code de vérification' ?></small><code><?= e((string) ($cert['code'] ?? '')) ?></code></div>
          <div><small><?= $en ? 'Public Verification Portal' : 'Portail de vérification' ?></small><code><?= e($verifyUrl) ?></code></div>
        </div>
        <div class="lr-seal-hash">
          <small>SHA-256 DIGEST</small>
          <code><?= e((string) ($cert['sha256_hash'] ?? '')) ?></code>
        </div>
      </div>
    </footer>
  </main>
</body>
</html>
