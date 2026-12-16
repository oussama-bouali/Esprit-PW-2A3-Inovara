<?php
/** @var array $context */
$farm3d = $context['data']['farm3d'] ?? [];
$i18n = $farm3d['i18n'] ?? [];
$user = $farm3d['user'] ?? ['loggedIn' => false, 'name' => '', 'initials' => 'AG', 'avatarUrl' => ''];
$urls = $farm3d['urls'] ?? [];
$modules = $farm3d['modules'] ?? [];
$lang = $farm3d['lang'] ?? 'fr';
$isLogged = !empty($user['loggedIn']);
$unreadNotif = (int) ($farm3d['summary']['notifications_unread'] ?? 0);
$jsonPayload = json_encode($farm3d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($context['title'] ?? 'AgriGreen 3D') ?></title>
  <link rel="icon" type="image/png" href="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="public/css/farm3d.css">
</head>
<body class="f3d-body">
<div id="farm3d-app" data-farm3d="<?= e($jsonPayload ?: '{}') ?>">

  <!-- Écran de chargement fluide -->
  <div class="f3d-loader" id="f3d-loader" role="status" aria-live="polite">
    <div class="f3d-loader-logo">
      <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="AgriGreen">
    </div>
    <div class="f3d-loader-title">AgriGreen 3D</div>
    <div class="f3d-loader-sub"><?= e($i18n['loading'] ?? 'Préparation de votre ferme tunisienne 3D…') ?></div>
    <div class="f3d-loader-track"><div class="f3d-loader-bar" id="f3d-loader-bar"></div></div>
  </div>

  <!-- Scène WebGL Three.js plein écran -->
  <div id="farm3d-canvas-host" aria-label="Ferme agricole tunisienne interactive en 3D"></div>

  <!-- Couche d'épingles hotspots projetées sur chaque objet 3D -->
  <div id="f3d-pins" aria-label="Zones interactives de la ferme"></div>

  <!-- Barre HUD supérieure -->
  <header class="f3d-topbar">
    <a class="f3d-brand" href="<?= e($isLogged ? route('agriculteur') : route('accueil')) ?>">
      <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="AgriGreen">
      <span class="f3d-brand-copy">
        <strong>AgriGreen <em>3D</em></strong>
        <small>
          <?php if ($isLogged): ?>
            <?= e($lang === 'en' ? 'Welcome, ' . $user['name'] : 'Bienvenue, ' . $user['name']) ?>
          <?php else: ?>
            <?= e($lang === 'en' ? 'Interactive Tunisian Farm' : 'Ferme tunisienne interactive') ?>
          <?php endif; ?>
        </small>
      </span>
    </a>

    <div class="f3d-controls">
      <!-- Ambiance Jour / Coucher / Nuit -->
      <div class="f3d-pill-group" role="group" aria-label="Ambiance lumineuse">
        <button class="f3d-btn is-active" type="button" data-atmo="day" aria-pressed="true" title="<?= e($i18n['day'] ?? 'Jour') ?>">
          <span class="material-symbols-outlined" aria-hidden="true">wb_sunny</span>
          <span class="f3d-hide-sm"><?= e($i18n['day'] ?? 'Jour') ?></span>
        </button>
        <button class="f3d-btn" type="button" data-atmo="sunset" aria-pressed="false" title="<?= e($i18n['sunset'] ?? 'Coucher') ?>">
          <span class="material-symbols-outlined" aria-hidden="true">wb_twilight</span>
          <span class="f3d-hide-sm"><?= e($i18n['sunset'] ?? 'Coucher') ?></span>
        </button>
        <button class="f3d-btn" type="button" data-atmo="night" aria-pressed="false" title="<?= e($i18n['night'] ?? 'Nuit') ?>">
          <span class="material-symbols-outlined" aria-hidden="true">dark_mode</span>
          <span class="f3d-hide-sm"><?= e($i18n['night'] ?? 'Nuit') ?></span>
        </button>
      </div>

      <!-- Son nature + Recentrer caméra + Langue -->
      <div class="f3d-pill-group">
        <button class="f3d-btn f3d-btn--icon" type="button" id="f3d-sound-btn" aria-pressed="false" title="<?= e($i18n['soundOff'] ?? 'Son nature coupé') ?>">
          <span class="material-symbols-outlined" aria-hidden="true">volume_off</span>
        </button>
        <button class="f3d-btn f3d-btn--icon" type="button" id="f3d-reset-btn" title="<?= e($i18n['resetCam'] ?? 'Recentrer') ?>">
          <span class="material-symbols-outlined" aria-hidden="true">center_focus_strong</span>
        </button>
        <a class="f3d-btn" href="<?= e($urls['langSwitch'] ?? route('langue')) ?>" title="FR / EN">
          <?= $lang === 'en' ? 'FR' : 'EN' ?>
        </a>
      </div>

      <!-- Bascule Vue Classique (Lite) -->
      <a class="f3d-btn f3d-btn--glass" href="<?= e($urls['classic'] ?? route('accueil') . '&view=classic') ?>">
        <span class="material-symbols-outlined" aria-hidden="true">grid_view</span>
        <span class="f3d-hide-sm"><?= e($i18n['classicView'] ?? 'Vue classique') ?></span>
      </a>

      <!-- Menu rapide des 9 modules -->
      <button class="f3d-btn f3d-btn--glass" type="button" id="f3d-menu-btn" aria-expanded="false" aria-controls="f3d-menu-drawer">
        <span class="material-symbols-outlined" aria-hidden="true">menu</span>
        <span class="f3d-hide-sm"><?= e($i18n['menu'] ?? 'Modules') ?></span>
      </button>

      <?php if ($isLogged): ?>
        <a class="f3d-btn f3d-btn--glass" href="<?= e($urls['settings'] ?? route('parametres')) ?>" title="<?= e($user['name']) ?>">
          <span class="f3d-avatar">
            <?php if (!empty($user['avatarUrl'])): ?>
              <img src="<?= e($user['avatarUrl']) ?>" alt="">
            <?php else: ?>
              <?= e($user['initials']) ?>
            <?php endif; ?>
          </span>
          <span class="f3d-hide-sm"><?= e($user['name']) ?></span>
          <?php if ($unreadNotif > 0): ?>
            <span class="f3d-menu-badge"><?= $unreadNotif ?></span>
          <?php endif; ?>
        </a>
        <form class="f3d-logout-form" method="post" action="<?= e($urls['logout'] ?? route('deconnexion')) ?>">
          <input type="hidden" name="csrf" value="<?= e($farm3d['csrf'] ?? '') ?>">
          <button class="f3d-btn f3d-btn--glass" type="submit" title="<?= e($lang === 'en' ? 'Log out' : 'Déconnexion') ?>">
            <span class="material-symbols-outlined" aria-hidden="true">logout</span>
          </button>
        </form>
      <?php else: ?>
        <a class="f3d-btn f3d-btn--glass" href="<?= e($urls['login'] ?? route('connexion')) ?>"><?= e($i18n['signIn'] ?? 'Se connecter') ?></a>
        <a class="f3d-btn f3d-btn--primary" href="<?= e($urls['register'] ?? route('inscription')) ?>"><?= e($i18n['signUp'] ?? 'Créer un compte') ?></a>
      <?php endif; ?>
    </div>
  </header>

  <!-- Tiroir rapide des 9 modules 3D -->
  <aside class="f3d-menu-drawer" id="f3d-menu-drawer" hidden aria-label="Liste des modules">
    <div class="f3d-menu-head">
      <strong><?= e($lang === 'en' ? 'Explore Farm Zones' : 'Zones de la ferme 3D') ?></strong>
      <small><?= count($modules) ?></small>
    </div>
    <?php foreach ($modules as $mod): ?>
      <button class="f3d-menu-item" type="button" data-f3d-jump="<?= e($mod['id']) ?>">
        <span class="f3d-menu-ico">
          <span class="material-symbols-outlined" aria-hidden="true"><?= e($mod['icon']) ?></span>
        </span>
        <span class="f3d-menu-copy">
          <strong><?= e($mod['title']) ?></strong>
          <small><?= e($mod['subtitle']) ?></small>
        </span>
        <span class="f3d-menu-badge"><?= e($mod['badge']) ?></span>
      </button>
    <?php endforeach; ?>
  </aside>

  <!-- Flèches latérales de glissement 3D à hauteur d'yeux -->
  <button class="f3d-nav-arrow f3d-nav-arrow--prev" type="button" id="f3d-prev-btn" aria-label="<?= e($lang === 'en' ? 'Previous farm zone' : 'Zone précédente') ?>">
    <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
  </button>
  <button class="f3d-nav-arrow f3d-nav-arrow--next" type="button" id="f3d-next-btn" aria-label="<?= e($lang === 'en' ? 'Next farm zone' : 'Zone suivante') ?>">
    <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
  </button>

  <!-- Toast de zoom vers un module (agriculteur connecté) -->
  <div class="f3d-opening-toast" id="f3d-opening-toast" hidden role="status">
    <span class="f3d-spinner" aria-hidden="true"></span>
    <span id="f3d-opening-label"></span>
  </div>

  <!-- Panneau inférieur : fiche active + dock des 9 zones de la ferme -->
  <footer class="f3d-bottom-hud">
    <div class="f3d-stage-card">
      <div class="f3d-stage-info">
        <span class="f3d-stage-badge" id="f3d-stage-badge"></span>
        <strong id="f3d-stage-title"></strong>
        <small id="f3d-stage-sub"></small>
      </div>
      <button class="f3d-btn f3d-btn--primary" type="button" id="f3d-stage-enter">
        <span><?= e($isLogged ? ($i18n['openNow'] ?? 'Ouvrir le module') : ($lang === 'en' ? 'Explore' : 'Explorer')) ?></span>
        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
      </button>
    </div>

    <nav class="f3d-dock" aria-label="<?= e($lang === 'en' ? 'Farm stations' : 'Stations de la ferme') ?>">
      <?php foreach ($modules as $idx => $mod): ?>
        <button class="f3d-dock-btn <?= $idx === 0 ? 'is-active' : '' ?>" type="button" data-f3d-dock="<?= $idx ?>" title="<?= e($mod['title']) ?>">
          <span class="material-symbols-outlined" aria-hidden="true"><?= e($mod['icon']) ?></span>
          <span class="f3d-dock-lbl"><?= e($mod['title']) ?></span>
          <?php if (!empty($mod['alertCount'])): ?>
            <span class="f3d-dock-dot" aria-label="<?= (int) $mod['alertCount'] ?>"><?= (int) $mod['alertCount'] ?></span>
          <?php endif; ?>
        </button>
      <?php endforeach; ?>
    </nav>
  </footer>

  <!-- Modal d'accueil rapide (première visite avant connexion) -->
  <div class="f3d-overlay" id="f3d-intro" hidden role="dialog" aria-modal="true" aria-labelledby="f3d-intro-title">
    <div class="f3d-card">
      <div class="f3d-card-icon">
        <span class="material-symbols-outlined" aria-hidden="true">eco</span>
      </div>
      <span class="f3d-card-eyebrow">AgriGreen · Tunisie</span>
      <h2 id="f3d-intro-title"><?= e($i18n['exploreTitle'] ?? 'Bienvenue sur la Ferme AgriGreen 3D') ?></h2>
      <p><?= e($i18n['exploreSubtitle'] ?? '') ?></p>
      <div class="f3d-card-actions">
        <button class="f3d-btn f3d-btn--primary" type="button" id="f3d-intro-start">
          <span class="material-symbols-outlined" aria-hidden="true">explore</span>
          <span><?= e($i18n['exploreBtn'] ?? 'Explorer la ferme 3D') ?></span>
        </button>
        <a class="f3d-btn f3d-btn--glass" href="<?= e($urls['classic'] ?? route('accueil') . '&view=classic') ?>">
          <?= e($i18n['classicView'] ?? 'Vue classique') ?>
        </a>
      </div>
    </div>
  </div>

  <!-- Modal Connexion / Inscription (clics sur la ferme avant connexion) -->
  <div class="f3d-overlay" id="f3d-auth-modal" hidden role="dialog" aria-modal="true" aria-labelledby="f3d-auth-title">
    <div class="f3d-card">
      <div class="f3d-card-icon">
        <span class="material-symbols-outlined" id="f3d-auth-icon" aria-hidden="true">lock</span>
      </div>
      <span class="f3d-card-eyebrow"><?= e($i18n['authRequiredEyebrow'] ?? 'Espace agriculteur requis') ?></span>
      <h2 id="f3d-auth-title"></h2>
      <div class="f3d-card-badge" id="f3d-auth-badge"></div>
      <p id="f3d-auth-desc"></p>
      <p class="f3d-card-note"><?= e($i18n['authRequiredText'] ?? '') ?></p>
      <div class="f3d-card-actions">
        <a class="f3d-btn f3d-btn--primary" href="<?= e($urls['login'] ?? route('connexion')) ?>">
          <span class="material-symbols-outlined" aria-hidden="true">login</span>
          <span><?= e($i18n['signIn'] ?? 'Se connecter') ?></span>
        </a>
        <a class="f3d-btn f3d-btn--glass" href="<?= e($urls['register'] ?? route('inscription')) ?>">
          <span class="material-symbols-outlined" aria-hidden="true">person_add</span>
          <span><?= e($i18n['signUp'] ?? 'Créer un compte') ?></span>
        </a>
        <button class="f3d-btn f3d-btn--glass" type="button" data-f3d-close-auth>
          <?= e($i18n['close'] ?? 'Retour à la ferme 3D') ?>
        </button>
      </div>
    </div>
  </div>

  <!-- Repli gracieux si WebGL indisponible -->
  <div class="f3d-overlay" id="f3d-webgl-fallback" hidden>
    <div class="f3d-card">
      <div class="f3d-card-icon"><span class="material-symbols-outlined" aria-hidden="true">desktop_access_disabled</span></div>
      <h2><?= e($lang === 'en' ? '3D View Unavailable' : 'Vue 3D non disponible sur cet appareil') ?></h2>
      <p><?= e($lang === 'en' ? 'Your browser does not support WebGL. You can still use the full classic AgriGreen interface.' : 'Votre navigateur ne prend pas en charge WebGL. Vous pouvez utiliser l’interface classique complète d’AgriGreen.') ?></p>
      <div class="f3d-card-actions">
        <a class="f3d-btn f3d-btn--primary" href="<?= e($urls['classic'] ?? route('accueil') . '&view=classic') ?>">
          <?= e($i18n['classicView'] ?? 'Ouvrir la vue classique') ?>
        </a>
      </div>
    </div>
  </div>

</div>

<script type="module" src="public/js/farm3d/main.js"></script>
</body>
</html>
