<?php
/** Vue Back Office de gestion des utilisateurs, intégrée dans le template Admin. */
$accounts = $context['data']['accounts'] ?? [];
$current = $context['data']['account'] ?? null;
$error = $context['error'] ?? '';
$notice = $context['notice'] ?? '';
$csrf = $_SESSION['csrf'] ?? '';

$userForm = static function (array $row = []) use ($error, $csrf): void {
    $edit = isset($row['id']);
    $action = $edit ? 'update' : 'create';
    if ($error && (($_POST['action'] ?? '') === $action && ($_POST['id'] ?? '') === (string) ($row['id'] ?? ''))) {
        foreach (['name', 'email', 'role'] as $key) {
            if (is_string($_POST[$key] ?? null)) {
                $row[$key] = $_POST[$key];
            }
        }
    }
    ?>
    <form method="post" action="<?= e(route('admin-utilisateurs')) ?>" data-validation-kind="account">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="<?= e($action) ?>">
      <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><?php endif; ?>
      <div class="form-grid">
        <label class="form-control">
          <span>Identifiant (3–50 caractères)</span>
          <input name="name" minlength="3" maxlength="50" pattern="[a-zA-Z0-9_\-]{3,50}" required value="<?= e((string) ($row['name'] ?? '')) ?>">
        </label>
        <label class="form-control">
          <span>Adresse e-mail</span>
          <input type="email" autocomplete="username" name="email" required maxlength="150" value="<?= e((string) ($row['email'] ?? '')) ?>">
        </label>
        <label class="form-control">
          <span><?= $edit ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe' ?></span>
          <input type="password" name="password" autocomplete="new-password" <?= $edit ? '' : 'minlength="8" required' ?>>
        </label>
        <label class="form-control">
          <span>Rôle</span>
          <select name="role" required>
            <option value="user" <?= ($row['role'] ?? 'user') !== 'admin' ? 'selected' : '' ?>>Agriculteur</option>
            <option value="admin" <?= ($row['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrateur</option>
          </select>
        </label>
      </div>
      <div class="form-foot">
        <button type="submit" class="primary-btn"><?= $edit ? 'Enregistrer les modifications' : 'Créer le compte' ?></button>
      </div>
    </form>
    <?php
};
?>
<?php
$adminsCount = count(array_filter($accounts, static fn(array $r): bool => ($r['role'] ?? '') === 'admin'));
$farmersCount = count($accounts) - $adminsCount;
?>
<section class="hero">
  <div class="eyebrow">Administration › Comptes &amp; rôles</div>
  <h1>Gestion des utilisateurs</h1>
  <p>Créez des comptes agriculteurs ou administrateurs, modifiez les rôles et supervisez les accès à la plateforme.</p>
</section>

<section class="adm-kpi-strip" aria-label="Répartition des comptes">
  <article class="kpi">
    <div>
      <strong><?= count($accounts) ?></strong>
      <span>Comptes enregistrés</span>
    </div>
  </article>
  <article class="kpi">
    <div>
      <strong><?= $farmersCount ?></strong>
      <span>Agriculteurs</span>
    </div>
  </article>
  <article class="kpi">
    <div>
      <strong><?= $adminsCount ?></strong>
      <span>Administrateurs</span>
    </div>
  </article>
</section>

<?php if ($error): ?>
  <section class="sheet adm-alert adm-alert--error" role="alert"><?= e($error) ?></section>
<?php endif; ?>
<?php if ($notice): ?>
  <section class="sheet adm-alert adm-alert--success" role="status"><?= e($notice) ?></section>
<?php endif; ?>

<section class="sheet">
  <h2 class="section-title">Ajouter un utilisateur</h2>
  <?php $userForm(); ?>
</section>

<section class="sheet" data-adm-user-list>
  <div class="adm-list-head">
    <h2 class="section-title">Utilisateurs enregistrés (<span data-adm-user-count><?= count($accounts) ?></span>)</h2>
    <?php if (count($accounts) > 1): ?>
    <div class="adm-list-filter">
      <label class="adm-sr-only" for="adm-user-search">Filtrer les utilisateurs</label>
      <input type="search" id="adm-user-search" class="adm-search-input" data-adm-user-search placeholder="Rechercher par identifiant, e-mail ou rôle…" autocomplete="off">
    </div>
    <?php endif; ?>
  </div>
  <?php if (!$accounts): ?>
    <p class="adm-empty-note">Aucun utilisateur enregistré.</p>
  <?php endif; ?>
  <?php foreach ($accounts as $row):
    $isAdminRow = ($row['role'] ?? '') === 'admin';
    $rowInitials = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', (string) ($row['name'] ?? '')) ?: 'US', 0, 2));
    $searchBlob = strtolower((string) ($row['name'] ?? '') . ' ' . (string) ($row['email'] ?? '') . ' ' . ($isAdminRow ? 'administrateur admin' : 'agriculteur user'));
  ?>
    <details class="mini-item adm-user-item" data-adm-user-row data-search="<?= e($searchBlob) ?>" <?= $error && ($_POST['id'] ?? '') === (string) $row['id'] ? 'open' : '' ?>>
      <summary class="adm-user-summary">
        <span class="adm-user-summary-left">
          <span class="adm-mini-avatar <?= $isAdminRow ? 'adm-mini-avatar--gold' : '' ?>" aria-hidden="true"><?= e($rowInitials) ?></span>
          <span>
            <strong>#<?= (int) $row['id'] ?> — <?= e((string) $row['name']) ?></strong>
            <span class="adm-user-email"><?= e((string) $row['email']) ?></span>
          </span>
        </span>
        <span style="display:flex;gap:6px;align-items:center">
          <?php if (!empty($row['is_banned'])): ?>
            <span class="adm-badge" style="background:#fee2e2;color:#991b1b">Banni</span>
          <?php endif; ?>
          <span class="adm-badge <?= $isAdminRow ? 'adm-badge--gold' : 'adm-badge--emerald' ?>">
            <?= $isAdminRow ? 'Administrateur' : 'Agriculteur' ?>
          </span>
        </span>
      </summary>
      <div class="adm-user-body">
        <?php $userForm($row); ?>
        <?php if ($current && (int) $row['id'] !== (int) $current['id']): ?>
          <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;margin-top:10px">
            <?php if (!$isAdminRow): ?>
              <form method="post" action="<?= e(route('admin-utilisateurs')) ?>">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                <?php if (!empty($row['is_banned'])): ?>
                  <input type="hidden" name="action" value="unban">
                  <button type="submit" class="outline-btn">Débannir ce compte</button>
                <?php else: ?>
                  <input type="hidden" name="action" value="ban">
                  <button type="submit" class="danger-btn">Bannir ce compte</button>
                <?php endif; ?>
              </form>
            <?php endif; ?>
            <form method="post" action="<?= e(route('admin-utilisateurs')) ?>" data-confirm-delete class="adm-delete-row" style="margin:0">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
              <button type="submit" class="danger-btn">Supprimer ce compte</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>
  <p class="adm-empty-note" data-adm-user-empty hidden>Aucun utilisateur ne correspond à cette recherche.</p>
</section>
