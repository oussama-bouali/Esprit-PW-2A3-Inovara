<header class="space-bar">
  <div class="space-bar-inner">
    <a class="space-brand" href="<?= route('accueil') ?>">
      <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="" width="46" height="46">
      <span><strong>AgriGreen</strong><small>Agriculture durable en Tunisie</small></span>
    </a>
    <nav class="space-links" aria-label="Navigation principale">
      <a class="home-link" href="<?= route('accueil') ?>">Accueil public</a>
      <span style="font-size:13px;color:#53665a"><?=e($_SESSION['username']??'')?> (<?=e($_SESSION['role']??'')?>)</span>
      <form method="post" action="index.php?page=logout" style="display:inline"><input type="hidden" name="csrf_token" value="<?=e(AuthController::csrf())?>"><button type="submit" style="border:0;background:transparent;color:inherit;cursor:pointer">Déconnexion</button></form>
      <a href="<?= route($dashboard) ?>" <?= $page === $dashboard ? 'aria-current="page"' : '' ?>>Tableau de bord</a>
      <details class="space-menu">
        <summary><?= $admin ? 'Administration' : 'Mes modules' ?> <span aria-hidden="true">⌄</span></summary>
        <?php require $partials . '/sidebar.php'; ?>
      </details>
    </nav>
  </div>
</header>
