<?php
/** Front Office — Forum d'Entraide Agricole : poser une question, répondre, valider une solution et respecter le règlement. */
$d = $context['data'];
$topics = $d['topics'] ?? [];
$kpis = $d['kpis'] ?? [];
$myKpis = $d['my_kpis'] ?? [];
$filters = $d['filters'] ?? ['q' => '', 'categorie' => '', 'statut' => '', 'sort' => 'newest'];
$categories = $d['categories'] ?? ForumModel::CATEGORIES;
$userId = (int) ($d['user_id'] ?? 0);
$csrf = $context['csrf'] ?? '';
$hasFilters = ($filters['q'] !== '' || $filters['categorie'] !== '' || $filters['statut'] !== '' || $filters['sort'] !== 'newest');
?>
<div class="frm-page">
  <section class="hero" data-hero="forum">
    <div class="eyebrow">Espace communautaire › Forum d’entraide</div>
    <h1>Forum d’entraide agricole</h1>
    <p>Posez vos questions sur les cultures, les maladies des plantes ou des animaux, l'irrigation et le matériel, et profitez de l'expérience de la communauté agricole tunisienne.</p>
    <div class="ag-export-bar">
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a class="primary-btn" href="#poser-question">+ Poser une question</a>
        <a class="outline-btn" href="#discussions-forum">Discussions (<?= count($topics) ?>)</a>
      </div>
      <?php
        $exportXlsxUrl = route('forum') . '&export=xlsx';
        require __DIR__ . '/../../partials/export-buttons.php';
      ?>
    </div>
  </section>

  <?php if (!empty($context['error'])): ?>
    <section class="sheet" role="alert" style="border-left:4px solid #b91c1c;color:#991b1b;font-weight:600"><?= e($context['error']) ?></section>
  <?php endif; ?>
  <?php if (!empty($context['notice'])): ?>
    <section class="sheet" role="status" style="border-left:4px solid #006c49;color:#133320;font-weight:600"><?= e($context['notice']) ?></section>
  <?php endif; ?>

  <!-- KPIs Forum -->
  <section class="ag-kpi-strip" aria-label="Indicateurs Forum agricole">
    <article class="ag-kpi-card">
      <span class="ag-kpi-label">Questions publiées</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['total_topics'] ?? 0) ?></strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['open_topics'] ?? 0) ?> ouverte(s) · <?= (int) ($kpis['resolved_topics'] ?? 0) ?> résolue(s)</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--forest">
      <span class="ag-kpi-label">Réponses partagées</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['total_replies'] ?? 0) ?></strong>
      <span class="ag-kpi-sub">Entraide entre agriculteurs</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--gold">
      <span class="ag-kpi-label">Mes contributions</span>
      <strong class="ag-kpi-val"><?= (int) ($myKpis['total_topics'] ?? 0) + (int) ($myKpis['total_replies'] ?? 0) ?></strong>
      <span class="ag-kpi-sub"><?= (int) ($myKpis['total_topics'] ?? 0) ?> question(s) · <?= (int) ($myKpis['total_replies'] ?? 0) ?> réponse(s)</span>
    </article>
  </section>

  <!-- Poser une question (avec modale d'avertissement obligatoire) -->
  <section class="sheet" id="poser-question">
    <h2 class="section-title">Poser une question à la communauté</h2>
    <p>Décrivez votre problème (culture, maladie animale ou végétale, irrigation, matériel…) pour obtenir des conseils concrets. Un rappel du règlement s'affiche avant la publication.</p>
    <form method="post" action="<?= e(route('forum')) ?>" data-frm-post-form>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="create_topic">
      <div class="form-grid">
        <label class="form-control">
          <span>Titre de votre question *</span>
          <input name="titre" minlength="5" maxlength="160" required placeholder="Ex. Symptômes langue bleue chez mes brebis : quelles mesures ?">
        </label>
        <label class="form-control">
          <span>Catégorie agricole *</span>
          <select name="categorie" required>
            <option value="">Choisir une catégorie</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <label class="form-control" style="margin-top:12px">
        <span>Détails de votre question *</span>
        <textarea name="contenu" rows="4" minlength="10" maxlength="3000" required placeholder="Indiquez votre région, l'espèce ou la culture concernée, les symptômes observés et ce que vous avez déjà essayé…"></textarea>
      </label>
      <label class="frm-accept-check" style="margin-top:12px">
        <input type="checkbox" name="accept_rules" value="1" required>
        <span>J’accepte le règlement du Forum agricole (sujets 100 % agricoles, respect mutuel, aucune publicité ni contenu hors-sujet).</span>
      </label>
      <div class="form-foot" style="margin-top:14px">
        <button type="submit" class="primary-btn">Publier ma question</button>
      </div>
    </form>
  </section>

  <!-- Discussions communautaires + Recherche & filtres unifiés -->
  <section class="sheet" id="discussions-forum" aria-label="Discussions de la communauté">
    <h2 class="section-title">Discussions de la communauté (<?= count($topics) ?>)</h2>
    <div class="frm-filter-box">
      <form method="get" action="index.php" class="frm-filter-grid">
        <input type="hidden" name="page" value="forum">
        <label class="form-control">
          <span>Mot-clé</span>
          <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Olivier, mildiou, brebis, goutte-à-goutte…">
        </label>
        <label class="form-control">
          <span>Catégorie</span>
          <select name="categorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= e($cat) ?>" <?= $filters['categorie'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control">
          <span>Statut</span>
          <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (ForumModel::STATUTS as $st): ?>
              <option value="<?= e($st) ?>" <?= $filters['statut'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-control">
          <span>Trier par</span>
          <select name="sort">
            <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Plus récentes</option>
            <option value="active" <?= $filters['sort'] === 'active' ? 'selected' : '' ?>>Plus de réponses</option>
            <option value="unanswered" <?= $filters['sort'] === 'unanswered' ? 'selected' : '' ?>>Sans réponse d'abord</option>
          </select>
        </label>
        <div style="display:flex;gap:8px;align-items:center">
          <button type="submit" class="primary-btn">Filtrer</button>
          <?php if ($hasFilters): ?>
            <a class="outline-btn" href="<?= e(route('forum')) ?>#discussions-forum">Réinitialiser</a>
          <?php endif; ?>
        </div>
      </form>
      <div class="frm-cat-pills">
        <a class="frm-cat-pill <?= $filters['categorie'] === '' ? 'is-active' : '' ?>" href="<?= e(route('forum')) ?>#discussions-forum">Toutes</a>
        <?php foreach ($categories as $cat): ?>
          <a class="frm-cat-pill <?= $filters['categorie'] === $cat ? 'is-active' : '' ?>" href="<?= e(route('forum') . '&categorie=' . rawurlencode($cat)) ?>#discussions-forum"><?= e($cat) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if (!$topics): ?>
      <p>Aucune question publiée pour le moment. Soyez le premier à demander conseil à la communauté !</p>
    <?php else: ?>
      <div class="frm-thread-list">
        <?php foreach ($topics as $t):
          $isResolved = ($t['statut'] ?? '') === 'Résolu';
          $isMine = (int) $t['user_id'] === $userId;
          $bestId = (int) ($t['best_reply_id'] ?? 0);
        ?>
        <article class="frm-thread <?= $isResolved ? 'frm-thread--resolved' : '' ?>" id="sujet-<?= (int) $t['id'] ?>">
          <div class="frm-thread-head">
            <div class="frm-thread-badges">
              <span class="frm-cat-badge"><?= e((string) $t['categorie']) ?></span>
              <span class="frm-status-badge <?= $isResolved ? 'frm-status--resolved' : 'frm-status--open' ?>">
                <?= $isResolved ? '✓ Résolu' : 'Ouvert' ?>
              </span>
            </div>
            <?php if ($isMine): ?>
              <form method="post" action="<?= e(route('forum')) ?>" data-confirm-delete>
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="delete_topic">
                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <button type="submit" class="danger-btn" style="padding:5px 11px;font-size:12px">Supprimer</button>
              </form>
            <?php endif; ?>
          </div>

          <h3><?= e((string) $t['titre']) ?></h3>
          <div class="frm-thread-meta">
            <span>👤 <?= e((string) $t['auteur']) ?></span>
            <span>📅 <?= e(substr((string) $t['created_at'], 0, 16)) ?></span>
            <span>💬 <?= (int) $t['nb_reponses'] ?> réponse(s)</span>
          </div>
          <p class="frm-thread-body"><?= e((string) $t['contenu']) ?></p>

          <!-- Réponses -->
          <div class="frm-replies">
            <?php if (empty($t['reponses'])): ?>
              <small style="color:#5c7063">Aucune réponse pour l'instant — partagez votre conseil ci-dessous.</small>
            <?php else: ?>
              <?php foreach ($t['reponses'] as $rep):
                $isBest = $bestId > 0 && $bestId === (int) $rep['id'];
                $isMyRep = (int) $rep['user_id'] === $userId;
              ?>
                <div class="frm-reply-card <?= $isBest ? 'frm-reply-card--best' : '' ?>">
                  <div class="frm-reply-head">
                    <span><strong>👤 <?= e((string) $rep['auteur']) ?></strong> · <?= e(substr((string) $rep['created_at'], 0, 16)) ?></span>
                    <?php if ($isBest): ?><span class="frm-best-pill">✓ Meilleure réponse</span><?php endif; ?>
                  </div>
                  <p class="frm-reply-body"><?= e((string) $rep['contenu']) ?></p>
                  <div class="frm-reply-actions">
                    <?php if ($isMine && !$isBest): ?>
                      <form method="post" action="<?= e(route('forum')) ?>">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="mark_best">
                        <input type="hidden" name="sujet_id" value="<?= (int) $t['id'] ?>">
                        <input type="hidden" name="reply_id" value="<?= (int) $rep['id'] ?>">
                        <button type="submit" class="outline-btn" style="padding:5px 10px;font-size:12px">✓ Marquer comme solution</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($isMyRep): ?>
                      <form method="post" action="<?= e(route('forum')) ?>" data-confirm-delete>
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="delete_reply">
                        <input type="hidden" name="reply_id" value="<?= (int) $rep['id'] ?>">
                        <button type="submit" class="danger-btn" style="padding:5px 10px;font-size:12px">Supprimer</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>

            <form method="post" action="<?= e(route('forum')) ?>" class="frm-reply-form">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="reply">
              <input type="hidden" name="sujet_id" value="<?= (int) $t['id'] ?>">
              <label class="form-control">
                <span>Répondre à cette question</span>
                <textarea name="contenu" rows="2" minlength="3" maxlength="2500" required placeholder="Partagez votre expérience ou votre conseil agricole…"></textarea>
              </label>
              <div><button type="submit" class="primary-btn" style="padding:8px 16px;font-size:13px">Envoyer ma réponse</button></div>
            </form>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

<!-- Modale d'avertissement obligatoire avant publication sur le Forum -->
<div class="frm-modal-backdrop" data-frm-rules-modal hidden role="dialog" aria-modal="true" aria-labelledby="frm-rules-title">
  <div class="frm-modal">
    <div class="frm-modal-head">
      <div class="frm-modal-badge" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>
      </div>
      <div>
        <h2 id="frm-rules-title">Avertissement — Règlement du Forum agricole</h2>
        <p>Veuillez lire et accepter ces règles avant de publier votre question.</p>
      </div>
    </div>
    <ul class="frm-rules-list">
      <li><strong>Sujets exclusivement agricoles :</strong> seules les questions et discussions liées à l'agriculture, l'élevage, l'irrigation, la santé des cultures/animaux et le matériel agricole sont autorisées.</li>
      <li><strong>Contenus strictement interdits :</strong> toute publication à caractère politique, religieux, offensant, haineux, publicitaire abusif ou hors sujet est formellement proscrite.</li>
      <li><strong>Modération stricte :</strong> tout non-respect de cette charte entraînera la suppression immédiate du message et pourra être sanctionné par le <strong>bannissement ou la suppression définitive de votre compte</strong> par un administrateur.</li>
    </ul>
    <label class="frm-accept-check">
      <input type="checkbox" data-frm-rules-check>
      <span>J'ai lu le règlement et je certifie que ma publication est strictement agricole et respectueuse.</span>
    </label>
    <div class="frm-modal-actions">
      <button type="button" class="outline-btn" data-frm-rules-cancel>Annuler</button>
      <button type="button" class="primary-btn" data-frm-rules-confirm disabled>Confirmer et publier</button>
    </div>
  </div>
</div>
