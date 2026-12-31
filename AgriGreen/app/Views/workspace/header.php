<?php
$loggedIn = isset($_SESSION['user_id']);
$loggedAccount = $loggedIn ? currentAccount() : null;
$isLoggedAdmin = $loggedAccount !== null && $loggedAccount['role'] === 'admin';
$effectiveDashboard = $isLoggedAdmin ? 'admin' : 'agriculteur';
$brandHref = ($loggedIn && $loggedAccount)
    ? ($isLoggedAdmin ? route('admin') : (route('agriculteur') . '&mode=2d'))
    : route('accueil');
$brandTitle = ($loggedIn && $loggedAccount) ? 'Tableau de bord' : 'Accueil public';
$nextLang = currentLang() === 'en' ? 'fr' : 'en';
?>
<header class="space-bar" id="ws-header">
  <div class="space-bar-inner">
    <a class="space-brand" href="<?= e($brandHref) ?>" title="<?= e($brandTitle) ?>">
      <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="" width="44" height="44">
      <span><strong>AgriGreen</strong><small>Agriculture durable en Tunisie</small></span>
    </a>
    <nav class="space-links" aria-label="Navigation principale">
      <?php if ($loggedIn && $loggedAccount): ?>
        <a href="<?= route($effectiveDashboard) ?>" <?= $page === $effectiveDashboard ? 'aria-current="page"' : '' ?>>Tableau de bord</a>
        <?php if (!$isLoggedAdmin): ?>
          <a href="<?= route('intelligence') ?>" <?= $page === 'intelligence' ? 'aria-current="page"' : '' ?>>Labo IA</a>
          <a href="<?= route('elevage') ?>" <?= $page === 'elevage' ? 'aria-current="page"' : '' ?>>Élevage</a>
          <a href="<?= route('forum') ?>" <?= $page === 'forum' ? 'aria-current="page"' : '' ?>>Forum</a>
          <a href="<?= route('carte') ?>" <?= $page === 'carte' ? 'aria-current="page"' : '' ?>>Carte</a>
          <a class="space-btq-link" href="<?= route('boutique') ?>" <?= $page === 'boutique' ? 'aria-current="page"' : '' ?>>Boutique<span class="nav-btq-badge" data-btq-nav-badge hidden>0</span></a>
        <?php else: ?>
          <a href="<?= route('admin-utilisateurs') ?>">Utilisateurs</a>
        <?php endif; ?>
        <?php if (!$isLoggedAdmin): ?>
        <button type="button" class="ag-cmd-trigger" data-cmd-open title="Recherche rapide (Ctrl+K)" aria-label="Recherche rapide">
          <span aria-hidden="true">⌕</span><kbd>Ctrl K</kbd>
        </button>
        <div class="notification-bell" data-notification-root data-url="<?= e(route('notifications')) ?>" data-csrf="<?= e($_SESSION['csrf']) ?>">
          <button class="notification-trigger" type="button" aria-expanded="false" aria-controls="notification-panel" title="Notifications">
            <span class="notification-bell-icon" aria-hidden="true">🔔</span><span class="notification-count" data-notification-count hidden>0</span>
          </button>
          <section class="notification-panel" id="notification-panel" data-notification-panel hidden aria-label="Mes notifications">
            <div class="notification-panel-head"><strong>Mes notifications</strong><button type="button" class="notification-mark-all" data-mark-all>Tout marquer comme lu</button></div>
            <div data-notification-list><p class="notification-empty">Chargement…</p></div>
          </section>
        </div>
        <?php endif; ?>
        <?= renderLangPill() ?>
        <?php
          $chipName = (string) ($loggedAccount['name'] ?? 'Compte');
          $chipInitials = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $chipName) ?: 'AG', 0, 2));
          $chipHasAvatar = !empty($loggedAccount['has_avatar']);
          $chipAvatarSrc = $chipHasAvatar ? route('avatar') . '&v=' . (int) ($_SESSION['avatar_v'] ?? 1) : '';
          $settingsRoute = $isLoggedAdmin ? 'admin-parametres' : 'parametres';
        ?>
        <a class="space-profile-chip" href="<?= route($settingsRoute) ?>" <?= $page === $settingsRoute ? 'aria-current="page"' : '' ?> title="Paramètres du compte">
          <span class="space-profile-avatar" aria-hidden="true">
            <?php if ($chipHasAvatar): ?><img src="<?= e($chipAvatarSrc) ?>" alt=""><?php else: ?><?= e($chipInitials) ?><?php endif; ?>
          </span>
          <span class="space-profile-name"><?= e($chipName) ?></span>
        </a>
        <form method="post" action="<?= route('deconnexion') ?>"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><button class="outline-btn">Déconnexion</button></form>
      <?php else: ?>
        <a class="home-link" href="<?= route('accueil') ?>">Accueil public</a>
        <?= renderLangPill() ?>
        <a href="<?= route('conseils') ?>" <?= in_array($page, ['conseils', 'conseil'], true) ? 'aria-current="page"' : '' ?>>Conseils écologiques</a>
        <a href="<?= route('connexion') ?>">Se connecter</a>
        <a class="primary-btn" href="<?= route('inscription') ?>">S’inscrire</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<?php
  if ($loggedIn && $loggedAccount && !$isLoggedAdmin) {
    $dockBrandRoute = 'agriculteur';
    $dockBrandSub = 'Mon espace';
    $dockItems = [
      ['agriculteur', 'dashboard', 'Tableau de bord'],
      ['parcelles', 'landscape', 'Parcelles et cultures'],
      ['irrigation', 'water_drop', 'Irrigation'],
      ['residus', 'recycling', 'Résidus agricoles'],
      ['conseils', 'eco', 'Conseils écologiques'],
      ['equipements', 'construction', 'Équipements agricoles'],
      ['depenses', 'account_balance_wallet', 'Dépenses agricoles'],
    ];
  } elseif ($loggedIn && $loggedAccount && $isLoggedAdmin) {
    $dockBrandRoute = 'admin';
    $dockBrandSub = 'Admin';
    $dockItems = [
      ['admin', 'dashboard', 'Tableau de bord'],
      ['admin-intelligence', 'psychology', 'Intelligence IA & Vision'],
      ['admin-exploitations', 'landscape', 'Parcelles & Cultures'],
      ['admin-elevage', 'pets', 'Élevage & Santé animale'],
      ['admin-irrigation', 'water_drop', 'Irrigation & Arrosages'],
      ['admin-boutique', 'storefront', 'Boutique agricole'],
      ['admin-forum', 'forum', 'Modération Forum'],
      ['admin-carte', 'map', 'Carte agricole'],
      ['admin-articles', 'eco', 'Articles écologiques'],
      ['admin-audit', 'verified_user', 'Audit & Sécurité'],
      ['admin-utilisateurs', 'group', 'Utilisateurs'],
    ];
  } else {
    $dockBrandRoute = 'accueil';
    $dockBrandSub = 'Tunisie';
    $dockItems = [
      ['accueil', 'home', 'Accueil public'],
      ['conseils', 'eco', 'Conseils écologiques'],
    ];
  }
