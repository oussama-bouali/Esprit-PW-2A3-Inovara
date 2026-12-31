<?php
/** Carte interactive des services agricoles en Tunisie (AgriMap) — Matériel, Vétérinaires, Intrants, Irrigation, CRDA, Aliments & Marchés. */
$d = $context['data'] ?? [];
$places = $d['places'] ?? [];
$categories = $d['categories'] ?? AgriPlaceModel::CATEGORIES;
$governorates = $d['governorates'] ?? AgriPlaceModel::GOVERNORATES;
$counts = $d['counts'] ?? [];
$csrf = $context['csrf'] ?? '';
$pageRoute = $context['page'] ?? 'carte';
$isAdmin = !empty($d['is_admin']);
$userId = (int) ($d['user_id'] ?? 0);
$en = function_exists('currentLang') && currentLang() === 'en';

$payload = [
    'places' => $places,
    'categories' => $categories,
    'governorates' => $governorates,
    'userId' => $userId,
    'isAdmin' => $isAdmin,
    'csrf' => $csrf,
    'route' => route($pageRoute),
    'timeMachine' => $d['time_machine'] ?? null,
];
?>
<div class="agmap-page" id="agmap-app" data-agmap-payload="<?= e(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP)) ?>">
  <!-- Compact executive hero banner -->
  <section class="hero ag-mod-hero agmap-hero" data-hero="carte">
    <div class="eyebrow"><?= $isAdmin ? ($en ? 'Administration › Tunisia Agri-Services Map' : 'Administration › Carte des services agricoles') : ($en ? 'AgriGreen › Tunisia Agri-Services Map' : 'AgriGreen › Carte des services agricoles') ?></div>
    <h1><?= $en ? 'Agri-Services Map & GPS Directions' : 'Carte des services agricoles & itinéraires GPS' ?></h1>
    <p><?= $en
      ? 'Locate equipment dealers, veterinary pharmacies, certified seeds, solar irrigation suppliers, livestock feed depots, CRDA offices, and wholesale markets across Tunisia — with live GPS road directions from your farm.'
      : 'Trouvez instantanément matériel agricole, pharmacies vétérinaires, semences & engrais, irrigation solaire, aliments de bétail, CRDA et marchés de gros partout en Tunisie — avec itinéraire routier GPS depuis votre position.' ?></p>
    <div class="agmap-hero-actions">
      <button type="button" class="primary-btn agmap-gps-btn" data-agmap-gps>
        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="7"/></svg>
        <span><?= $en ? 'Use my live GPS' : 'Ma position GPS' ?></span>
      </button>
      <button type="button" class="outline-btn agmap-poly-hero-btn" data-agmap-poly-toggle>
        <span>📐 <?= $en ? 'Draw Satellite Field (ha)' : 'Mesurer une parcelle (Satellite)' ?></span>
      </button>
      <button type="button" class="outline-btn" data-agmap-pick-origin>
        <span>📌 <?= $en ? 'Set my farm on map' : 'Placer ma ferme sur la carte' ?></span>
      </button>
      <button type="button" class="outline-btn" data-agmap-open-add>
        <span>+ <?= $en ? 'Add a local place' : 'Ajouter un point agricole' ?></span>
      </button>
      <button type="button" class="outline-btn agmap-ftm-hero-btn" data-agftm-toggle title="<?= $en ? 'Replay one full season day by day on the map' : 'Rejouer une saison complète jour par jour sur la carte' ?>">
        <span>🎬 <?= $en ? 'Farm Time Machine' : 'Farm Time Machine' ?></span>
      </button>
    </div>
  </section>

  <?php if (!empty($context['error'])): ?>
    <section class="sheet ag-flash-banner ag-flash-banner--error" role="alert"><?= e($context['error']) ?></section>
  <?php endif; ?>
  <?php if (!empty($context['notice'])): ?>
    <section class="sheet ag-flash-banner ag-flash-banner--notice agmap-notice-row" role="status">
      <span><?= e($context['notice']) ?></span>
      <?php if (!empty($context['created_parcel_id'])): ?>
        <a class="primary-btn agmap-notice-cta" href="<?= e(route($isAdmin ? 'admin-exploitations' : 'parcelles')) ?>">
          <?= $en ? 'Open My Plots →' : 'Voir mes Parcelles →' ?>
        </a>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <!-- Quick "Find Nearest" + Category Filter Bar (full width above workbench so left sidebar has full room!) -->
  <section class="agmap-toolbar" aria-label="<?= $en ? 'Map filters and nearest shortcuts' : 'Filtres et raccourcis plus proche' ?>">
    <div class="agmap-nearest-bar">
      <span class="agmap-nearest-title">⚡ <?= $en ? 'Fast route to nearest:' : 'Itinéraire rapide vers le plus proche :' ?></span>
      <div class="agmap-nearest-chips">
        <button type="button" class="agmap-near-chip" data-agmap-nearest="veterinaire">💊 <?= $en ? 'Nearest Vet / Medicine' : 'Vétérinaire / Médicaments' ?></button>
        <button type="button" class="agmap-near-chip" data-agmap-nearest="equipement">🚜 <?= $en ? 'Nearest Equipment' : 'Matériel & Pièces' ?></button>
        <button type="button" class="agmap-near-chip" data-agmap-nearest="intrants">🌱 <?= $en ? 'Seeds & Fertilizer' : 'Semences & Engrais' ?></button>
        <button type="button" class="agmap-near-chip" data-agmap-nearest="irrigation">💧 <?= $en ? 'Irrigation & Solar' : 'Irrigation & Solaire' ?></button>
        <button type="button" class="agmap-near-chip" data-agmap-nearest="aliments">🌾 <?= $en ? 'Livestock Feed' : 'Aliments Bétail' ?></button>
        <button type="button" class="agmap-near-chip" data-agmap-nearest="crda">🏛️ <?= $en ? 'Nearest CRDA' : 'CRDA le plus proche' ?></button>
      </div>
    </div>

    <div class="agmap-cat-pills agmap-cat-pills--bar" role="tablist" aria-label="<?= $en ? 'Filter by category' : 'Filtrer par catégorie' ?>">
      <button type="button" class="agmap-cat-pill is-active" data-agmap-cat="all">
        <span><?= $en ? 'All' : 'Tous' ?></span>
        <small><?= count($places) ?></small>
      </button>
      <?php foreach ($categories as $catKey => $meta): ?>
        <button type="button" class="agmap-cat-pill" data-agmap-cat="<?= e($catKey) ?>" style="--cat-col: <?= e($meta['color']) ?>">
          <span aria-hidden="true"><?= e($meta['ico']) ?></span>
          <span><?= e($en ? $meta['label_en'] : $meta['label_fr']) ?></span>
          <small><?= (int) ($counts[$catKey] ?? 0) ?></small>
        </button>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Main Interactive Split-Screen Workbench -->
  <section class="agmap-workbench" aria-label="<?= $en ? 'Interactive Tunisia Agricultural Map' : 'Carte agricole interactive de Tunisie' ?>">
    <!-- Left Panel: Controls, Origin, Category Filters, Route Panel & Directory -->
    <aside class="agmap-sidebar">
      <!-- Origin / Location Bar -->
      <div class="agmap-origin-card">
        <div class="agmap-origin-head">
          <span class="agmap-origin-dot" aria-hidden="true"></span>
          <div class="agmap-origin-copy">
            <small><?= $en ? 'Your departure point' : 'Votre point de départ' ?></small>
            <strong data-agmap-origin-label><?= $en ? 'ESPRIT — El Ghazala Technopark, Ariana' : 'ESPRIT — Pôle Technologique El Ghazala, Ariana' ?></strong>
          </div>
        </div>
        <div class="agmap-addr-row">
          <input type="search" class="agmap-addr-input" data-agmap-addr-input placeholder="<?= $en ? 'Enter your exact city, street or village (e.g. Ariana, Soliman…)' : 'Saisissez votre ville, rue ou village exact (ex. Ariana, Soliman…)' ?>" aria-label="<?= $en ? 'Search exact departure address' : 'Rechercher votre adresse exacte' ?>">
          <button type="button" class="agmap-addr-go" data-agmap-addr-go title="<?= $en ? 'Set exact location' : 'Localiser' ?>">📍</button>
        </div>
        <div class="agmap-addr-results" data-agmap-addr-results hidden></div>
        <div class="agmap-origin-controls">
          <select class="agmap-select" data-agmap-gov-origin data-native-select aria-label="<?= $en ? 'Choose your governorate' : 'Choisir votre gouvernorat' ?>">
            <?php foreach ($governorates as $govName => $coords): ?>
              <option value="<?= e($govName) ?>" <?= $govName === 'Ariana' ? 'selected' : '' ?>><?= e($govName) ?></option>
            <?php endforeach; ?>
          </select>
          <select class="agmap-select agmap-select--radius" data-agmap-radius data-native-select aria-label="<?= $en ? 'Distance radius' : 'Rayon de recherche' ?>">
            <option value="0"><?= $en ? 'All Tunisia' : 'Toute la Tunisie' ?></option>
            <option value="25">&lt; 25 km</option>
            <option value="50">&lt; 50 km</option>
            <option value="100">&lt; 100 km</option>
            <option value="200">&lt; 200 km</option>
          </select>
        </div>
      </div>

      <!-- Satellite Geodesic Field Polygon Drawer Card (hidden until activated) -->
      <div class="agmap-poly-card" data-agmap-poly-card hidden>
        <div class="agmap-route-head">
          <div>
            <span class="agmap-route-kicker">🛰️ <?= $en ? 'Satellite Geodesic Measurer · WGS84' : 'Mesure Satellite Géodésique · WGS84' ?></span>
            <h3><?= $en ? 'Draw your field boundary' : 'Tracez les sommets de votre parcelle' ?></h3>
          </div>
          <button type="button" class="agmap-route-clear" data-agmap-poly-close aria-label="<?= $en ? 'Exit drawing mode' : 'Quitter le mode mesure' ?>">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
          </button>
        </div>
        <p class="agmap-poly-hint" data-agmap-poly-hint>
          <?= $en
            ? 'Click corners of your field on the satellite view (min. 3 points). Drag any green handle to fine-tune.'
            : 'Cliquez les coins de votre parcelle sur la vue satellite (min. 3 points). Glissez un sommet vert pour ajuster.' ?>
        </p>
        <div class="agmap-poly-stats">
          <div class="agmap-poly-stat">
            <small><?= $en ? 'Area (ha)' : 'Superficie (ha)' ?></small>
            <strong data-agmap-poly-ha>0,00 ha</strong>
          </div>
          <div class="agmap-poly-stat">
            <small><?= $en ? 'Area (m²)' : 'Surface (m²)' ?></small>
            <strong data-agmap-poly-m2>0 m²</strong>
          </div>
          <div class="agmap-poly-stat">
            <small><?= $en ? 'Perimeter' : 'Périmètre' ?></small>
            <strong data-agmap-poly-perim>0 m</strong>
          </div>
          <div class="agmap-poly-stat">
            <small><?= $en ? 'Olives (7×7m) / Drip' : 'Oliviers / Goutte-à-g.' ?></small>
            <strong data-agmap-poly-agro>0 / 0 m</strong>
          </div>
        </div>
        <div class="agmap-poly-tools">
          <button type="button" class="agmap-card-btn" data-agmap-poly-demo>⚡ <?= $en ? 'Demo plot' : 'Démo 1,8 ha' ?></button>
          <button type="button" class="agmap-card-btn" data-agmap-poly-undo>↩ <?= $en ? 'Undo' : 'Annuler' ?></button>
          <button type="button" class="agmap-card-btn" data-agmap-poly-clear>🗑️ <?= $en ? 'Clear' : 'Effacer' ?></button>
        </div>
        <form method="post" action="<?= e(route($pageRoute)) ?>" class="agmap-poly-form" data-agmap-poly-form>
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="action" value="create_parcel_from_map">
          <input type="hidden" name="superficie" value="" data-agmap-poly-ha-input>
          <input type="hidden" name="description" value="" data-agmap-poly-desc-input>
          <input type="text" name="nom" maxlength="100" required class="agmap-addr-input" data-agmap-poly-name placeholder="<?= $en ? 'Plot name (e.g. North Olive Grove)' : 'Nom de la parcelle (ex. Oliveraie Nord)' ?>">
          <div class="agmap-poly-form-row">
            <input type="text" name="localisation" maxlength="150" required class="agmap-addr-input" data-agmap-poly-loc placeholder="<?= $en ? 'Location (auto-detected)' : 'Localisation (détectée auto)' ?>">
            <select name="sol" class="agmap-select" data-native-select aria-label="<?= $en ? 'Soil type' : 'Type de sol' ?>">
              <option value="Argilo-calcaire"><?= $en ? 'Clay-limestone' : 'Argilo-calcaire' ?></option>
              <option value="Limoneux"><?= $en ? 'Loamy' : 'Limoneux' ?></option>
              <option value="Sablonneux"><?= $en ? 'Sandy' : 'Sablonneux' ?></option>
              <option value="Alluvial"><?= $en ? 'Alluvial' : 'Alluvial' ?></option>
            </select>
          </div>
          <button type="submit" class="primary-btn agmap-poly-save" data-agmap-poly-submit disabled>
            <span>💾 <?= $en ? 'Save directly into My Plots' : 'Enregistrer dans Mes Parcelles' ?></span>
          </button>
        </form>
      </div>

      <!-- Active Turn-by-Turn Route Card (hidden until a route is requested) -->
      <div class="agmap-route-card" data-agmap-route-card hidden>
        <div class="agmap-route-head">
          <div>
            <span class="agmap-route-kicker">🧭 <?= $en ? 'Active Route' : 'Itinéraire actif' ?></span>
            <h3 data-agmap-route-dest>—</h3>
          </div>
          <button type="button" class="agmap-route-clear" data-agmap-route-clear aria-label="<?= $en ? 'Clear route' : 'Effacer l’itinéraire' ?>">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
          </button>
        </div>
        <div class="agmap-route-stats">
          <div>
            <small><?= $en ? 'Road distance' : 'Distance route' ?></small>
            <strong data-agmap-route-dist>—</strong>
          </div>
          <div>
            <small data-agmap-route-mode-lbl><?= $en ? 'Car / Pickup' : 'Voiture / Pick-up' ?></small>
            <strong data-agmap-route-time>—</strong>
          </div>
          <div class="agmap-vehicle-switch" role="group" aria-label="<?= $en ? 'Vehicle type' : 'Type de véhicule' ?>">
            <button type="button" class="is-active" data-agmap-vehicle="car" title="<?= $en ? 'Car / Pickup' : 'Voiture / Pick-up' ?>">🚗</button>
            <button type="button" data-agmap-vehicle="tractor" title="<?= $en ? 'Tractor (~28 km/h)' : 'Tracteur (~28 km/h)' ?>">🚜</button>
          </div>
        </div>
        <div class="agmap-route-ext">
          <a class="primary-btn agmap-ext-btn" href="#" target="_blank" rel="noopener" data-agmap-gmaps>
            <span>🗺️ <?= $en ? 'Open in Google Maps' : 'Ouvrir dans Google Maps' ?></span>
          </a>
          <a class="outline-btn agmap-ext-btn" href="#" data-agmap-call hidden>
            <span>📞 <?= $en ? 'Call' : 'Appeler' ?></span>
          </a>
        </div>
        <details class="agmap-steps-box" open>
          <summary><?= $en ? 'Turn-by-turn directions' : 'Étapes détaillées du trajet' ?> (<span data-agmap-steps-count>0</span>)</summary>
          <ol class="agmap-steps-list" data-agmap-steps></ol>
        </details>
      </div>

      <!-- Search Input -->
      <div class="agmap-search-wrap">
        <input type="search" class="agmap-search" data-agmap-search placeholder="<?= $en ? 'Search tractor, vaccine, seeds, Sfax, Nabeul…' : 'Rechercher tracteur, vaccin, semences, Sfax, Nabeul…' ?>" aria-label="<?= $en ? 'Search places' : 'Rechercher un point agricole' ?>">
      </div>

      <div class="agmap-list-meta">
        <span data-agmap-count><?= count($places) ?> <?= $en ? 'locations found · sorted by distance' : 'points trouvés · triés du plus proche' ?></span>
      </div>

      <!-- Scrollable Place Cards -->
      <div class="agmap-list" data-agmap-list></div>
    </aside>

    <!-- Right Panel: Live Interactive Leaflet Map -->
    <div class="agmap-canvas-wrap">
      <div class="agmap-pick-banner" data-agmap-pick-banner hidden>
        <span data-agmap-pick-msg><?= $en ? 'Click anywhere on the map to place your farm location' : 'Cliquez n’importe où sur la carte pour placer votre ferme' ?></span>
        <button type="button" class="outline-btn" data-agmap-pick-cancel><?= $en ? 'Cancel' : 'Annuler' ?></button>
      </div>
      <div id="agmap-canvas" class="agmap-canvas" aria-label="<?= $en ? 'Interactive Tunisia Map' : 'Carte interactive de Tunisie' ?>"></div>
      <div class="agmap-map-controls">
        <button type="button" class="agmap-ctrl-btn" data-agmap-layer-toggle title="<?= $en ? 'Switch Street / Satellite view' : 'Basculer vue Plan / Satellite' ?>">🛰️ Satellite</button>
        <button type="button" class="agmap-ctrl-btn" data-agmap-fit-all title="<?= $en ? 'View all Tunisia' : 'Voir toute la Tunisie' ?>">🇹🇳 <?= $en ? 'Tunisia' : 'Tunisie' ?></button>
        <button type="button" class="agmap-ctrl-btn" data-agmap-center-me title="<?= $en ? 'Center on my position' : 'Centrer sur ma position' ?>">📍 <?= $en ? 'Me' : 'Moi' ?></button>
        <button type="button" class="agmap-ctrl-btn agmap-ctrl-btn--ftm" data-agftm-toggle title="<?= $en ? 'Farm Time Machine — season replay' : 'Farm Time Machine — replay de saison' ?>">🎬 Time Machine</button>
      </div>

      <!-- Farm Time Machine (season replay) cinematic overlays: purely additive, hidden until activated -->
      <div id="farm-time-machine" class="agftm-layer" data-agftm-root>
        <div class="agftm-fx" data-agftm-fx aria-hidden="true">
          <div class="agftm-sky"></div>
          <div class="agftm-sun"></div>
          <div class="agftm-rain" data-agftm-rain></div>
          <div class="agftm-wind"></div>
          <div class="agftm-heat"></div>
          <div class="agftm-particles" data-agftm-particles></div>
        </div>

        <div class="agftm-hud" data-agftm-hud hidden>
          <header class="agftm-hud-top">
            <div class="agftm-title-chip">
              <span class="agftm-rec-dot" aria-hidden="true"></span>
              <div>
                <small><?= $en ? 'Farm Time Machine · Season replay' : 'Farm Time Machine · Replay de saison' ?></small>
                <strong data-agftm-date>—</strong>
              </div>
              <span class="agftm-day-count" data-agftm-day><?= $en ? 'Day 1 / 90' : 'Jour 1 / 90' ?></span>
            </div>
            <div class="agftm-weather" data-agftm-weather>
              <span class="agftm-w-icon" data-agftm-w-icon aria-hidden="true">☀️</span>
              <div>
                <strong data-agftm-w-temp>—</strong>
                <small data-agftm-w-detail>—</small>
              </div>
            </div>
            <button type="button" class="agftm-close" data-agftm-close aria-label="<?= $en ? 'Exit Time Machine' : 'Quitter la Time Machine' ?>">✕</button>
          </header>

          <div class="agftm-caption" data-agftm-caption hidden></div>

          <div class="agftm-stats">
            <div class="agftm-stat agftm-stat--moisture">
              <div class="agftm-stat-head"><span>💧 <?= $en ? 'Soil moisture' : 'Hydratation du sol' ?></span><strong data-agftm-moisture>—</strong></div>
              <div class="agftm-bar"><i data-agftm-moisture-bar></i></div>
            </div>
            <div class="agftm-stat agftm-stat--water">
              <div class="agftm-stat-head"><span>🚿 <?= $en ? 'Irrigation' : 'Irrigation' ?></span><strong data-agftm-water>—</strong></div>
              <div class="agftm-stat-sub" data-agftm-water-sub>—</div>
            </div>
            <div class="agftm-stat agftm-stat--growth">
              <div class="agftm-stat-head"><span>🌱 <?= $en ? 'Crop growth' : 'Croissance cultures' ?></span><strong data-agftm-growth>—</strong></div>
              <div class="agftm-bar"><i data-agftm-growth-bar></i></div>
            </div>
            <div class="agftm-stat agftm-stat--carbon">
              <div class="agftm-stat-head"><span>🌍 <?= $en ? 'Carbon saved' : 'Carbone évité' ?></span><strong data-agftm-carbon>—</strong></div>
              <div class="agftm-stat-sub" data-agftm-carbon-sub>—</div>
            </div>
          </div>

          <div class="agftm-chart-card">
            <div class="agftm-chart-legend">
              <span class="is-moisture"><?= $en ? 'Moisture' : 'Humidité' ?></span>
              <span class="is-growth"><?= $en ? 'Growth' : 'Croissance' ?></span>
              <span class="is-carbon"><?= $en ? 'Carbon' : 'Carbone' ?></span>
            </div>
            <canvas data-agftm-chart width="640" height="150" aria-label="<?= $en ? 'Season trends' : 'Tendances de la saison' ?>"></canvas>
          </div>

          <div class="agftm-controls">
            <button type="button" class="agftm-btn agftm-btn--play" data-agftm-play aria-label="<?= $en ? 'Play' : 'Lecture' ?>">▶</button>
            <button type="button" class="agftm-btn" data-agftm-restart aria-label="<?= $en ? 'Restart' : 'Recommencer' ?>">↺</button>
            <div class="agftm-speeds" role="group" aria-label="<?= $en ? 'Playback speed' : 'Vitesse de lecture' ?>">
              <button type="button" class="agftm-speed is-active" data-agftm-speed="1">1×</button>
              <button type="button" class="agftm-speed" data-agftm-speed="2">2×</button>
              <button type="button" class="agftm-speed" data-agftm-speed="4">4×</button>
            </div>
            <input type="range" class="agftm-scrub" data-agftm-scrub min="0" max="89" step="1" value="0" aria-label="<?= $en ? 'Move through the season' : 'Naviguer dans la saison' ?>">
            <span class="agftm-progress" data-agftm-progress><?= $en ? 'Day 1' : 'Jour 1' ?></span>
          </div>
        </div>

        <div class="agftm-intro" data-agftm-intro hidden role="dialog" aria-modal="true" aria-label="<?= $en ? 'Farm Time Machine intro' : 'Introduction Farm Time Machine' ?>">
          <div class="agftm-intro-card">
            <span class="agftm-eyebrow">🎬 <?= $en ? 'Farm Time Machine' : 'Farm Time Machine' ?></span>
            <h2><?= $en ? 'Watch your farm\'s season as a movie' : 'Regardez la saison de votre ferme comme un film' ?></h2>
            <p><?= $en
              ? 'One full 90-day season replayed day by day on the map: weather, actual irrigation, crop growth and the carbon you saved.'
              : 'Une saison complète de 90 jours rejouée jour par jour sur la carte : météo, arrosages réels, croissance des cultures et carbone évité.' ?></p>
            <div class="agftm-intro-facts">
              <span>📅 <strong data-agftm-intro-range>—</strong></span>
              <span>🌾 <strong data-agftm-intro-parcels>—</strong></span>
              <span>🌱 <strong data-agftm-intro-crops>—</strong></span>
              <span>🚿 <strong data-agftm-intro-water>—</strong></span>
              <span>🌍 <strong data-agftm-intro-carbon>—</strong></span>
            </div>
            <div class="agftm-intro-actions">
              <button type="button" class="agftm-start-btn" data-agftm-start>▶ <?= $en ? 'Play the season' : 'Lancer le film' ?></button>
              <button type="button" class="agftm-ghost-btn" data-agftm-close><?= $en ? 'Not now' : 'Plus tard' ?></button>
            </div>
          </div>
        </div>

        <div class="agftm-empty" data-agftm-empty hidden role="dialog" aria-modal="true" aria-label="<?= $en ? 'Farm Time Machine — no plots yet' : 'Farm Time Machine — aucune parcelle' ?>">
          <div class="agftm-intro-card">
            <span class="agftm-eyebrow">🎬 <?= $en ? 'Farm Time Machine' : 'Farm Time Machine' ?></span>
            <h2><?= $en ? 'No plots to replay yet' : 'Aucune parcelle à rejouer pour le moment' ?></h2>
            <p><?= $en
              ? 'The Time Machine replays your real farm data. Add a plot (with crops and irrigation) to watch your season come alive.'
              : 'La Time Machine rejoue les vraies données de votre ferme. Ajoutez une parcelle (avec cultures et irrigation) pour voir votre saison prendre vie.' ?></p>
            <div class="agftm-intro-actions">
              <a class="agftm-start-btn" href="<?= e(route($isAdmin ? 'admin-exploitations' : 'parcelles')) ?>"><?= $en ? 'Open Plots →' : 'Ouvrir Parcelles →' ?></a>
              <button type="button" class="agftm-ghost-btn" data-agftm-close><?= $en ? 'Close' : 'Fermer' ?></button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Modal: Add / Suggest a New Agricultural Place -->
  <div class="agmap-modal-backdrop" data-agmap-add-modal hidden role="dialog" aria-modal="true" aria-labelledby="agmap-add-title">
    <div class="agmap-modal">
      <div class="agmap-modal-head">
        <div>
          <h2 id="agmap-add-title"><?= $en ? 'Add an agricultural service point' : 'Ajouter un point de service agricole' ?></h2>
          <p><?= $en ? 'Share a useful equipment dealer, vet pharmacy, seed store, or olive mill with the Tunisian farming community.' : 'Partagez un fournisseur de matériel, une pharmacie vétérinaire, un point semences ou une huilerie avec les agriculteurs.' ?></p>
        </div>
        <button type="button" class="agmap-route-clear" data-agmap-add-close aria-label="<?= $en ? 'Close' : 'Fermer' ?>">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
      </div>
      <form method="post" action="<?= e(route($pageRoute)) ?>" class="agmap-add-form">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="create_place">
        <div class="form-grid">
          <label class="form-control">
            <span><?= $en ? 'Place name *' : 'Nom du lieu *' ?></span>
            <input name="nom" maxlength="140" required placeholder="<?= $en ? 'e.g. Agri-Comptoir Soliman' : 'Ex. Comptoir Agricole Soliman' ?>">
          </label>
          <label class="form-control">
            <span><?= $en ? 'Category *' : 'Catégorie *' ?></span>
            <select name="categorie" required>
              <?php foreach ($categories as $catKey => $meta): ?>
                <option value="<?= e($catKey) ?>"><?= e($meta['ico'] . ' ' . ($en ? $meta['label_en'] : $meta['label_fr'])) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="form-control">
            <span><?= $en ? 'Governorate *' : 'Gouvernorat *' ?></span>
            <select name="gouvernorat" required data-agmap-add-gov>
              <?php foreach ($governorates as $govName => $coords): ?>
                <option value="<?= e($govName) ?>"><?= e($govName) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="form-control">
            <span><?= $en ? 'Phone number' : 'Téléphone' ?></span>
            <input type="tel" name="telephone" maxlength="60" placeholder="+216 72 000 000">
          </label>
          <label class="form-control">
            <span><?= $en ? 'Address *' : 'Adresse *' ?></span>
            <input name="adresse" maxlength="200" required placeholder="<?= $en ? 'Road / Street / City' : 'Route / Rue / Ville' ?>">
          </label>
          <label class="form-control">
            <span><?= $en ? 'Opening hours' : 'Horaires' ?></span>
            <input name="horaires" maxlength="100" value="Lun–Sam · 08h00–17h30">
          </label>
          <label class="form-control">
            <span><?= $en ? 'Latitude (auto or map click)' : 'Latitude (auto ou clic carte)' ?></span>
            <input type="number" step="0.000001" name="lat" value="36.806500" data-agmap-add-lat>
          </label>
          <label class="form-control">
            <span><?= $en ? 'Longitude (auto or map click)' : 'Longitude (auto ou clic carte)' ?></span>
            <input type="number" step="0.000001" name="lng" value="10.181500" data-agmap-add-lng>
          </label>
        </div>
        <label class="form-control" style="margin-top:10px">
          <span><?= $en ? 'Available equipment / medicines / services *' : 'Équipements / médicaments / services disponibles *' ?></span>
          <input name="services" maxlength="300" required placeholder="<?= $en ? 'e.g. Vaccines, drip irrigation kits, spare parts, certified seeds…' : 'Ex. Vaccins ovins, pièces tracteur, kits goutte-à-goutte, semences…' ?>">
        </label>
        <div class="agmap-modal-actions">
          <button type="button" class="outline-btn" data-agmap-pick-for-add>📍 <?= $en ? 'Pick exact spot on map' : 'Choisir le point sur la carte' ?></button>
          <div style="display:flex;gap:8px">
            <button type="button" class="outline-btn" data-agmap-add-close><?= $en ? 'Cancel' : 'Annuler' ?></button>
            <button type="submit" class="primary-btn"><?= $en ? 'Add to map' : 'Ajouter sur la carte' ?></button>
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
