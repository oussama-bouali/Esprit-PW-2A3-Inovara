<?php
$articles = $context['data']['article_records'] ?? [];
$categories = $context['data']['article_categories'] ?? [];
$search = $context['data']['article_search'] ?? [
    'items' => $articles,
    'total' => count($articles),
    'page' => 1,
    'per_page' => 6,
    'total_pages' => 1,
];
$items = $search['items'] ?? $articles;
$filters = $context['data']['filters'] ?? ['q' => '', 'categorie_id' => 0, 'statut' => '', 'sort' => 'newest', 'p' => 1];
$stats = $context['data']['article_stats'] ?? [
    'total_articles' => count($articles),
    'published_articles' => count(array_filter($articles, static fn(array $a): bool => ($a['statut'] ?? '') === 'Publié')),
    'draft_articles' => count(array_filter($articles, static fn(array $a): bool => ($a['statut'] ?? '') === 'Brouillon')),
    'categories_count' => count($categories),
    'total_views' => array_sum(array_map(static fn(array $a): int => (int) ($a['views'] ?? 0), $articles)),
    'by_category' => [],
    'timeline' => [],
    'timeline_granularity' => 'day',
];

$editing = $context['editing_article'] ?? null;
$submitted = $context['form'] ?? [];
$isEditing = $editing !== null || (($submitted['action'] ?? '') === 'update' && !empty($submitted['id']));
$formAction = $isEditing ? 'update' : 'create';
$formId = $isEditing ? (int) ($submitted['id'] ?? $editing['id'] ?? 0) : 0;

$valTitre = (string) ($submitted['titre'] ?? ($editing['titre'] ?? ''));
$valCatId = (int) ($submitted['categorie_id'] ?? ($editing['categorie_id'] ?? 0));
$valStatut = (string) ($submitted['statut'] ?? ($editing['statut'] ?? 'Brouillon'));
$valContenu = (string) ($submitted['contenu'] ?? ($editing['contenu'] ?? ''));
$currentImage = $editing ? ArticleImage::resolveExistingWebPath($editing['image_path'] ?? null) : null;

$filterParams = [];
if ($filters['q'] !== '') {
    $filterParams['q'] = $filters['q'];
}
if ((int) $filters['categorie_id'] > 0) {
    $filterParams['categorie_id'] = (int) $filters['categorie_id'];
}
if ($filters['statut'] !== '') {
    $filterParams['statut'] = $filters['statut'];
}
if ($filters['sort'] !== 'newest') {
    $filterParams['sort'] = $filters['sort'];
}
$buildAdminUrl = static function (array $overrides = []) use ($filterParams): string {
    $merged = array_merge($filterParams, $overrides);
    $clean = array_filter($merged, static fn($v): bool => $v !== '' && $v !== 0 && $v !== null);
    return route('admin-articles') . ($clean ? '&' . http_build_query($clean) : '');
};
$hasActiveFilters = $filters['q'] !== '' || (int) $filters['categorie_id'] > 0 || $filters['statut'] !== '' || $filters['sort'] !== 'newest';
$fallbackImg = 'public/img/10_conseils_ecologiques.png';
?>

<section class="hero" data-hero="conseils">
  <div class="eyebrow">Administration › Conseils écologiques</div>
  <h1>Conseils écologiques</h1>
  <p>Pilotez les statistiques éditoriales, rédigez vos guides agroécologiques et publiez des recommandations vérifiées pour les agriculteurs tunisiens.</p>
  <div class="ag-export-bar">
    <span></span>
    <?php
      $exportXlsxUrl = route('admin-articles') . '&export=xlsx';
      $exportCsvUrl = route('admin-articles') . '&export=csv';
      require __DIR__ . '/../../partials/export-buttons.php';
    ?>
  </div>
</section>

<?php if (!empty($context['error'])): ?>
<section class="ce-alert ce-alert--error" role="alert">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
  <div><strong>Action impossible :</strong> <?= e($context['error']) ?></div>
</section>
<?php endif; ?>

<?php if (!empty($context['notice'])): ?>
<section class="ce-alert ce-alert--success" role="status">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
  <div><?= e($context['notice']) ?></div>
</section>
<?php endif; ?>