?>
<aside class="hm-dock hm-dock--ws" id="ws-sidebar" aria-label="Navigation rapide" aria-hidden="true">
  <a class="hm-dock-brand" href="<?= e($dockBrandRoute === 'agriculteur' ? (route('agriculteur') . '&mode=2d') : route($dockBrandRoute)) ?>" title="AgriGreen">
    <span class="hm-dock-emblem">
      <svg class="hm-dock-ring" viewBox="0 0 46 46" aria-hidden="true">
        <circle class="hm-dock-ring-bg" cx="23" cy="23" r="20.5"/>
        <circle class="hm-dock-ring-fg" cx="23" cy="23" r="20.5" data-ws-scroll-ring/>
      </svg>
      <img alt="" src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" width="32" height="32">
    </span>
    <span class="hm-dock-brand-text">
      <strong>AgriGreen</strong>
      <small><?= e($dockBrandSub) ?></small>
    </span>
  </a>

  <nav class="hm-dock-nav" aria-label="Modules">
    <?php foreach ($dockItems as [$rKey, $glyph, $lbl]):
      $active = ($page === $rKey) || ($rKey === 'depenses' && $page === 'budget-depenses') || ($rKey === 'conseils' && $page === 'conseil') || ($rKey === 'residus' && str_starts_with($page, 'residus-'));
    ?>
      <a class="hm-dock-item <?= $active ? 'is-current' : '' ?>" href="<?= route($rKey) ?>" title="<?= e($lbl) ?>" <?= $active ? 'aria-current="page"' : '' ?>>
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true"><?= e($glyph) ?></span></span>
        <span class="hm-dock-lbl"><?= e($lbl) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="hm-dock-foot">
    <?php if ($loggedIn && $loggedAccount && !$isLoggedAdmin): ?>
      <a class="hm-dock-item <?= $page === 'elevage' ? 'is-current' : '' ?>" href="<?= route('elevage') ?>" title="Élevage & santé animale" <?= $page === 'elevage' ? 'aria-current="page"' : '' ?>>
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">pets</span></span>
        <span class="hm-dock-lbl">Élevage &amp; santé</span>
      </a>
      <a class="hm-dock-item <?= $page === 'forum' ? 'is-current' : '' ?>" href="<?= route('forum') ?>" title="Forum d'entraide agricole" <?= $page === 'forum' ? 'aria-current="page"' : '' ?>>
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">forum</span></span>
        <span class="hm-dock-lbl">Forum agricole</span>
      </a>
      <a class="hm-dock-item <?= $page === 'boutique' ? 'is-current' : '' ?>" href="<?= route('boutique') ?>" title="Boutique agricole" <?= $page === 'boutique' ? 'aria-current="page"' : '' ?>>
        <span class="hm-dock-ico hm-dock-ico--badge"><span class="material-symbols-outlined" aria-hidden="true">storefront</span><span class="dock-btq-badge" data-btq-nav-badge hidden>0</span></span>
        <span class="hm-dock-lbl">Boutique agricole</span>
      </a>
      <a class="hm-dock-item <?= $page === 'intelligence' ? 'is-current' : '' ?>" href="<?= route('intelligence') ?>" title="Intelligence agronomique & Vision IA" <?= $page === 'intelligence' ? 'aria-current="page"' : '' ?>>
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">psychology</span></span>
        <span class="hm-dock-lbl">Labo IA &amp; Vision</span>
      </a>
      <a class="hm-dock-item <?= $page === 'carte' ? 'is-current' : '' ?>" href="<?= route('carte') ?>" title="Carte des services agricoles" <?= $page === 'carte' ? 'aria-current="page"' : '' ?>>
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">map</span></span>
        <span class="hm-dock-lbl">Carte GPS</span>
      </a>
      <a class="hm-dock-item <?= $page === 'parametres' ? 'is-current' : '' ?>" href="<?= route('parametres') ?>" title="Paramètres du compte">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">settings</span></span>
        <span class="hm-dock-lbl">Paramètres</span>
      </a>
      <a class="hm-dock-item hm-dock-lang" href="<?= e(langSwitchUrl($nextLang)) ?>" title="<?= $nextLang === 'en' ? 'Switch to English' : 'Passer en français' ?>">
        <span class="hm-dock-ico"><span class="hm-dock-lang-badge"><?= strtoupper(currentLang()) ?></span></span>
        <span class="hm-dock-lbl"><?= $nextLang === 'en' ? 'English (EN)' : 'Français (FR)' ?></span>
      </a>
      <a class="hm-dock-item hm-dock-login" href="<?= route('accueil') ?>" title="Accueil public">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">home</span></span>
        <span class="hm-dock-lbl">Accueil public</span>
      </a>
    <?php elseif ($loggedIn && $loggedAccount && $isLoggedAdmin): ?>
      <a class="hm-dock-item" href="<?= route('admin-parametres') ?>" title="Paramètres du compte">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">settings</span></span>
        <span class="hm-dock-lbl">Paramètres</span>
      </a>
      <a class="hm-dock-item hm-dock-lang" href="<?= e(langSwitchUrl($nextLang)) ?>" title="<?= $nextLang === 'en' ? 'Switch to English' : 'Passer en français' ?>">
        <span class="hm-dock-ico"><span class="hm-dock-lang-badge"><?= strtoupper(currentLang()) ?></span></span>
        <span class="hm-dock-lbl"><?= $nextLang === 'en' ? 'English (EN)' : 'Français (FR)' ?></span>
      </a>
    <?php else: ?>
      <a class="hm-dock-item hm-dock-lang" href="<?= e(langSwitchUrl($nextLang)) ?>" title="<?= $nextLang === 'en' ? 'Switch to English' : 'Passer en français' ?>">
        <span class="hm-dock-ico"><span class="hm-dock-lang-badge"><?= strtoupper(currentLang()) ?></span></span>
        <span class="hm-dock-lbl"><?= $nextLang === 'en' ? 'English (EN)' : 'Français (FR)' ?></span>
      </a>
      <a class="hm-dock-item hm-dock-login" href="<?= route('connexion') ?>" title="Se connecter">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">login</span></span>
        <span class="hm-dock-lbl">Se connecter</span>
      </a>
      <a class="hm-dock-item hm-dock-signup" href="<?= route('inscription') ?>" title="S'inscrire">
        <span class="hm-dock-ico"><span class="material-symbols-outlined" aria-hidden="true">person_add</span></span>
        <span class="hm-dock-lbl">S'inscrire</span>
      </a>
    <?php endif; ?>
  </div>
</aside>
