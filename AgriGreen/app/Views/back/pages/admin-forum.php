<?php
/** Back Office — Modération Forum Agricole : supprimer sujets/réponses, bannir/débannir ou supprimer des utilisateurs. */
$d = $context['data'];
$topics = $d['topics'] ?? [];
$kpis = $d['kpis'] ?? [];
$bannedUsers = $d['banned_users'] ?? [];
$filters = $d['filters'] ?? ['q' => '', 'categorie' => '', 'statut' => '', 'sort' => 'newest'];
$categories = $d['categories'] ?? ForumModel::CATEGORIES;
$csrf = $context['csrf'] ?? '';
$hasFilters = ($filters['q'] !== '' || $filters['categorie'] !== '' || $filters['statut'] !== '');
?>
<div class="frm-page">
  <section class="hero" data-hero="forum">
    <div class="eyebrow">Administration › Modération Forum</div>
    <h1>Modération du Forum agricole</h1>
    <p>Supervisez les questions et réponses publiées, supprimez tout contenu non agricole ou inapproprié, bannissez les comptes en infraction ou supprimez définitivement un utilisateur.</p>
    <div class="ag-export-bar">
      <a class="outline-btn" href="#admin-forum-bannis">Utilisateurs bannis (<?= count($bannedUsers) ?>)</a>
      <?php
        $exportXlsxUrl = route('admin-forum') . '&export=xlsx';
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

  <section class="ag-kpi-strip" aria-label="Indicateurs modération Forum">
    <article class="ag-kpi-card">
      <span class="ag-kpi-label">Questions publiées</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['total_topics'] ?? 0) ?></strong>
      <span class="ag-kpi-sub"><?= (int) ($kpis['open_topics'] ?? 0) ?> ouverte(s) · <?= (int) ($kpis['resolved_topics'] ?? 0) ?> résolue(s)</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--forest">
      <span class="ag-kpi-label">Réponses totales</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['total_replies'] ?? 0) ?></strong>
      <span class="ag-kpi-sub">Contributions communautaires</span>
    </article>
    <article class="ag-kpi-card ag-kpi-card--gold">
      <span class="ag-kpi-label">Utilisateurs bannis</span>
      <strong class="ag-kpi-val"><?= (int) ($kpis['banned_users'] ?? 0) ?></strong>
      <span class="ag-kpi-sub">Comptes suspendus</span>
    </article>
  </section>

  <!-- Modération des sujets & réponses + Filtres unifiés -->
  <section class="sheet">
    <h2 class="section-title">Tous les sujets du Forum (<?= count($topics) ?>)</h2>
    <div class="frm-filter-box">
      <form method="get" action="index.php" class="frm-filter-grid">
        <input type="hidden" name="page" value="admin-forum">
        <label class="form-control">
          <span>Recherche</span>
          <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Titre, contenu, auteur…">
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
        <div style="display:flex;gap:8px;align-items:center">
          <button type="submit" class="primary-btn">Filtrer</button>
          <?php if ($hasFilters): ?>
            <a class="outline-btn" href="<?= e(route('admin-forum')) ?>">Réinitialiser</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
    <?php if (!$topics): ?>
      <p>Aucun sujet publié sur le forum pour le moment.</p>
    <?php else: ?>
      <div class="frm-thread-list">
        <?php foreach ($topics as $t):
          $isResolved = ($t['statut'] ?? '') === 'Résolu';
          $isBanned = !empty($t['auteur_banni']);
        ?>
        <article class="frm-thread <?= $isResolved ? 'frm-thread--resolved' : '' ?>">
          <div class="frm-thread-head">
            <div class="frm-thread-badges">
              <span class="frm-cat-badge"><?= e((string) $t['categorie']) ?></span>
              <span class="frm-status-badge <?= $isResolved ? 'frm-status--resolved' : 'frm-status--open' ?>"><?= e((string) $t['statut']) ?></span>
              <?php if ($isBanned): ?><span class="frm-status-badge frm-status--banned">Auteur banni</span><?php endif; ?>
            </div>
            <small style="color:#51685a">#<?= (int) $t['id'] ?> · <?= e(substr((string) $t['created_at'], 0, 16)) ?></small>
          </div>

          <h3><?= e((string) $t['titre']) ?></h3>
          <div class="frm-thread-meta">
            <span>👤 <?= e((string) $t['auteur']) ?> (<?= e((string) $t['auteur_email']) ?>)</span>
            <span>💬 <?= (int) $t['nb_reponses'] ?> réponse(s)</span>
          </div>
          <p class="frm-thread-body"><?= e((string) $t['contenu']) ?></p>

          <!-- Actions de modération sur le sujet & l'auteur -->
          <div class="frm-admin-bar">
            <form method="post" action="<?= e(route('admin-forum')) ?>" data-confirm-delete>
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="admin_delete_topic">
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <button type="submit" class="danger-btn">Supprimer le sujet</button>
            </form>

            <?php if (!$isBanned): ?>
              <details class="mini-item" style="margin:0;padding:6px 12px">
                <summary style="font-size:12.5px;color:#991b1b;font-weight:700">Sanctionner / Bannir <?= e((string) $t['auteur']) ?></summary>
                <form method="post" action="<?= e(route('admin-forum')) ?>" style="margin-top:8px;display:flex;flex-direction:column;gap:8px">
                  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                  <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                  <input type="hidden" name="user_id" value="<?= (int) $t['user_id'] ?>">
                  <label class="form-control">
                    <span>Motif du bannissement</span>
                    <input name="ban_reason" maxlength="250" placeholder="Ex. Contenu politique / religieux / offensant interdit">
                  </label>
                  <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <button type="submit" name="action" value="admin_delete_topic_and_ban" class="frm-ban-btn">Supprimer le sujet &amp; Bannir</button>
                    <button type="submit" name="action" value="admin_ban" class="outline-btn">Bannir uniquement</button>
                  </div>
                </form>
              </details>
            <?php else: ?>
              <form method="post" action="<?= e(route('admin-forum')) ?>">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="admin_unban">
                <input type="hidden" name="user_id" value="<?= (int) $t['user_id'] ?>">
                <button type="submit" class="frm-unban-btn">Débannir <?= e((string) $t['auteur']) ?></button>
              </form>
            <?php endif; ?>

            <form method="post" action="<?= e(route('admin-forum')) ?>" data-confirm-delete>
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="admin_delete_user">
              <input type="hidden" name="user_id" value="<?= (int) $t['user_id'] ?>">
              <button type="submit" class="frm-deluser-btn">Supprimer l'utilisateur</button>
            </form>
          </div>

          <!-- Réponses modérables -->
          <?php if (!empty($t['reponses'])): ?>
            <div class="frm-replies">
              <?php foreach ($t['reponses'] as $rep): ?>
                <div class="frm-reply-card">
                  <div class="frm-reply-head">
                    <span><strong>👤 <?= e((string) $rep['auteur']) ?></strong> (<?= e((string) $rep['auteur_email']) ?>) · <?= e(substr((string) $rep['created_at'], 0, 16)) ?><?php if (!empty($rep['auteur_banni'])): ?> · <span class="frm-status-badge frm-status--banned">Banni</span><?php endif; ?></span>
                  </div>
                  <p class="frm-reply-body"><?= e((string) $rep['contenu']) ?></p>
                  <div class="frm-reply-actions">
                    <form method="post" action="<?= e(route('admin-forum')) ?>" data-confirm-delete>
                      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                      <input type="hidden" name="action" value="admin_delete_reply">
                      <input type="hidden" name="reply_id" value="<?= (int) $rep['id'] ?>">
                      <button type="submit" class="danger-btn" style="padding:5px 10px;font-size:12px">Supprimer la réponse</button>
                    </form>
                    <?php if (empty($rep['auteur_banni']) && ($rep['auteur_role'] ?? '') !== 'admin'): ?>
                      <form method="post" action="<?= e(route('admin-forum')) ?>">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="action" value="admin_delete_reply_and_ban">
                        <input type="hidden" name="reply_id" value="<?= (int) $rep['id'] ?>">
                        <input type="hidden" name="ban_reason" value="Non-respect du règlement du Forum agricole AgriGreen.">
                        <button type="submit" class="frm-ban-btn" style="padding:5px 10px;font-size:12px">Supprimer &amp; Bannir</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Utilisateurs bannis -->
  <section class="sheet" id="admin-forum-bannis">
    <h2 class="section-title">Utilisateurs bannis (<?= count($bannedUsers) ?>)</h2>
    <?php if (!$bannedUsers): ?>
      <p>Aucun utilisateur n'est actuellement banni.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>Utilisateur</th><th>E-mail</th><th>Motif</th><th>Date</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php foreach ($bannedUsers as $bu): ?>
              <tr>
                <td><strong><?= e((string) $bu['name']) ?></strong></td>
                <td><?= e((string) $bu['email']) ?></td>
                <td><?= e((string) ($bu['ban_reason'] ?: '—')) ?></td>
                <td><?= e((string) ($bu['banned_at'] ?: '—')) ?></td>
                <td style="display:flex;gap:8px;flex-wrap:wrap">
                  <form method="post" action="<?= e(route('admin-forum')) ?>">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="admin_unban">
                    <input type="hidden" name="user_id" value="<?= (int) $bu['id'] ?>">
                    <button type="submit" class="frm-unban-btn">Débannir</button>
                  </form>
                  <form method="post" action="<?= e(route('admin-forum')) ?>" data-confirm-delete>
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="admin_delete_user">
                    <input type="hidden" name="user_id" value="<?= (int) $bu['id'] ?>">
                    <button type="submit" class="frm-deluser-btn">Supprimer le compte</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
