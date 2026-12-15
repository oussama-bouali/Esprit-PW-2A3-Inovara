<?php
$articles = $data['articles'] ?? [];
$categories = $data['categories'] ?? [];
$filters = $data['filters'] ?? ['q' => '', 'categorie_id' => 0, 'sort' => 'newest'];
$pagination = $data['pagination'] ?? [
    'total' => count($articles),
    'page' => 1,
    'per_page' => 9,
    'total_pages' => 1,
];
$isAdmin = !empty($data['is_admin']);

$categoryFallbacks = [
    'Irrigation' => 'public/img/03_eau.png',
    'Compostage' => 'public/img/04_recyclage.png',
    'Sol' => 'public/img/05_feuille.png',
    'Agroécologie' => 'public/img/04_olivier.png',
    'Biodiversité' => 'public/img/13_feuille_verte.png',
    'Santé animale' => 'public/stitch/assets/images/elevage-agrigreen.jpg',
    'Santé des plantes' => 'public/stitch/assets/images/parcelles-cultures-agrigreen.jpg',
];

$buildFrontUrl = static function (array $overrides = []) use ($filters): string {
    $merged = array_merge([
        'q' => $filters['q'] ?? '',
        'categorie_id' => (int) ($filters['categorie_id'] ?? 0),
        'sort' => ($filters['sort'] ?? 'newest') !== 'newest' ? $filters['sort'] : '',
    ], $overrides);
    $clean = array_filter($merged, static fn($v): bool => $v !== '' && $v !== 0 && $v !== null);
    return route('conseils') . ($clean ? '&' . http_build_query($clean) : '');
};
$hasActiveFilters = ($filters['q'] ?? '') !== '' || (int) ($filters['categorie_id'] ?? 0) > 0 || ($filters['sort'] ?? 'newest') !== 'newest';
?>

<section class="hero" data-hero="conseils">
  <div class="eyebrow">AgriGreen › Conseils écologiques</div>
  <h1>Conseils écologiques</h1>
  <p>Découvrez des guides pratiques et des techniques agroécologiques adaptées à l’agriculture durable en Tunisie.</p>
  <div class="ag-export-bar">
    <span></span>
    <?php
      $exportXlsxUrl = route('conseils') . '&export=xlsx';
      $exportCsvUrl = route('conseils') . '&export=csv';
      require __DIR__ . '/../../partials/export-buttons.php';
    ?>
  </div>
</section>

<?php
$ceViewsSum = array_sum(array_map(static fn(array $a): int => (int) ($a['views'] ?? 0), $articles));
?>
<section class="ag-kpi-strip" aria-label="Statistiques des conseils écologiques">
  <article class="ag-kpi-card"><span class="ag-kpi-label">Articles publiés</span><strong class="ag-kpi-val"><?= (int) $pagination['total'] ?></strong><span class="ag-kpi-sub">Guides agroécologiques disponibles</span></article>
  <article class="ag-kpi-card ag-kpi-card--forest"><span class="ag-kpi-label">Thématiques</span><strong class="ag-kpi-val"><?= count($categories) ?></strong><span class="ag-kpi-sub">Catégories agronomiques</span></article>
  <article class="ag-kpi-card ag-kpi-card--gold"><span class="ag-kpi-label">Lectures sur cette page</span><strong class="ag-kpi-val"><?= $ceViewsSum ?></strong><span class="ag-kpi-sub">Consultations cumulées</span></article>
</section>

