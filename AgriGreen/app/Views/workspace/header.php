<header class="space-bar">
  <div class="space-bar-inner">
    <a class="space-brand" href="<?= route('accueil') ?>">
      <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="" width="46" height="46">
      <span><strong>AgriGreen</strong><small>Agriculture durable en Tunisie</small></span>
    </a>
    <nav class="space-links" aria-label="Navigation principale">
      <a class="home-link" href="<?= route('accueil') ?>">Accueil public</a>
      <a href="<?= route($dashboard) ?>" <?= $page === $dashboard ? 'aria-current="page"' : '' ?>>Tableau de bord</a>
      <details class="space-menu">
        <summary><?= $admin ? 'Administration' : 'Mes modules' ?> <span aria-hidden="true">⌄</span></summary>
        <?php require $partials . '/sidebar.php'; ?>
      </details>
    </nav>
  </div>
</header>