<section class="ce-kpi-grid" aria-label="Statistiques des conseils écologiques">
  <article class="ce-kpi-card ce-kpi-card--forest">
    <div class="ce-kpi-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
    </div>
    <div>
      <strong class="ce-kpi-value"><?= (int) $stats['total_articles'] ?></strong>
      <span class="ce-kpi-label">Articles au total</span>
    </div>
  </article>
  <article class="ce-kpi-card ce-kpi-card--emerald">
    <div class="ce-kpi-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
    </div>
    <div>
      <strong class="ce-kpi-value"><?= (int) $stats['published_articles'] ?></strong>
      <span class="ce-kpi-label">Articles publiés</span>
    </div>
  </article>
  <article class="ce-kpi-card ce-kpi-card--amber">
    <div class="ce-kpi-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"/></svg>
    </div>
    <div>
      <strong class="ce-kpi-value"><?= (int) $stats['draft_articles'] ?></strong>
      <span class="ce-kpi-label">Brouillons</span>
    </div>
  </article>
  <article class="ce-kpi-card ce-kpi-card--sage">
    <div class="ce-kpi-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82ZM7 7h.01"/></svg>
    </div>
    <div>
      <strong class="ce-kpi-value"><?= (int) $stats['categories_count'] ?></strong>
      <span class="ce-kpi-label">Catégories</span>
    </div>
  </article>
  <article class="ce-kpi-card ce-kpi-card--earth">
    <div class="ce-kpi-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
    </div>
    <div>
      <strong class="ce-kpi-value"><?= number_format((int) $stats['total_views'], 0, ',', ' ') ?></strong>
      <span class="ce-kpi-label">Vues cumulées</span>
    </div>
  </article>
</section>

<section
  class="ce-charts-grid"
  aria-label="Graphiques analytiques"
  data-ce-charts
  data-status-stats="<?= e((string) json_encode(['published' => (int) $stats['published_articles'], 'draft' => (int) $stats['draft_articles']], JSON_UNESCAPED_UNICODE)) ?>"
  data-category-stats="<?= e((string) json_encode($stats['by_category'], JSON_UNESCAPED_UNICODE)) ?>"
  data-timeline-stats="<?= e((string) json_encode($stats['timeline'], JSON_UNESCAPED_UNICODE)) ?>"
>
  <article class="sheet ce-chart-card">
    <div class="ce-chart-head">
      <div>
        <h2 class="section-title">Statut des articles</h2>
        <p class="fine">Répartition Publiés vs Brouillons</p>
      </div>
    </div>
    <div class="ce-chart-canvas-wrap">
      <canvas id="ce-chart-status" width="320" height="220" aria-label="Graphique publiés versus brouillons"></canvas>
    </div>
    <div class="ce-chart-legend" id="ce-legend-status"></div>
  </article>

  <article class="sheet ce-chart-card">
    <div class="ce-chart-head">
      <div>
        <h2 class="section-title">Articles par catégorie</h2>
        <p class="fine">Volume éditorial par thématique</p>
      </div>
    </div>
    <div class="ce-chart-canvas-wrap">
      <canvas id="ce-chart-categories" width="420" height="220" aria-label="Graphique articles par catégorie"></canvas>
    </div>
  </article>

  <article class="sheet ce-chart-card">
    <div class="ce-chart-head">
      <div>
        <h2 class="section-title">Publications dans le temps</h2>
        <p class="fine"><?= ($stats['timeline_granularity'] ?? 'day') === 'month' ? 'Évolution mensuelle' : 'Évolution journalière récente' ?></p>
      </div>
    </div>
    <div class="ce-chart-canvas-wrap">
      <canvas id="ce-chart-timeline" width="420" height="220" aria-label="Graphique évolution des créations d'articles"></canvas>
    </div>
  </article>
</section>

