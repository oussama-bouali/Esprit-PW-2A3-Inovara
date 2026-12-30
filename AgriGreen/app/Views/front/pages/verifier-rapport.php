<?php
/** Portail de vérification cryptographique SHA-256 des rapports exportés AgriGreen. */
$d = $context['data'] ?? [];
$queryCode = (string) ($d['query_code'] ?? '');
$cert = $d['certificate'] ?? null;
$recentCount = (int) ($d['recent_count'] ?? 0);
$sampleCode = (string) ($d['sample_code'] ?? '');
$en = function_exists('currentLang') && currentLang() === 'en';
?>
<div class="ag-intel-page ag-verify-page">
  <section class="hero ag-mod-hero ag-intel-hero">
    <div class="eyebrow"><?= $en ? 'AgriGreen · Cryptographic Authenticity Portal' : 'AgriGreen · Portail d’authenticité cryptographique' ?></div>
    <h1>🔐 <?= $en ? 'SHA-256 Report Certificate Verification' : 'Vérification de certificat de rapport SHA-256' ?></h1>
    <p><?= $en
      ? 'Every PDF and Word document exported from AgriGreen is cryptographically signed with a unique SHA-256 hash stored in our registry. Enter a certificate ID below to verify document authenticity.'
      : 'Chaque rapport PDF ou Word exporté depuis AgriGreen est scellé par une empreinte cryptographique SHA-256 enregistrée en base. Saisissez un identifiant de certificat ci-dessous pour contrôler son authenticité.' ?></p>
  </section>

  <section class="sheet ag-icard ag-verify-card">
    <form method="get" action="index.php" class="ag-verify-form">
      <input type="hidden" name="page" value="verifier-rapport">
      <label class="ag-verify-field">
        <span><?= $en ? 'Certificate ID (e.g. AG-2612-8F3A1C)' : 'Identifiant du certificat (ex. AG-2612-8F3A1C)' ?></span>
        <div class="ag-verify-input-row">
          <input type="text" name="code" value="<?= e($queryCode) ?>" required maxlength="32" placeholder="AG-2612-XXXXXX" autocomplete="off">
          <button type="submit" class="primary-btn">🔍 <?= $en ? 'Verify authenticity' : 'Vérifier l’authenticité' ?></button>
        </div>
      </label>
      <?php if ($sampleCode !== '' && $queryCode === ''): ?>
        <p class="ag-verify-sample">
          <?= $en ? 'Latest issued certificate on this server:' : 'Dernier certificat émis sur cette plateforme :' ?>
          <a href="<?= e(route('verifier-rapport') . '&code=' . rawurlencode($sampleCode)) ?>"><strong><?= e($sampleCode) ?></strong></a>
          (<?= $recentCount ?> <?= $en ? 'certified reports in registry' : 'rapports certifiés enregistrés' ?>)
        </p>
      <?php endif; ?>
    </form>

    <?php if ($queryCode !== ''): ?>
      <?php if ($cert !== null): ?>
        <div class="ag-verify-result is-valid" role="status">
          <div class="ag-verify-seal">
            <?= ReportCertificateModel::renderSvgMatrix((string) $cert['sha256_hash'], 116) ?>
          </div>
          <div class="ag-verify-details">
            <span class="ag-verify-status-pill is-valid">✓ <?= $en ? 'AUTHENTIC DOCUMENT VERIFIED' : 'DOCUMENT AUTHENTIQUE VÉRIFIÉ' ?></span>
            <h2><?= e((string) $cert['title']) ?></h2>
            <dl class="ag-verify-dl">
              <div><dt><?= $en ? 'Certificate ID' : 'Code Certificat' ?></dt><dd><strong><?= e((string) $cert['code']) ?></strong></dd></div>
              <div><dt><?= $en ? 'Issued On' : 'Émis le' ?></dt><dd><?= e((string) $cert['created_at']) ?></dd></div>
              <div><dt><?= $en ? 'Issued By' : 'Émetteur' ?></dt><dd><?= e((string) $cert['issuer_name']) ?> (<?= e((string) $cert['issuer_role']) ?>)</dd></div>
              <div><dt><?= $en ? 'Format / Records' : 'Format / Lignes' ?></dt><dd><?= e(strtoupper((string) $cert['doc_format'])) ?> · <?= (int) $cert['rows_count'] ?> <?= $en ? 'rows' : 'enregistrements' ?></dd></div>
            </dl>
            <div class="ag-verify-hash-box">
              <small>SHA-256 DIGITAL FINGERPRINT</small>
              <code><?= e((string) $cert['sha256_hash']) ?></code>
            </div>
          </div>
        </div>
      <?php else: ?>
        <div class="ag-verify-result is-invalid" role="alert">
          <div class="ag-verify-details">
            <span class="ag-verify-status-pill is-invalid">✕ <?= $en ? 'CERTIFICATE NOT FOUND' : 'CERTIFICAT INTROUVABLE' ?></span>
            <h2><?= $en ? 'Unable to verify code: ' : 'Code introuvable : ' ?><?= e($queryCode) ?></h2>
            <p><?= $en
              ? 'No matching SHA-256 certificate exists in the AgriGreen registry. Please check the code printed in the bottom seal of your exported PDF or Word report.'
              : 'Aucune empreinte SHA-256 correspondante n’a été trouvée dans le registre AgriGreen. Vérifiez le code imprimé dans le sceau de certification en bas de votre rapport PDF ou Word.' ?></p>
          </div>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>
