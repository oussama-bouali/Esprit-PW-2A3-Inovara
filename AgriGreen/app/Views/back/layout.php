<?php
/** Layout dédié au Back Office Administrateur (template sombre latéral distinct du Front Office). */
$admin = true;
$page = $context['page'];
$title = $context['title'];
$data = $context['data'] ?? [];
$view = __DIR__ . '/pages/' . $file . '.php';
$account = currentAccount();
$adminName = (string) ($account['name'] ?? $account['username'] ?? 'Administrateur');
$initials = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $adminName) ?: 'AD', 0, 2));

$navGroups = [
    'Navigation' => [
        ['admin', 'Tableau de bord', 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z'],
        ['admin-intelligence', 'Intelligence IA & Vision', 'M12 2a7 7 0 0 0-4 12.74V17a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1v-2.26A7 7 0 0 0 12 2Zm-2 19h4'],
        ['admin-suivi-modules', 'Suivi des modules', 'M4 6h16M4 12h16M4 18h10'],
    ],
    'Exploitations' => [
        ['admin-exploitations', 'Parcelles & Cultures', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'],
        ['admin-irrigation', 'Irrigation & Arrosages', 'M12 2.7C12 2.7 6 9.5 6 14a6 6 0 1 0 12 0c0-4.5-6-11.3-6-11.3Z'],
        ['admin-equipements', 'Équipements', 'M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.2-2.2 2.6-2.6Z'],
        ['admin-elevage', 'Élevage', 'M3 4l4 3h10l4-3-1 6-3 1v6l-3 4h-4l-3-4v-6l-3-1ZM10 16h4'],
        ['admin-maintenance', 'Maintenances', 'M12 6v6l4 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
    ],
    'Communauté & Contenu' => [
        ['admin-forum', 'Forum', 'M4 4h16v12H9l-5 4zM8 9h8M8 12h5'],
        ['admin-boutique', 'Boutique agricole', 'M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4ZM3 6h18M16 10a4 4 0 0 1-8 0'],
        ['admin-carte', 'Carte agricole', 'M9 18l-6 3V6l6-3 6 3 6-3v15l-6 3-6-3Zm0-15v15m6-12v15'],
        ['admin-annonces', 'Modération annonces', 'M7 19a3 3 0 1 1 0-6h10a3 3 0 1 1 0 6H7ZM4 8l4-4 4 4M20 16l-4 4-4-4'],
        ['admin-residus-statistiques', 'Statistiques résidus', 'M4 19h16M7 16V9M12 16V5M17 16v-4'],
        ['admin-residus-impact', 'Impact environnemental', 'M12 22V10M12 10C12 5.5 8.5 3 4 3c0 4.5 2.5 7 8 7ZM12 13c0-4.5 3.5-7 8-7 0 4.5-2.5 7-8 7Z'],
        ['admin-articles', 'Articles écologiques', 'M4 5h16v14H4zM8 9h8M8 13h8M8 17h5'],
    ],
    'Finances & Système' => [
        ['admin-budget', 'Budget & Dépenses', 'M3 7h18v12H3zM16 13h2M3 10h18'],
        ['admin-categories', 'Catégories dépenses', 'M20 12 12 20 4 12V4h8l8 8ZM8.5 8.5h.01'],
        ['admin-audit', 'Audit & Sécurité', 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Zm-3-10 2 2 4-4'],
        ['admin-utilisateurs', 'Utilisateurs', 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75'],
        ['admin-parametres', 'Paramètres', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.4-3a7.4 7.4 0 0 0-.1-1l2-1.5-2-3.5-2.3.9a7.3 7.3 0 0 0-1.7-1L15 3.5h-4l-.3 2.4a7.3 7.3 0 0 0-1.7 1l-2.3-.9-2 3.5 2 1.5a7.4 7.4 0 0 0 0 2l-2 1.5 2 3.5 2.3-.9a7.3 7.3 0 0 0 1.7 1l.3 2.4h4l.3-2.4a7.3 7.3 0 0 0 1.7-1l2.3.9 2-3.5-2-1.5c.1-.3.1-.7.1-1Z'],
    ],
];
?>
<!doctype html>
<html lang="<?= e(currentLang()) ?>" class="ag-ws">
<head>
  <?php require __DIR__ . '/partials/head.php'; ?>
  <link rel="stylesheet" href="<?= e(asset('public/css/admin-shell.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('public/css/dark-mode.css')) ?>">
</head>
<body class="workspace admin-shell" id="haut" data-adm-page="<?= e($page) ?>" data-module-page="<?= e($page) ?>">
<?php require __DIR__ . '/../front/includes/stitch/ambient.php'; ?>
<a class="skip-content" href="#contenu">Aller au contenu</a>
<div class="adm-backdrop" data-adm-backdrop></div>

<div class="adm-layout">
  <aside class="adm-sidebar" aria-label="Navigation administrateur">
    <a class="adm-brand" href="<?= route('admin') ?>">
      <span class="adm-brand-logo">
        <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="" width="34" height="34">
      </span>
      <span class="adm-brand-text">
        <strong>AgriGreen</strong>
        <small>Console Admin</small>
      </span>
    </a>

    <input type="search" class="adm-search" aria-label="Rechercher un module" placeholder="Rechercher un module" aria-controls="admin-modules">
    <nav class="adm-nav" id="admin-modules">
      <span class="adm-empty" role="status" hidden>Aucun module trouvé</span>
      <?php foreach ($navGroups as $groupName => $items): ?>
        <?php $primary = $groupName === 'Navigation'; ?>
        <details class="adm-nav-group" <?= $primary || in_array($page, array_column($items, 0), true) ? 'open' : '' ?>>
          <summary <?= $primary ? 'hidden' : '' ?>><?= e($groupName) ?></summary>
          <?php foreach ($items as [$routeKey, $label, $svgPath]): ?>
            <a class="adm-nav-link" href="<?= route($routeKey) ?>" <?= $page === $routeKey ? 'aria-current="page"' : '' ?>>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= e($svgPath) ?>"/></svg>
              <span><?= e($label) ?></span>
            </a>
          <?php endforeach; ?>
        </details>
      <?php endforeach; ?>
    </nav>

  </aside>

  <div class="adm-body">
    <header class="adm-topbar" data-adm-topbar>
      <div class="adm-topbar-left">
        <button type="button" class="adm-menu-toggle" data-adm-toggle aria-label="Ouvrir le menu" aria-expanded="false">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <h2 class="adm-topbar-title"><?= $page === 'admin' ? 'Administration' : e($title) ?></h2>
      </div>
      <div class="adm-topbar-right">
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
        <?= renderLangPill() ?>
        <a class="adm-public-link" href="<?= route('accueil') ?>">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/></svg>
          <span>Site public</span>
        </a>
        <a class="adm-user-chip" href="<?= route('admin-parametres') ?>" title="Paramètres du compte">
          <span class="adm-avatar" aria-hidden="true"><?php if (!empty($account['has_avatar'])): ?><img src="<?= e(route('avatar') . '&v=' . (int) ($_SESSION['avatar_v'] ?? 1)) ?>" alt=""><?php else: ?><?= e($initials) ?><?php endif; ?></span>
          <div class="adm-user-meta">
            <strong><?= e($adminName) ?></strong>
            <small>Administrateur</small>
          </div>
        </a>
        <?php if (isset($_SESSION['user_id'])): ?>
        <form class="adm-logout-form" method="post" action="<?= route('deconnexion') ?>">
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <button type="submit" class="adm-logout-btn">Déconnexion</button>
        </form>
        <?php endif; ?>
      </div>
    </header>

    <main class="adm-main" id="contenu">
      <?php require $view; ?>
    </main>

    <footer class="adm-footer">
      <span><strong>AgriGreen</strong> · <span>Console d'administration</span></span>
      <span class="adm-team-credit"><span>Conçu par</span><img class="inovara-logo-light" src="public/img/inovara-team-logo.png" alt="Équipe INOVARA" width="37" height="48" loading="lazy"><img class="inovara-logo-dark" src="public/img/inovara-team-logo-dark.png" alt="Équipe INOVARA" width="37" height="48" loading="lazy"></span>
      <span><span>Agriculture durable en Tunisie</span> · <?= date('Y') ?></span>
    </footer>
  </div>
</div>

<?php require __DIR__ . '/../workspace/support-widget.php'; ?>
<?php require __DIR__ . '/partials/scripts.php'; ?>
<script src="<?= e(asset('public/js/admin-shell.js')) ?>" defer></script>
</body>
</html>
