<?php
$loggedIn = isset($_SESSION['user_id']);
$loggedAccount = $loggedIn ? currentAccount() : null;
$isLoggedAdmin = $loggedAccount !== null && $loggedAccount['role'] === 'admin';
$effectiveDashboard = $isLoggedAdmin ? 'admin' : 'agriculteur';
$effectivePartials = $isLoggedAdmin ? __DIR__ . '/../back/partials' : __DIR__ . '/../front/includes';
?>
<header class="space-bar">
  <div class="space-bar-inner">
    <a class="space-brand" href="<?= route('accueil') ?>">
      <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="" width="46" height="46">
      <span><strong>AgriGreen</strong><small>Agriculture durable en Tunisie</small></span>
    </a>
    <nav class="space-links" aria-label="Navigation principale">
      <a class="home-link" href="<?= route('accueil') ?>">Accueil public</a>
      <?= renderLangPill() ?>
      <?php if ($loggedIn && $loggedAccount): ?>
        <a href="<?= route($effectiveDashboard) ?>" <?= $page === $effectiveDashboard ? 'aria-current="page"' : '' ?>>Tableau de bord</a>
        <?php if (!$isLoggedAdmin): ?><a href="<?= route('boutique') ?>" <?= $page === 'boutique' ? 'aria-current="page"' : '' ?>>Boutique</a><?php endif; ?>
        <?php if ($isLoggedAdmin): ?><a href="<?= route('admin-utilisateurs') ?>">Utilisateurs</a><?php endif; ?>
        <?php if (!$isLoggedAdmin): ?>
        <div class="notification-bell" data-notification-root data-url="<?= e(route('notifications')) ?>" data-csrf="<?= e($_SESSION['csrf']) ?>">
          <button class="notification-trigger" type="button" aria-expanded="false" aria-controls="notification-panel">
            <span aria-hidden="true">🔔</span><span>Notifications</span><span class="notification-count" data-notification-count hidden>0</span>
          </button>
          <section class="notification-panel" id="notification-panel" data-notification-panel hidden aria-label="Mes notifications">
            <div class="notification-panel-head"><strong>Mes notifications</strong><button type="button" class="notification-mark-all" data-mark-all>Tout marquer comme lu</button></div>
            <div data-notification-list><p class="notification-empty">Chargement…</p></div>
          </section>
        </div>
        <?php endif; ?>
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
        <details class="space-menu">
          <summary><?= $isLoggedAdmin ? 'Administration' : 'Mes modules' ?> <span aria-hidden="true">⌄</span></summary>
          <?php require $effectivePartials . '/sidebar.php'; ?>
        </details>
      <?php else: ?>
        <a href="<?= route('conseils') ?>" <?= in_array($page, ['conseils', 'conseil'], true) ? 'aria-current="page"' : '' ?>>Conseils écologiques</a>
        <a href="<?= route('connexion') ?>">Se connecter</a>
        <a class="primary-btn" href="<?= route('inscription') ?>">S’inscrire</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
