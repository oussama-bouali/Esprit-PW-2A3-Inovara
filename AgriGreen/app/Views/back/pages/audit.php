<?php
/** Console Back Office : Journal d'Audit, Sécurité & Certificats Cryptographiques SHA-256. */
$d = $context['data'] ?? [];
$logs = $d['logs'] ?? [];
$kpis = $d['kpis'] ?? ['total' => 0, 'last_24h' => 0, 'warnings' => 0, 'criticals' => 0];
$modules = $d['modules'] ?? [];
$filters = $d['filters'] ?? ['severity' => '', 'module' => '', 'q' => ''];
$certs = $d['certs'] ?? [];
$certTotal = (int) ($d['cert_total'] ?? 0);
$en = function_exists('currentLang') && currentLang() === 'en';
?>
<div class="ag-intel-page ag-audit-page">
  <section class="hero ag-mod-hero ag-intel-hero">
    <div class="ag-intel-hero-row">
      <div>
        <div class="eyebrow"><?= $en ? 'Administration › Security, Audit & Cryptography' : 'Administration › Sécurité, Audit & Cryptographie' ?></div>
        <h1><?= $en ? 'Enterprise Audit Trail & SHA-256 Certificates' : 'Journal d’audit & certificats cryptographiques SHA-256' ?></h1>
        <p><?= $en
          ? 'Real-time forensic log of logins, failed attempts, moderation actions, satellite parcel drawings, and every cryptographically signed PDF/Word report issued on AgriGreen.'
          : 'Traçabilité en temps réel des connexions, tentatives échouées, sanctions, parcelles satellite et de chaque rapport PDF/Word signé numériquement (SHA-256) sur AgriGreen.' ?></p>
      </div>
      <div class="ag-intel-hero-actions">
        <?php $exportXlsxUrl = route('admin-audit') . '&export=xlsx'; require __DIR__ . '/../../partials/export-buttons.php'; ?>
        <a class="outline-btn" href="<?= e(route('verifier-rapport')) ?>">
          🔐 <?= $en ? 'Verify a Certificate' : 'Vérifier un certificat' ?>
        </a>
      </div>
    </div>
  </section>

  <!-- Security KPIs -->
  <section class="ag-intel-kpis" aria-label="<?= $en ? 'Security metrics' : 'Indicateurs de sécurité' ?>">
    <article class="ag-ikpi">
      <div class="ag-ikpi-head">
        <span class="ag-ikpi-label"><?= $en ? 'Logged Events' : 'Événements tracés' ?></span>
        <span class="ag-ikpi-badge ag-ikpi-badge--ok">LIVE</span>
      </div>
      <div class="ag-ikpi-val"><?= number_format((int) $kpis['total'], 0, ',', ' ') ?></div>
      <p class="ag-ikpi-sub"><?= $en ? 'Immutable audit records in MySQL' : 'Journal persistant stocké dans MySQL' ?></p>
    </article>

    <article class="ag-ikpi">
      <div class="ag-ikpi-head">
        <span class="ag-ikpi-label"><?= $en ? 'Last 24 Hours' : 'Activité (24h)' ?></span>
        <span class="ag-ikpi-badge ag-ikpi-badge--ok">24H</span>
      </div>
      <div class="ag-ikpi-val"><?= number_format((int) $kpis['last_24h'], 0, ',', ' ') ?></div>
      <p class="ag-ikpi-sub"><?= $en ? 'Recent platform actions captured' : 'Actions récentes enregistrées' ?></p>
    </article>

    <article class="ag-ikpi">
      <div class="ag-ikpi-head">
        <span class="ag-ikpi-label"><?= $en ? 'Warnings & Criticals' : 'Alertes & Critiques' ?></span>
        <span class="ag-ikpi-badge <?= ((int) $kpis['criticals'] > 0) ? 'ag-ikpi-badge--crit' : 'ag-ikpi-badge--warn' ?>">SEC</span>
      </div>
      <div class="ag-ikpi-val"><?= (int) $kpis['warnings'] + (int) $kpis['criticals'] ?></div>
      <p class="ag-ikpi-sub"><?= (int) $kpis['warnings'] ?> <?= $en ? 'warnings' : 'avertissements' ?> · <?= (int) $kpis['criticals'] ?> <?= $en ? 'critical' : 'critiques' ?></p>
    </article>

    <article class="ag-ikpi">
      <div class="ag-ikpi-head">
        <span class="ag-ikpi-label"><?= $en ? 'SHA-256 Reports' : 'Rapports certifiés SHA-256' ?></span>
        <span class="ag-ikpi-badge ag-ikpi-badge--ok">QR SEAL</span>
      </div>
      <div class="ag-ikpi-val"><?= number_format($certTotal, 0, ',', ' ') ?></div>
      <p class="ag-ikpi-sub"><?= $en ? 'Tamper-evident PDF & Word certificates' : 'Rapports PDF & Word signés et vérifiables' ?></p>
    </article>
  </section>

  <!-- Filter Bar -->
  <section class="sheet ag-icard">
    <form method="get" action="index.php" class="ag-audit-filters">
      <input type="hidden" name="page" value="admin-audit">
      <div class="ag-audit-sev-pills">
        <?php foreach (['' => ($en ? 'All' : 'Tous'), 'info' => 'Info', 'warning' => ($en ? 'Warning' : 'Avertissement'), 'critical' => ($en ? 'Critical' : 'Critique')] as $sv => $sl): ?>
          <a class="ag-audit-pill<?= $filters['severity'] === $sv ? ' is-active' : '' ?><?= $sv !== '' ? ' is-' . $sv : '' ?>"
             href="<?= e(route('admin-audit') . ($sv !== '' ? '&severity=' . rawurlencode($sv) : '') . ($filters['module'] !== '' ? '&module=' . rawurlencode($filters['module']) : '') . ($filters['q'] !== '' ? '&q=' . rawurlencode($filters['q']) : '')) ?>">
            <?= e($sl) ?>
          </a>
        <?php endforeach; ?>
      </div>
      <div class="ag-audit-search-row">
        <select name="module" class="ag-audit-select" data-native-select aria-label="<?= $en ? 'Module' : 'Module' ?>">
          <option value=""><?= $en ? 'All modules' : 'Tous les modules' ?></option>
          <?php foreach ($modules as $m): ?>
            <option value="<?= e($m) ?>" <?= $filters['module'] === $m ? 'selected' : '' ?>><?= e($m) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="search" name="q" value="<?= e($filters['q']) ?>" class="ag-audit-input" placeholder="<?= $en ? 'Filter by actor, action, IP, details…' : 'Filtrer par acteur, action, IP, détails…' ?>">
        <button type="submit" class="primary-btn"><?= $en ? 'Filter' : 'Filtrer' ?></button>
        <?php if ($filters['severity'] !== '' || $filters['module'] !== '' || $filters['q'] !== ''): ?>
          <a class="outline-btn" href="<?= e(route('admin-audit')) ?>"><?= $en ? 'Reset' : 'Réinitialiser' ?></a>
        <?php endif; ?>
      </div>
    </form>

    <div class="ag-table-scroll" style="margin-top:14px">
      <table class="ag-itbl">
        <thead>
          <tr>
            <th><?= $en ? 'Date / Time' : 'Date & Heure' ?></th>
            <th><?= $en ? 'Level' : 'Niveau' ?></th>
            <th><?= $en ? 'Actor' : 'Acteur' ?></th>
            <th><?= $en ? 'Module / Action' : 'Module & Action' ?></th>
            <th><?= $en ? 'Details' : 'Détails' ?></th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$logs): ?>
            <tr><td colspan="6" style="text-align:center;padding:24px"><?= $en ? 'No audit events match your filters.' : 'Aucun événement ne correspond à vos filtres.' ?></td></tr>
          <?php else: ?>
            <?php foreach ($logs as $row):
              $sev = (string) ($row['severity'] ?? 'info');
              $sevCls = $sev === 'critical' ? 'ag-sev-crit' : ($sev === 'warning' ? 'ag-sev-warn' : 'ag-sev-ok');
            ?>
            <tr>
              <td style="white-space:nowrap;font-variant-numeric:tabular-nums"><?= e((string) $row['created_at']) ?></td>
              <td><span class="ag-sev-pill <?= $sevCls ?>"><?= e(strtoupper($sev)) ?></span></td>
              <td>
                <strong><?= e((string) $row['actor_name']) ?></strong>
                <small style="display:block;opacity:0.75"><?= e((string) $row['actor_role']) ?></small>
              </td>
              <td>
                <strong><?= e((string) $row['module']) ?></strong>
                <code class="ag-audit-code"><?= e((string) $row['action']) ?></code>
              </td>
              <td><?= e((string) $row['details']) ?></td>
              <td><code class="ag-audit-code"><?= e((string) $row['ip_address']) ?></code></td>
            </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Issued SHA-256 Document Certificates Registry -->
  <section class="sheet ag-icard">
    <div class="ag-icard-head">
      <div>
        <span class="ag-icard-kicker">🔐 <?= $en ? 'Cryptographic Document Registry' : 'Registre des rapports certifiés SHA-256' ?></span>
        <h2><?= $en ? 'Recently Signed PDF & Word Exports' : 'Derniers exports PDF & Word signés' ?></h2>
      </div>
      <span class="ag-ipill"><?= count($certs) ?> <?= $en ? 'recent' : 'récents' ?></span>
    </div>
    <?php if (!$certs): ?>
      <p class="ag-empty-note"><?= $en ? 'Export any PDF or Word report across AgriGreen to automatically mint its first SHA-256 cryptographic verification certificate.' : 'Exportez n’importe quel rapport PDF ou Word sur AgriGreen pour générer automatiquement son premier certificat cryptographique SHA-256.' ?></p>
    <?php else: ?>
      <div class="ag-table-scroll">
        <table class="ag-itbl">
          <thead>
            <tr>
              <th><?= $en ? 'Certificate ID' : 'Code Certificat' ?></th>
              <th><?= $en ? 'Report Title' : 'Titre du rapport' ?></th>
              <th><?= $en ? 'Issuer' : 'Émetteur' ?></th>
              <th><?= $en ? 'SHA-256 Fingerprint' : 'Empreinte SHA-256' ?></th>
              <th><?= $en ? 'Issued At' : 'Émis le' ?></th>
              <th><?= $en ? 'Verify' : 'Vérifier' ?></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($certs as $c): ?>
              <tr>
                <td><strong class="ag-cert-code-pill"><?= e((string) $c['code']) ?></strong></td>
                <td><?= e((string) $c['title']) ?> <small>(<?= e(strtoupper((string) $c['doc_format'])) ?> · <?= (int) $c['rows_count'] ?> <?= $en ? 'rows' : 'lig.' ?>)</small></td>
                <td><?= e((string) $c['issuer_name']) ?></td>
                <td><code class="ag-hash-short" title="<?= e((string) $c['sha256_hash']) ?>"><?= e(substr((string) $c['sha256_hash'], 0, 20)) ?>…</code></td>
                <td style="white-space:nowrap"><?= e((string) $c['created_at']) ?></td>
                <td><a class="ag-verify-link" href="<?= e(route('verifier-rapport') . '&code=' . rawurlencode((string) $c['code'])) ?>">🔍 <?= $en ? 'Check' : 'Vérifier' ?></a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
