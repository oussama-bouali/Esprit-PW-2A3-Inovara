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
      <a class="ag3d-hud-btn" href="<?= route('elevage') ?>">Élevage (<?= $totalHeads ?>)</a>
      <a class="ag3d-hud-btn" href="<?= route('boutique') ?>">Boutique</a>
      <a class="ag3d-hud-btn" href="<?= route('forum') ?>">Forum</a>
      <button type="button" id="ag3d-light" class="ag3d-hud-btn">Crépuscule</button>
      <button type="button" id="ag3d-mode-2d" class="ag3d-hud-btn">Mode 2D</button>
    </div>
  </div>

  <nav class="ag3d-hud-bottom" aria-label="Zones de la ferme 3D">
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="parcelles">1. Parcelles</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="irrigation">2. Irrigation</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="depenses">3. Dépenses</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="equipements">4. Équipements</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="residus">5. Résidus</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="conseils">6. Conseils</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="boutique">7. Boutique</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="forum">8. Forum</button>
    <button type="button" class="ag3d-zone-pill" data-ag3d-zone="elevage">9. Élevage</button>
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
</section>

<div id="ag2d-fallback">
  <div class="ag2d-banner">
    <span><strong>Mode tableau de bord classique (2D)</strong> — Toutes vos fonctionnalités agricoles restent accessibles.</span>
    <button type="button" id="ag3d-mode-3d" class="primary-btn" hidden>Passer à la ferme 3D</button>
  </div>
  <?php require __DIR__ . '/../../workspace/overview.php'; ?>
</div>