<section class="sheet">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Articles publiés (<?= (int) $pagination['total'] ?>)</h2>
      <p class="subtitle">Ressources vérifiées sur l’irrigation, la santé des sols, le compostage et la biodiversité.</p>
    </div>
    <?php if ($isAdmin): ?>
      <a class="outline-btn" href="<?= e(route('admin-articles')) ?>">Gérer les articles (Admin)</a>
    <?php endif; ?>
  </div>

  <form method="get" action="index.php" class="ce-filter-toolbar" aria-label="Rechercher et filtrer les conseils">
    <input type="hidden" name="page" value="conseils">
    <div class="ce-filter-group ce-filter-group--search">
      <label class="sr-only" for="ce-public-q">Rechercher un conseil</label>
      <input
        id="ce-public-q"
        class="field-search"
        type="search"
        name="q"
        value="<?= e((string) ($filters['q'] ?? '')) ?>"
        placeholder="Rechercher un conseil écologique…"
        maxlength="100"
      >
    </div>
    <?php if ($categories): ?>
      <div class="ce-filter-group">
        <label class="sr-only" for="ce-public-cat">Catégorie</label>
        <select id="ce-public-cat" class="filter" name="categorie_id">
          <option value="">Toutes les catégories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= (int) $cat['id'] ?>" <?= (int) ($filters['categorie_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
              <?= e($cat['nom']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <div class="ce-filter-group">
      <label class="sr-only" for="ce-public-sort">Trier</label>
      <select id="ce-public-sort" class="filter" name="sort">
        <option value="newest" <?= ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' ?>>Plus récents</option>
        <option value="oldest" <?= ($filters['sort'] ?? '') === 'oldest' ? 'selected' : '' ?>>Plus anciens</option>
        <option value="views" <?= ($filters['sort'] ?? '') === 'views' ? 'selected' : '' ?>>Les plus consultés</option>
      </select>
    </div>
    <div class="ce-filter-actions">
      <button type="submit" class="primary-btn">Rechercher</button>
      <?php if ($hasActiveFilters): ?>
        <a class="ghost-btn" href="<?= e(route('conseils')) ?>">Réinitialiser</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (!$articles): ?>
    <div class="ce-empty-state">
      <div class="ce-empty-icon" aria-hidden="true">🌱</div>
      <h3><?= $hasActiveFilters ? 'Aucun article ne correspond à votre recherche' : 'Aucun article publié pour le moment' ?></h3>
      <p>
        <?= $hasActiveFilters
          ? 'Essayez un autre mot-clé ou réinitialisez les filtres pour consulter tous les guides disponibles.'
          : 'Revenez bientôt pour découvrir les nouveaux conseils écologiques préparés par nos équipes.' ?>
      </p>
      <?php if ($hasActiveFilters): ?>
        <a class="outline-btn" href="<?= e(route('conseils')) ?>">Voir tous les conseils</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="three-grid ce-public-grid">
      <?php foreach ($articles as $a):
        $aid = (int) ($a['id'] ?? 0);
        $catName = (string) ($a['categorie_nom'] ?? $a['categorie'] ?? 'Écologie');
        $imgSrc = ArticleImage::resolveExistingWebPath($a['image_path'] ?? null)
            ?? ($categoryFallbacks[$catName] ?? 'public/img/10_conseils_ecologiques.png');
        $rawContent = trim((string) ($a['contenu'] ?? ''));
        $excerpt = mb_strlen($rawContent, 'UTF-8') > 140
            ? mb_substr($rawContent, 0, 140, 'UTF-8') . '…'
            : $rawContent;
        $dateFormatted = !empty($a['created_at']) ? date('d/m/Y', strtotime((string) $a['created_at'])) : date('d/m/Y');
        $views = (int) ($a['views'] ?? 0);
        $detailUrl = route('conseil') . '&id=' . $aid;
      ?>
        <article class="mini-item card-article ce-article-card">
          <a class="ce-card-media" href="<?= e($detailUrl) ?>">
            <img src="<?= e($imgSrc) ?>" alt="<?= e($a['titre']) ?>" loading="lazy">
          </a>
          <div class="ce-card-body">
            <div class="ce-card-top">
              <span class="tag"><?= e($catName) ?></span>
              <span class="fine"><?= e($dateFormatted) ?></span>
            </div>
            <h3 class="ce-card-title">
              <a href="<?= e($detailUrl) ?>"><?= e($a['titre']) ?></a>
            </h3>
            <p class="ce-card-excerpt"><?= e($excerpt) ?></p>
          </div>
          <div class="ce-card-footer">
            <div class="ce-card-meta fine">
              <span>Par <?= e($a['auteur'] ?? 'AgriGreen') ?></span>
              <span>·</span>
              <span><?= $views ?> <?= $views <= 1 ? 'vue' : 'vues' ?></span>
            </div>
            <a class="outline-btn ce-read-btn" href="<?= e($detailUrl) ?>">Lire la suite →</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <?php if ((int) $pagination['total_pages'] > 1): ?>
      <nav class="ce-pagination" aria-label="Pagination des conseils">
        <span class="fine">
          Page <?= (int) $pagination['page'] ?> sur <?= (int) $pagination['total_pages'] ?>
        </span>
        <div class="ce-pagination-links">
          <?php if ((int) $pagination['page'] > 1): ?>
            <a class="ghost-btn" href="<?= e($buildFrontUrl(['p' => (int) $pagination['page'] - 1])) ?>">← Précédent</a>
          <?php endif; ?>
          <?php for ($p = 1; $p <= (int) $pagination['total_pages']; $p++): ?>
            <a
              class="<?= $p === (int) $pagination['page'] ? 'primary-btn' : 'ghost-btn' ?>"
              href="<?= e($buildFrontUrl(['p' => $p])) ?>"
              <?= $p === (int) $pagination['page'] ? 'aria-current="page"' : '' ?>
            ><?= $p ?></a>
          <?php endfor; ?>
          <?php if ((int) $pagination['page'] < (int) $pagination['total_pages']): ?>
            <a class="ghost-btn" href="<?= e($buildFrontUrl(['p' => (int) $pagination['page'] + 1])) ?>">Suivant →</a>
          <?php endif; ?>
        </div>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
