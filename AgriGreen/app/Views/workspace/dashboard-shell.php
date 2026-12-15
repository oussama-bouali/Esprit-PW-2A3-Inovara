<?php
$account = currentAccount();
$adminNav = [
    'Vue générale' => [
        'admin' => ['Dashboard', 'grid'],
    ],
    'Équipements agricoles' => [
        'admin-equipements' => ['Tous les équipements', 'tractor'],
        'admin-maintenance' => ['Maintenances', 'wrench'],
    ],
    'Gestion' => [
        'admin-utilisateurs' => ['Utilisateurs', 'users'],
        'admin-analyses' => ['Statistiques globales', 'chart'],
        'admin-rapports' => ['Rapports', 'report'],
    ],
    'Système' => [
        'admin-notifications' => ['Notifications', 'bell'],
        'admin-journal' => ['Journal d’activité', 'log'],
        'admin-parametres' => ['Paramètres', 'settings'],
    ],
];
$userNav = [
    'Espace personnel' => [
        'agriculteur' => ['Dashboard', 'grid'],
        'equipements' => ['Mes équipements agricoles', 'tractor'],
        'mes-maintenance' => ['Mes maintenances', 'wrench'],
        'mes-analyses' => ['Mes analyses', 'chart'],
    ],
    'Mon compte' => [
        'notifications' => ['Mes notifications', 'bell'],
        'mon-profil' => ['Mon profil', 'profile'],
        'parametres' => ['Paramètres', 'settings'],
    ],
];
$nav = $admin ? $adminNav : $userNav;
$icon = static fn(string $name): string => '<svg aria-hidden="true" class="dash-icon"><use href="public/stitch/assets/icons.svg#' . e($name) . '"></use></svg>';
?>
<aside class="dash-sidebar">
  <a class="dash-brand" href="<?= route($admin ? 'admin' : 'agriculteur') ?>">
    <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="">
    <span><strong>AgriGreen</strong><small><?= $admin ? 'Administration' : 'Espace agriculteur' ?></small></span>
  </a>
  <nav class="dash-nav" aria-label="Navigation du tableau de bord">
  <?php foreach ($nav as $section => $links): ?>
    <p class="dash-nav-label"><?= e($section) ?></p>
    <?php foreach ($links as $routeKey => [$label, $iconName]): ?>
      <a href="<?= route($routeKey) ?>" <?= $page === $routeKey ? 'aria-current="page"' : '' ?>>
        <?= $icon($iconName) ?><span><?= e($label) ?></span>
      </a>
    <?php endforeach; ?>
  <?php endforeach; ?>
  </nav>
  <form method="post" action="<?= route('deconnexion') ?>" class="dash-logout">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <button type="submit">Déconnexion</button>
  </form>
</aside>
<header class="dash-topbar">
  <button class="dash-menu-button" type="button" aria-label="Ouvrir le menu" data-dash-menu>☰</button>
  <a class="dash-dashboard-link" href="<?= route($admin ? 'admin' : 'agriculteur') ?>" <?= $page === ($admin ? 'admin' : 'agriculteur') ? 'aria-current="page"' : '' ?>>Tableau de bord</a>
  <div>
    <small><?= $admin ? 'Console administrateur' : 'Mon exploitation' ?></small>
    <strong><?= e($account['name'] ?? 'Utilisateur') ?></strong>
  </div>
  <div class="dash-top-actions">
    <a href="<?= route($admin ? 'admin-notifications' : 'notifications') ?>" aria-label="Notifications">◯</a>
    <a class="dash-avatar" href="<?= route($admin ? 'admin-parametres' : 'mon-profil') ?>" aria-label="Profil"><?= e(strtoupper(substr($account['name'] ?? 'U', 0, 1))) ?></a>
  </div>
</header>
