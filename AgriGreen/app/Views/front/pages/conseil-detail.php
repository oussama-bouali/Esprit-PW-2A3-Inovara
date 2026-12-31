<?php
$article = $data['article'] ?? null;
$related = $data['related'] ?? [];
$isAdmin = !empty($data['is_admin']);
$isDraftPreview = !empty($data['is_draft_preview']);
$en = function_exists('currentLang') && currentLang() === 'en';

$categoryFallbacks = [
    'Irrigation' => 'public/img/03_eau.png',
    'Compostage' => 'public/img/04_recyclage.png',
    'Sol' => 'public/img/05_feuille.png',
    'Agroécologie' => 'public/img/04_olivier.png',
    'Biodiversité' => 'public/img/13_feuille_verte.png',
];
?>

<?php if (!$article): ?>
  <section class="sheet ce-empty-state" style="margin-top:24px">
    <div class="ce-empty-icon" aria-hidden="true">🍃</div>
    <h1>Article introuvable</h1>
    <p>Cet article écologique n’existe pas, a été supprimé ou n’est pas encore publié.</p>
    <div class="form-foot" style="justify-content:center">
      <a class="primary-btn" href="<?= e(route('conseils')) ?>">← Retour aux conseils écologiques</a>
    </div>
  </section>
<?php else:
  $aid = (int) $article['id'];
  $catName = (string) ($article['categorie_nom'] ?? $article['categorie'] ?? ($en ? 'Ecology' : 'Écologie'));
  $imgSrc = ArticleImage::coverForArticle($article);
  $dateFormatted = !empty($article['created_at']) ? date($en ? 'Y-m-d H:i' : 'd/m/Y à H:i', strtotime((string) $article['created_at'])) : '—';
  $views = (int) ($article['views'] ?? 0);
  $wordCount = str_word_count(strip_tags((string) $article['contenu']));
  $readMinutes = max(1, (int) ceil($wordCount / 180));
?>

  <div class="ce-detail-topbar">
    <a class="outline-btn" href="<?= e(route('conseils')) ?>">← <?= $en ? 'Back to guides' : 'Retour aux articles' ?></a>
    <div class="ce-detail-admin-actions">
      <button type="button" class="outline-btn" data-copy-link title="<?= $en ? 'Copy guide link' : 'Copier le lien de cet article' ?>">🔗 <?= $en ? 'Copy link' : 'Copier le lien' ?></button>
      <button type="button" class="outline-btn" data-print-page title="<?= $en ? 'Print or save as PDF' : 'Imprimer ou enregistrer en PDF' ?>">🖨️ <?= $en ? 'Print / PDF' : 'Imprimer / PDF' ?></button>
      <?php if ($isAdmin): ?>
        <a class="ghost-btn" href="<?= e(route('admin-articles')) ?>"><?= $en ? 'Admin list' : 'Liste administration' ?></a>
        <a class="primary-btn" href="<?= e(route('admin-articles') . '&edit=' . $aid . '#article-form') ?>"><?= $en ? 'Edit this guide' : 'Modifier cet article' ?></a>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($isDraftPreview): ?>
    <section class="ce-alert ce-alert--warning" role="status">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
      <div><strong><?= $en ? 'Admin preview (Draft):' : 'Aperçu administrateur (Brouillon) :' ?></strong> <?= $en ? 'this guide is private and not visible to visitors or farmers.' : 'cet article est privé et n’est pas visible par les visiteurs ni par les agriculteurs.' ?></div>
    </section>
  <?php endif; ?>

  <article class="sheet ce-detail-article">
    <header class="ce-detail-header">
      <div class="ce-detail-badges">
        <span class="tag"><?= e($catName) ?></span>
        <?php if ($isDraftPreview): ?>
          <span class="status warning"><?= $en ? 'Draft' : 'Brouillon' ?></span>
        <?php else: ?>
          <span class="status"><?= $en ? 'Published' : 'Publié' ?></span>
        <?php endif; ?>
      </div>
      <h1 class="ce-detail-title"><?= e($article['titre']) ?></h1>
      <div class="ce-detail-meta">
        <span><?= $en ? 'Written by' : 'Rédigé par' ?> <strong><?= e($article['auteur'] ?? 'AgriGreen') ?></strong></span>
        <span aria-hidden="true">·</span>
        <span><?= $en ? 'Published on' : 'Publié le' ?> <?= e($dateFormatted) ?></span>
        <span aria-hidden="true">·</span>
        <span><?= $readMinutes ?> <?= $en ? 'min read' : 'min de lecture' ?></span>
        <span aria-hidden="true">·</span>
        <span><?= $views ?> <?= $en ? ($views <= 1 ? 'view' : 'views') : ($views <= 1 ? 'consultation' : 'consultations') ?></span>
      </div>
    </header>

    <figure class="ce-detail-cover">
      <img src="<?= e($imgSrc) ?>" alt="<?= e($article['titre']) ?>">
    </figure>

    <div class="ce-detail-content">
      <?= nl2br(e($article['contenu']), false) ?>
    </div>

    <footer class="ce-detail-footer">
      <a class="outline-btn" href="<?= e(route('conseils')) ?>">← <?= $en ? 'Back to ecological guides' : 'Retour aux conseils écologiques' ?></a>
      <span class="fine"><?= $en ? 'AgriGreen · Agroecological knowledge for Tunisia' : 'AgriGreen · Savoirs agroécologiques pour la Tunisie' ?></span>
    </footer>
  </article>

  <?php if ($related): ?>
    <section class="sheet">
      <div class="section-heading">
        <div>
          <h2 class="section-title"><?= $en ? 'In the same topic' : 'Dans la même thématique' ?></h2>
          <p class="subtitle"><?= $en ? 'Other guides published in ' . e($catName) : 'Autres conseils publiés dans la catégorie ' . e($catName) ?></p>
        </div>
      </div>
      <div class="three-grid ce-public-grid">
        <?php foreach ($related as $rel):
          $relId = (int) $rel['id'];
          $relCat = (string) ($rel['categorie_nom'] ?? $rel['categorie'] ?? $catName);
          $relImg = ArticleImage::coverForArticle($rel);
          $relContent = trim((string) ($rel['contenu'] ?? ''));
          $relExcerpt = mb_strlen($relContent, 'UTF-8') > 100
              ? mb_substr($relContent, 0, 100, 'UTF-8') . '…'
              : $relContent;
          $relUrl = route('conseil') . '&id=' . $relId;
        ?>
          <article class="mini-item card-article ce-article-card">
            <a class="ce-card-media" href="<?= e($relUrl) ?>">
              <img src="<?= e($relImg) ?>" alt="<?= e($rel['titre']) ?>" loading="lazy">
            </a>
            <div class="ce-card-body">
              <span class="tag"><?= e($relCat) ?></span>
              <h3 class="ce-card-title"><a href="<?= e($relUrl) ?>"><?= e($rel['titre']) ?></a></h3>
              <p class="ce-card-excerpt"><?= e($relExcerpt) ?></p>
            </div>
            <div class="ce-card-footer">
              <a class="outline-btn ce-read-btn" href="<?= e($relUrl) ?>">Lire la suite →</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
<?php endif; ?>