<section class="sheet ce-editor-sheet" id="article-form">
  <div class="section-heading">
    <div>
      <h2 class="section-title"><?= $isEditing ? 'Modifier l’article #' . $formId : 'Rédiger un nouvel article' ?></h2>
      <p class="subtitle">
        <?= $isEditing
          ? 'Mettez à jour le contenu, la catégorie, le statut ou remplacez l’image de couverture.'
          : 'Ajoutez un conseil agricole illustré (format JPG, JPEG, PNG ou WEBP, 5 Mo max).' ?>
      </p>
    </div>
    <?php if ($isEditing): ?>
      <a class="outline-btn" href="<?= e($buildAdminUrl()) ?>">✕ Annuler la modification</a>
    <?php endif; ?>
  </div>

  <form
    method="post"
    action="<?= e($buildAdminUrl()) ?>"
    enctype="multipart/form-data"
    data-validation-kind="article"
    data-ce-article-form
  >
    <input type="hidden" name="csrf" value="<?= e($context['csrf']) ?>">
    <input type="hidden" name="action" value="<?= e($formAction) ?>">
    <?php if ($isEditing): ?>
      <input type="hidden" name="id" value="<?= $formId ?>">
    <?php endif; ?>

    <div class="ce-form-layout">
      <div class="ce-form-fields">
        <div class="form-control">
          <label for="ce-titre"><span>Titre de l’article</span> <span class="required">*</span></label>
          <input
            id="ce-titre"
            name="titre"
            required
            minlength="3"
            maxlength="150"
            value="<?= e($valTitre) ?>"
            placeholder="Ex. : Techniques d’irrigation goutte-à-goutte pour l’olivier"
            data-ce-counter="titre"
          >
          <div class="ce-field-meta">
            <small class="fine">Entre 3 et 150 caractères.</small>
            <small class="ce-char-count" data-ce-counter-display="titre"><?= mb_strlen($valTitre, 'UTF-8') ?> / 150</small>
          </div>
        </div>

        <div class="form-grid">
          <div class="form-control">
            <label for="ce-categorie"><span>Catégorie</span> <span class="required">*</span></label>
            <select id="ce-categorie" name="categorie_id" required>
              <option value="">Choisir une catégorie…</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $valCatId === (int) $cat['id'] ? 'selected' : '' ?>>
                  <?= e($cat['nom']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-control">
            <label for="ce-statut"><span>Statut de publication</span> <span class="required">*</span></label>
            <select id="ce-statut" name="statut" required>
              <option value="Brouillon" <?= $valStatut === 'Brouillon' ? 'selected' : '' ?>>Brouillon (privé)</option>
              <option value="Publié" <?= $valStatut === 'Publié' ? 'selected' : '' ?>>Publié (visible sur le site)</option>
            </select>
          </div>
        </div>

        <div class="form-control">
          <label for="ce-contenu"><span>Contenu détaillé</span> <span class="required">*</span></label>
          <textarea
            id="ce-contenu"
            name="contenu"
            required
            minlength="10"
            maxlength="10000"
            rows="7"
            placeholder="Rédigez des recommandations concrètes, adaptées au climat et aux sols tunisiens…"
            data-ce-counter="contenu"
          ><?= e($valContenu) ?></textarea>
          <div class="ce-field-meta">
            <small class="fine">Minimum 10 caractères, 10 000 octets maximum.</small>
            <small class="ce-char-count" data-ce-counter-display="contenu"><?= mb_strlen($valContenu, 'UTF-8') ?> caractères</small>
          </div>
        </div>
      </div>

      <aside class="ce-upload-panel">
        <label class="ce-upload-label" for="ce-image">Image de couverture <span class="fine">(facultatif)</span></label>
        <div class="ce-dropzone" data-ce-dropzone>
          <input
            id="ce-image"
            type="file"
            name="image"
            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
            data-image-upload="article"
            data-ce-image-input
          >
          <div class="ce-dropzone-prompt">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
            <strong>Déposez une image ici</strong>
            <span>ou cliquez pour parcourir</span>
            <small>JPG, JPEG, PNG, WEBP · 5 Mo max</small>
          </div>
        </div>

        <div class="ce-preview-box" data-ce-preview-box <?= $currentImage ? '' : 'data-empty="true"' ?>>
          <img
            src="<?= e($currentImage ?? $fallbackImg) ?>"
            data-original-src="<?= e($currentImage ?? '') ?>"
            data-fallback-src="<?= e($fallbackImg) ?>"
            data-ce-image-preview
            alt="Aperçu de l’image de couverture"
          >
          <div class="ce-preview-meta">
            <span class="ce-preview-name" data-ce-file-name>
              <?= $currentImage ? 'Image actuelle enregistrée' : 'Aucune image sélectionnée (visuel par défaut utilisé)' ?>
            </span>
            <button type="button" class="ghost-btn ce-clear-file-btn" data-ce-clear-file hidden>Retirer la sélection</button>
          </div>
        </div>

        <?php if ($isEditing && $currentImage): ?>
          <label class="ce-remove-check">
            <input type="checkbox" name="remove_image" value="1" data-ce-remove-check>
            <span>Supprimer l’image actuelle lors de l’enregistrement</span>
          </label>
        <?php endif; ?>
      </aside>
    </div>

    <div class="form-foot">
      <button type="submit" class="primary-btn">
        <?= $isEditing ? 'Enregistrer les modifications' : 'Enregistrer l’article' ?>
      </button>
      <?php if ($isEditing): ?>
        <a class="ghost-btn" href="<?= e($buildAdminUrl()) ?>">Annuler</a>
      <?php else: ?>
        <button type="reset" class="ghost-btn" data-ce-reset>Réinitialiser le formulaire</button>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="sheet" id="liste-articles">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Tous les articles (<?= (int) $search['total'] ?>)</h2>
      <p class="subtitle">Recherchez, filtrez, prévisualisez ou modifiez les conseils écologiques.</p>
    </div>
  </div>

  <form method="get" action="index.php" class="ce-filter-toolbar" aria-label="Filtrer les articles">
    <input type="hidden" name="page" value="admin-articles">
    <div class="ce-filter-group ce-filter-group--search">
      <label class="sr-only" for="ce-filter-q">Rechercher par titre</label>
      <input
        id="ce-filter-q"
        class="field-search"
        type="search"
        name="q"
        value="<?= e($filters['q']) ?>"
        placeholder="Rechercher par titre…"
        maxlength="100"
      >
    </div>
    <div class="ce-filter-group">
      <label class="sr-only" for="ce-filter-cat">Catégorie</label>
      <select id="ce-filter-cat" class="filter" name="categorie_id">
        <option value="">Toutes les catégories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= (int) $filters['categorie_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
            <?= e(function_exists('ag_localize_article_category') ? ag_localize_article_category((string) $cat['nom']) : $cat['nom']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="ce-filter-group">
      <label class="sr-only" for="ce-filter-statut">Statut</label>
      <select id="ce-filter-statut" class="filter" name="statut">
        <option value="">Tous les statuts</option>
        <option value="Publié" <?= $filters['statut'] === 'Publié' ? 'selected' : '' ?>>Publié</option>
        <option value="Brouillon" <?= $filters['statut'] === 'Brouillon' ? 'selected' : '' ?>>Brouillon</option>
      </select>
    </div>
    <div class="ce-filter-group">
      <label class="sr-only" for="ce-filter-sort">Trier par</label>
      <select id="ce-filter-sort" class="filter" name="sort">
        <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Plus récents</option>
        <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Plus anciens</option>
      </select>
    </div>
    <div class="ce-filter-actions">
      <button type="submit" class="primary-btn">Filtrer</button>
      <?php if ($hasActiveFilters): ?>
        <a class="ghost-btn" href="<?= e(route('admin-articles')) ?>">Réinitialiser</a>
      <?php endif; ?>
    </div>
  </form>

  <?php if (!$items): ?>
    <div class="ce-empty-state">
      <div class="ce-empty-icon" aria-hidden="true">🌿</div>
      <h3><?= $hasActiveFilters ? 'Aucun article ne correspond à vos critères' : 'Aucun article enregistré pour le moment' ?></h3>
      <p>
        <?= $hasActiveFilters
          ? 'Modifiez votre recherche ou réinitialisez les filtres pour afficher tous les articles.'
          : 'Utilisez le formulaire ci-dessus pour rédiger et publier votre premier conseil écologique.' ?>
      </p>
      <?php if ($hasActiveFilters): ?>
        <a class="outline-btn" href="<?= e(route('admin-articles')) ?>">Afficher tous les articles</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-scroll">
      <table class="data-table ce-admin-table">
        <thead>
          <tr>
            <th>Image</th>
            <th>Article</th>
            <th>Catégorie</th>
            <th>Statut</th>
            <th>Publication</th>
            <th>Vues</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $article):
            $dispArticle = function_exists('ag_localize_article') ? ag_localize_article($article) : $article;
            $aid = (int) $article['id'];
            $thumb = ArticleImage::resolveExistingWebPath($article['image_path'] ?? null) ?? $fallbackImg;
            $rawContent = trim((string) ($dispArticle['contenu'] ?? ''));
            $excerpt = mb_strlen($rawContent, 'UTF-8') > 85 ? mb_substr($rawContent, 0, 85, 'UTF-8') . '…' : $rawContent;
            $createdAt = !empty($article['created_at']) ? date('d/m/Y H:i', strtotime((string) $article['created_at'])) : '—';
            $isPublished = ($article['statut'] ?? '') === 'Publié';
            $catLabel = (string) ($dispArticle['categorie_nom'] ?? $dispArticle['categorie'] ?? '');
            $authorName = (string) ($article['auteur'] ?? 'Administrateur');
            $editUrl = $buildAdminUrl(['edit' => $aid, 'p' => (int) $search['page']]) . '#article-form';
            $previewUrl = route('conseil') . '&id=' . $aid . '&preview=1';
          ?>
            <tr>
              <td class="ce-thumb-cell">
                <img
                  class="ce-table-thumb"
                  src="<?= e($thumb) ?>"
                  alt="<?= e($dispArticle['titre']) ?>"
                  loading="lazy"
                >
              </td>
              <td>
                <strong class="ce-table-title"><?= e($dispArticle['titre']) ?></strong>
                <div class="fine ce-table-excerpt"><?= e($excerpt) ?></div>
                <div class="fine">Par <?= e($authorName) ?> · #<?= $aid ?></div>
              </td>
              <td><span class="tag"><?= e($catLabel) ?></span></td>
              <td>
                <span class="status <?= $isPublished ? '' : 'warning' ?>">
                  <?= $isPublished ? 'Publié' : 'Brouillon' ?>
                </span>
              </td>
              <td class="ce-date-cell"><?= e($createdAt) ?></td>
              <td><span class="ce-views-pill"><?= (int) ($article['views'] ?? 0) ?></span></td>
              <td>
                <div class="actions">
                  <a class="ghost-btn" href="<?= e($previewUrl) ?>" title="Prévisualiser l'article">Aperçu</a>
                  <a class="outline-btn" href="<?= e($editUrl) ?>">Modifier</a>
                  <form
                    method="post"
                    action="<?= e($buildAdminUrl(['p' => (int) $search['page']])) ?>"
                    data-confirm-delete
                    data-confirm-message="<?= e('Confirmer la suppression définitive de « ' . $article['titre'] . ' » ?') ?>"
                  >
                    <input type="hidden" name="csrf" value="<?= e($context['csrf']) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $aid ?>">
                    <button type="submit" class="danger-btn">Supprimer</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ((int) $search['total_pages'] > 1): ?>
      <nav class="ce-pagination" aria-label="Pagination des articles">
        <span class="fine">
          Page <?= (int) $search['page'] ?> sur <?= (int) $search['total_pages'] ?> (<?= (int) $search['total'] ?> articles)
        </span>
        <div class="ce-pagination-links">
          <?php if ((int) $search['page'] > 1): ?>
            <a class="ghost-btn" href="<?= e($buildAdminUrl(['p' => (int) $search['page'] - 1]) . '#liste-articles') ?>">← Précédent</a>
          <?php endif; ?>
          <?php for ($p = 1; $p <= (int) $search['total_pages']; $p++): ?>
            <a
              class="<?= $p === (int) $search['page'] ? 'primary-btn' : 'ghost-btn' ?>"
              href="<?= e($buildAdminUrl(['p' => $p]) . '#liste-articles') ?>"
              <?= $p === (int) $search['page'] ? 'aria-current="page"' : '' ?>
            ><?= $p ?></a>
          <?php endfor; ?>
          <?php if ((int) $search['page'] < (int) $search['total_pages']): ?>
            <a class="ghost-btn" href="<?= e($buildAdminUrl(['p' => (int) $search['page'] + 1]) . '#liste-articles') ?>">Suivant →</a>
          <?php endif; ?>
        </div>
      </nav>
    <?php endif; ?>
  <?php endif; ?>
</section>
