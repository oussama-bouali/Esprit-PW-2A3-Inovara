<?php
$threads = $data['threads'] ?? [];
$activeThread = $data['activeThread'] ?? null;
$selectedUserId = (int) ($data['selectedUserId'] ?? 0);
$messages = $data['messages'] ?? [];
$notice = (string) ($data['notice'] ?? '');
$error = (string) ($data['error'] ?? '');
?>
<section class="hero">
  <span class="eyebrow">Support agriculteurs</span>
  <h1>Messagerie &amp; questions des utilisateurs</h1>
  <p>Consultez les questions envoyées depuis le bouton d’aide et répondez directement aux agriculteurs (ils reçoivent une alerte sur leur cloche).</p>
</section>

<?php if ($notice !== ''): ?>
  <p role="status" class="sheet" style="padding:14px 18px;border-left:4px solid #059669;"><?= e($notice) ?></p>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <p role="alert" class="sheet" style="padding:14px 18px;border-left:4px solid #c81e1e;"><?= e($error) ?></p>
<?php endif; ?>

<section class="ag-adm-support-grid">
  <aside class="sheet ag-adm-support-list">
    <div class="ag-adm-support-head">
      <h2>Conversations (<?= count($threads) ?>)</h2>
    </div>
    <?php if (empty($threads)): ?>
      <p class="ag-adm-support-empty">Aucune question reçue pour le moment.</p>
    <?php else: ?>
      <div class="ag-adm-thread-items">
        <?php foreach ($threads as $t):
          $uid = (int) $t['user_id'];
          $unread = (int) ($t['unread_count'] ?? 0);
          $active = $uid === $selectedUserId;
        ?>
          <a class="ag-adm-thread-item <?= $active ? 'is-active' : '' ?>" href="<?= e(route('admin-support') . '&user=' . $uid) ?>">
            <div class="ag-adm-thread-top">
              <strong><?= e($t['username']) ?></strong>
              <?php if ($unread > 0): ?>
                <span class="ag-adm-thread-badge"><?= $unread ?></span>
              <?php endif; ?>
            </div>
            <small><?= e($t['email']) ?></small>
            <p><?= e(mb_strimwidth((string) ($t['last_message'] ?? ''), 0, 88, '…')) ?></p>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </aside>

  <div class="sheet ag-adm-support-chat">
    <?php if (!$activeThread): ?>
      <p class="ag-adm-support-empty">Sélectionnez une conversation à gauche pour lire et répondre.</p>
    <?php else: ?>
      <div class="ag-adm-support-head">
        <div>
          <h2><?= e($activeThread['username']) ?></h2>
          <small><?= e($activeThread['email']) ?></small>
        </div>
      </div>

      <div class="ag-adm-support-messages">
        <?php foreach ($messages as $m):
          $isAdminMsg = ($m['sender_role'] ?? '') === 'admin';
        ?>
          <article class="ag-adm-msg <?= $isAdminMsg ? 'is-admin' : 'is-user' ?>">
            <header>
              <strong><?= e($isAdminMsg ? (($m['sender_name'] ?: 'Admin') . ' (Admin)') : ($m['sender_name'] ?: $activeThread['username'])) ?></strong>
              <time><?= e((string) $m['created_at']) ?></time>
            </header>
            <?php if (!empty($m['subject'])): ?>
              <div class="ag-adm-msg-subject"><?= e($m['subject']) ?></div>
            <?php endif; ?>
            <p><?= nl2br(e((string) $m['message'])) ?></p>
          </article>
        <?php endforeach; ?>
      </div>

      <form method="post" class="ag-adm-support-form">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="reply">
        <input type="hidden" name="user_id" value="<?= $selectedUserId ?>">
        <label class="form-control">
          <span>Répondre à <?= e($activeThread['username']) ?></span>
          <textarea name="message" rows="3" required maxlength="2000" placeholder="Écrivez votre réponse ici…"></textarea>
        </label>
        <button type="submit" class="primary-btn">Envoyer la réponse</button>
      </form>
    <?php endif; ?>
  </div>
</section>
