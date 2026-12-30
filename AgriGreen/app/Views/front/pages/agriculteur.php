<?php
$parcelles = $data['parcelles'] ?? [];
$cultures = $data['cultures'] ?? [];
$plans = $data['plans'] ?? [];
$depenses = $data['depenses'] ?? [];
$equipements = $data['equipements'] ?? [];
$annonces = $data['annonces'] ?? [];
$elevageKpis = $data['elevage_kpis'] ?? ['total_heads' => 0, 'total_lots' => 0];
$totalHeads = (int) ($elevageKpis['total_heads'] ?? 0);
$totalLots = (int) ($elevageKpis['total_lots'] ?? 0);
$activePlans = count(array_filter($plans, static fn(array $plan): bool => ($plan['statut'] ?? '') === 'Actif'));
$totalDepenses = array_sum(array_map(static fn(array $d): float => (float) ($d['montant'] ?? 0), $depenses));

$spaceName = 'Espace agriculteur';
$heading = 'Mon exploitation,';
$accent = 'en un regard.';
$intro = 'Retrouvez en temps réel vos parcelles, votre élevage, vos plans d’irrigation, vos équipements et le suivi financier de votre exploitation.';
$actionRoute = count($parcelles) > 0 ? 'parcelles' : 'ajouter-parcelle';
$actionLabel = count($parcelles) > 0 ? 'Voir mes parcelles' : 'Ajouter ma première parcelle';
$photo = 'Vallée agricole et oliveraie ensoleillée.png';
$photoAlt = 'Vallée tunisienne bordée d’oliviers au soleil';
$metrics = [
    'Parcelles enregistrées' => count($parcelles),
    'Cultures suivies' => count($cultures),
    'Têtes d’élevage' => $totalHeads,
    'Plans d’irrigation actifs' => $activePlans,
];
$toolsTitle = 'Mes modules agricoles';
$cards = [
    ['parcelles', 'Parcelles et cultures', count($parcelles) > 0 ? count($parcelles) . ' parcelle(s) et ' . count($cultures) . ' culture(s) actives.' : 'Enregistrez vos parcelles, cultures et superficies.', 'parcelles-cultures-agrigreen.jpg'],
    ['irrigation', 'Irrigation', count($plans) > 0 ? $activePlans . ' plan(s) actif(s) sur ' . count($plans) . ' plan(s) suivi(s).' : 'Planifiez et suivez l’irrigation de vos parcelles.', 'irrigation-agrigreen.jpg'],
    ['residus', 'Résidus agricoles', count($annonces) > 0 ? count($annonces) . ' annonce(s) enregistrée(s).' : 'Publiez vos résidus et gérez les demandes de valorisation.', 'residus-agricoles-agrigreen.jpg'],
    ['conseils', 'Conseils écologiques', 'Parcourir les conseils publiés sur les sols, l’eau et les cultures.', 'conseils-ecologiques-agrigreen.jpg'],
    ['equipements', 'Équipements agricoles', count($equipements) > 0 ? count($equipements) . ' équipement(s) suivi(s) dans votre parc.' : 'Enregistrez votre matériel et son calendrier de maintenance.', 'Atelier agricole sous l’olivier.png'],
    ['depenses', 'Dépenses agricoles', count($depenses) > 0 ? number_format($totalDepenses, 2, ',', ' ') . ' DT sur ' . count($depenses) . ' dépense(s).' : 'Suivez vos charges agricoles et votre budget mensuel.', 'Gestion des dépenses agricoles au champ.png'],
    ['carte', 'Carte des services agricoles', 'Localisez matériel, pharmacies vétérinaires, semences, irrigation et CRDA avec itinéraire GPS.', 'Carte agricole et climatique de Tunisie.png'],
];
$storeSpotlight = true;
$livestockSpotlight = [
    'heads' => $totalHeads,
    'lots' => $totalLots,
    'vet' => (int) ($elevageKpis['total_vet'] ?? 0),
];
$forumKpis = $data['forum_kpis'] ?? ['total_topics' => 0, 'total_replies' => 0, 'resolved_topics' => 0];
$forumSpotlight = [
    'topics' => (int) ($forumKpis['total_topics'] ?? 0),
    'replies' => (int) ($forumKpis['total_replies'] ?? 0),
    'resolved' => (int) ($forumKpis['resolved_topics'] ?? 0),
    'recent' => $data['forum_recent'] ?? [],
];
$login2d = !empty($_SESSION['ag_login_2d']);
if ($login2d) {
    unset($_SESSION['ag_login_2d']);
}
?>
<section id="ag3d-root" class="ag3d-root" hidden aria-label="Ferme agricole interactive 3D"<?= $login2d ? ' data-login-2d="1"' : '' ?>>
  <div id="ag3d-preloader" class="ag3d-preloader" role="status" aria-live="polite">
    <div class="ag3d-preloader-brand">
      <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="" width="40" height="40">
      <span>AgriGreen 3D</span>
    </div>
    <div class="ag3d-preloader-bar-wrap"><div id="ag3d-progress-bar" class="ag3d-preloader-bar"></div></div>
    <span id="ag3d-progress-pct" class="ag3d-preloader-pct">0%</span>
  </div>

  <div id="ag3d-stage" class="ag3d-stage"></div>
  <div id="ag3d-hotspots" class="ag3d-hotspots"></div>

  <div class="ag3d-hud-top">
    <div class="ag3d-hud-card">
      <span class="ag3d-hud-kicker">Exploitation vivante · Tunisie</span>
      <h1>Mon domaine agricole 3D</h1>
      <p class="ag3d-hud-sub">Glisser pour explorer · Cliquer sur une zone (ou touches 1–9)</p>
    </div>
    <div class="ag3d-hud-actions">
      <button type="button" id="ag3d-reset-cam" class="ag3d-hud-btn ag3d-hud-btn--accent" hidden>← Retour à la ferme</button>
      <button type="button" id="ag3d-mode-2d" class="ag3d-hud-btn">Mode 2D</button>
      <button type="button" id="ag3d-light" class="ag3d-hud-btn">Crépuscule</button>
    </div>
  </div>

  <nav class="ag3d-hud-bottom" aria-label="Zones de la ferme 3D">
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="parcelles">Parcelles</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="irrigation">Irrigation</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="depenses">Dépenses</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="equipements">Équipements</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="residus">Résidus</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="conseils">Conseils</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="boutique">Boutique</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="forum">Forum</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="elevage">Élevage</button>
  </nav>

  <aside id="ag3d-drawer" class="ag3d-drawer" hidden role="dialog" aria-modal="true" aria-labelledby="ag3d-drawer-title">
    <header class="ag3d-drawer-head">
      <div>
        <h2 id="ag3d-drawer-title" data-drawer-title>Module</h2>
        <p data-drawer-subtitle></p>
      </div>
      <div class="ag3d-drawer-head-actions">
        <a class="ag3d-drawer-fulllink" data-drawer-fulllink href="<?= route('parcelles') ?>">Pleine page ↗</a>
        <button type="button" class="ag3d-drawer-close" data-drawer-close>← Ferme</button>
      </div>
    </header>
    <div class="ag3d-drawer-tabs" role="tablist">
      <button type="button" class="ag3d-tab-btn is-active" role="tab" aria-selected="true" data-drawer-tab="summary">Synthèse</button>
      <button type="button" class="ag3d-tab-btn" role="tab" aria-selected="false" data-drawer-tab="crud">Gestion</button>
    </div>
    <div class="ag3d-drawer-body">
      <div data-drawer-pane="summary"></div>
      <div data-drawer-pane="crud" hidden></div>
    </div>
  </aside>

  <aside id="ag3d-par-panel" class="ag3d-drawer ag3d-irr-panel ag3d-par-panel" hidden role="dialog" aria-modal="true" aria-labelledby="ag3d-par-title">
    <header class="ag3d-drawer-head">
      <div>
        <span class="ag3d-irr-kicker">Atelier parcelles 3D</span>
        <h2 id="ag3d-par-title" data-par-title>Parcelles &amp; cultures</h2>
        <p data-par-subtitle></p>
      </div>
      <div class="ag3d-drawer-head-actions">
        <button type="button" class="ag3d-drawer-close" data-par-close>← Modèle</button>
      </div>
    </header>
    <div class="ag3d-drawer-body ag3d-irr-body" data-par-body></div>
  </aside>

  <aside id="ag3d-irr-panel" class="ag3d-drawer ag3d-irr-panel" hidden role="dialog" aria-modal="true" aria-labelledby="ag3d-irr-title">
    <header class="ag3d-drawer-head">
      <div>
        <span class="ag3d-irr-kicker">Atelier irrigation 3D</span>
        <h2 id="ag3d-irr-title" data-irr-title>Irrigation</h2>
        <p data-irr-subtitle></p>
      </div>
      <div class="ag3d-drawer-head-actions">
        <button type="button" class="ag3d-drawer-close" data-irr-close>← Modèle</button>
      </div>
    </header>
    <div class="ag3d-drawer-body ag3d-irr-body" data-irr-body></div>
  </aside>

  <aside id="ag3d-res-panel" class="ag3d-drawer ag3d-irr-panel ag3d-res-panel" hidden role="dialog" aria-modal="true" aria-labelledby="ag3d-res-title">
    <header class="ag3d-drawer-head">
      <div>
        <span class="ag3d-irr-kicker">Atelier résidus 3D</span>
        <h2 id="ag3d-res-title" data-res-title>Résidus agricoles</h2>
        <p data-res-subtitle></p>
      </div>
      <div class="ag3d-drawer-head-actions">
        <button type="button" class="ag3d-drawer-close" data-res-close>← Modèle</button>
      </div>
    </header>
    <div class="ag3d-drawer-body ag3d-irr-body" data-res-body></div>
  </aside>

  <aside id="ag3d-dep-panel" class="ag3d-drawer ag3d-irr-panel ag3d-dep-panel" hidden role="dialog" aria-modal="true" aria-labelledby="ag3d-dep-title">
    <header class="ag3d-drawer-head">
      <div>
        <span class="ag3d-irr-kicker">Atelier dépenses 3D</span>
        <h2 id="ag3d-dep-title" data-dep-title>Dépenses &amp; budget</h2>
        <p data-dep-subtitle></p>
      </div>
      <div class="ag3d-drawer-head-actions">
        <button type="button" class="ag3d-drawer-close" data-dep-close>← Modèle</button>
      </div>
    </header>
    <div class="ag3d-drawer-body ag3d-irr-body" data-dep-body></div>
  </aside>

  <aside id="ag3d-eqp-panel" class="ag3d-drawer ag3d-irr-panel ag3d-eqp-panel" hidden role="dialog" aria-modal="true" aria-labelledby="ag3d-eqp-title">
    <header class="ag3d-drawer-head">
      <div>
        <span class="ag3d-irr-kicker">Atelier équipements 3D</span>
        <h2 id="ag3d-eqp-title" data-eqp-title>Équipements</h2>
        <p data-eqp-subtitle></p>
      </div>
      <div class="ag3d-drawer-head-actions">
        <button type="button" class="ag3d-drawer-close" data-eqp-close>← Modèle</button>
      </div>
    </header>
    <div class="ag3d-drawer-body ag3d-irr-body" data-eqp-body></div>
  </aside>

  <aside id="ag3d-con-panel" class="ag3d-drawer ag3d-irr-panel ag3d-con-panel" hidden role="dialog" aria-modal="true" aria-labelledby="ag3d-con-title">
    <header class="ag3d-drawer-head">
      <div>
        <span class="ag3d-irr-kicker">Atelier conseils 3D</span>
        <h2 id="ag3d-con-title" data-con-title>Conseils écologiques</h2>
        <p data-con-subtitle></p>
      </div>
      <div class="ag3d-drawer-head-actions">
        <button type="button" class="ag3d-drawer-close" data-con-close>← Modèle</button>
      </div>
    </header>
    <div class="ag3d-drawer-body ag3d-irr-body" data-con-body></div>
  </aside>

  <aside id="ag3d-btq-panel" class="ag3d-drawer ag3d-irr-panel ag3d-btq-panel" hidden role="dialog" aria-modal="true" aria-labelledby="ag3d-btq-title">
    <header class="ag3d-drawer-head">
      <div>
        <span class="ag3d-irr-kicker">Atelier boutique 3D</span>
        <h2 id="ag3d-btq-title" data-btq-title>Boutique agricole</h2>
        <p data-btq-subtitle></p>
      </div>
      <div class="ag3d-drawer-head-actions">
        <button type="button" class="ag3d-drawer-close" data-btq-close>← Modèle</button>
      </div>
    </header>
    <div class="ag3d-drawer-body ag3d-irr-body" data-btq-body></div>
  </aside>

  <aside id="ag3d-frm-panel" class="ag3d-drawer ag3d-irr-panel ag3d-frm-panel" hidden role="dialog" aria-modal="true" aria-labelledby="ag3d-frm-title">
    <header class="ag3d-drawer-head">
      <div>
        <span class="ag3d-irr-kicker">Atelier forum 3D</span>
        <h2 id="ag3d-frm-title" data-frm-title>Forum d’entraide</h2>
        <p data-frm-subtitle></p>
      </div>
      <div class="ag3d-drawer-head-actions">
        <button type="button" class="ag3d-drawer-close" data-frm-close>← Modèle</button>
      </div>
    </header>
    <div class="ag3d-drawer-body ag3d-irr-body" data-frm-body></div>
  </aside>

  <aside id="ag3d-elv-panel" class="ag3d-drawer ag3d-irr-panel ag3d-elv-panel" hidden role="dialog" aria-modal="true" aria-labelledby="ag3d-elv-title">
    <header class="ag3d-drawer-head">
      <div>
        <span class="ag3d-irr-kicker">Atelier élevage 3D</span>
        <h2 id="ag3d-elv-title" data-elv-title>Élevage &amp; animaux</h2>
        <p data-elv-subtitle></p>
      </div>
      <div class="ag3d-drawer-head-actions">
        <button type="button" class="ag3d-drawer-close" data-elv-close>← Modèle</button>
      </div>
    </header>
    <div class="ag3d-drawer-body ag3d-irr-body" data-elv-body></div>
  </aside>
</section>

<div id="ag2d-fallback">
  <div class="ag2d-banner">
    <span><strong>Mode tableau de bord classique (2D)</strong> — <span>Toutes vos fonctionnalités agricoles restent accessibles.</span></span>
    <div class="ag2d-banner-actions">
      <?php $exportXlsxUrl = route('agriculteur') . '&export=xlsx'; require __DIR__ . '/../../partials/export-buttons.php'; ?>
      <button type="button" id="ag3d-mode-3d" class="primary-btn" hidden>Passer à la ferme 3D</button>
    </div>
  </div>
  <?php require __DIR__ . '/../../workspace/overview.php'; ?>
</div>
