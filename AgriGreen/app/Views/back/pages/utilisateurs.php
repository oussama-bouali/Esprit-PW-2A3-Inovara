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
<section class="hero">
  <div class="eyebrow">Administration › Comptes &amp; rôles</div>
  <h1>Gestion des utilisateurs</h1>
  <p>Créez des comptes agriculteurs ou administrateurs, modifiez les rôles et supervisez les accès à la plateforme.</p>
</section>

<?php if ($error): ?>
  <section class="sheet" role="alert" style="color:#a91b1b"><?= e($error) ?></section>
<?php endif; ?>
<?php if ($notice): ?>
  <section class="sheet" role="status" style="color:#00875a"><?= e($notice) ?></section>
<?php endif; ?>

<section class="sheet">
  <h2 class="section-title">Ajouter un utilisateur</h2>
  <?php $userForm(); ?>
</section>

<section class="sheet">
  <h2 class="section-title">Utilisateurs enregistrés (<?= count($accounts) ?>)</h2>
  <?php if (!$accounts): ?>
    <p>Aucun utilisateur enregistré.</p>
  <?php endif; ?>
  <?php foreach ($accounts as $row): ?>
    <details class="mini-item" style="margin:12px 0" <?= $error && ($_POST['id'] ?? '') === (string) $row['id'] ? 'open' : '' ?>>
      <summary>
        <strong>#<?= (int) $row['id'] ?> — <?= e((string) $row['name']) ?></strong>
        · <?= e((string) $row['email']) ?>
        · <strong><?= $row['role'] === 'admin' ? 'Administrateur' : 'Agriculteur' ?></strong>
      </summary>
      <div style="margin-top:14px">
        <?php $userForm($row); ?>
        <?php if ($current && (int) $row['id'] !== (int) $current['id']): ?>
          <form method="post" action="<?= e(route('admin-utilisateurs')) ?>" data-confirm-delete style="margin-top:10px">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <button type="submit" class="danger-btn">Supprimer ce compte</button>
          </form>
        <?php endif; ?>
      </div>
    </details>
  <?php endforeach; ?>
</section>
