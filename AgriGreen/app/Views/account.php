<!doctype html>
<html lang="<?= e(currentLang()) ?>"><head><?php require __DIR__ . '/workspace/head.php'; ?></head>
<body class="workspace ag-auth-page" id="haut" data-module-page="<?= e($page) ?>">
<?php require __DIR__ . '/front/includes/stitch/ambient.php'; ?>
<header class="space-bar"><div class="space-bar-inner">
<?php $accountBrandHref = $account ? ($account['role'] === 'admin' ? route('admin') : (route('agriculteur') . '&mode=2d')) : route('accueil'); ?>
<a class="space-brand" href="<?= e($accountBrandHref) ?>">
  <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="" width="40" height="40">
  <span><strong>AgriGreen</strong><small>Agriculture durable en Tunisie</small></span>
</a>
<nav class="space-links" aria-label="Navigation du compte">
<?= renderLangPill() ?>
<?php if ($account): ?>
<a href="<?= route($account['role'] === 'admin' ? 'admin' : 'agriculteur') ?>">Tableau de bord</a>
<form method="post" action="<?= route('deconnexion') ?>"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><button class="outline-btn">Déconnexion</button></form>
<?php else: ?><a href="<?= route('accueil') ?>">Accueil</a><?php endif; ?>
</nav></div></header>
<?php
$authEn = function_exists('currentLang') && currentLang() === 'en';
$authEyebrow = $page === 'connexion'
    ? ($authEn ? 'AgriGreen · Member Area' : 'AgriGreen · Espace Membre')
    : ($page === 'inscription'
        ? ($authEn ? 'AgriGreen · New Farmer Account' : 'AgriGreen · Nouveau Compte Agriculteur')
        : ($authEn ? 'Administration · User Accounts' : 'Administration · Comptes Utilisateurs'));
$authSub = $page === 'connexion'
    ? ($authEn ? 'Sign in securely to access your 2D dashboard, interactive 3D farm, and all 9 agricultural modules.' : 'Connectez-vous en toute sécurité pour accéder à votre tableau de bord 2D, votre ferme 3D et vos 9 modules agricoles.')
    : ($page === 'inscription'
        ? ($authEn ? 'Create your free AgriGreen account in seconds to manage your plots, irrigation, livestock, equipment, and finances.' : 'Créez votre compte AgriGreen en quelques secondes pour gérer vos parcelles, l’irrigation, l’élevage, le matériel et vos finances.')
        : ($authEn ? 'Create, edit, or manage AgriGreen farmer and administrator accounts.' : 'Créez, modifiez ou gérez les comptes agriculteurs et administrateurs d’AgriGreen.'));
?>
<main class="space-main" id="contenu"><section class="hero ag-mod-hero"><div class="eyebrow"><?= e($authEyebrow) ?></div><h1><?= e($title) ?></h1><p><?= e($authSub) ?></p></section>
<?php if ($error): ?><p role="alert" class="sheet ag-flash-banner ag-flash-banner--error"><?= e($error) ?></p><?php endif; ?>
<?php if ($notice): ?><p role="status" class="sheet ag-flash-banner ag-flash-banner--notice"><?= e($notice) ?></p><?php endif; ?>
<?php
$form = static function (array $row = []) use ($page, $error): void {
    $login = $page === 'connexion';
    $management = $page === 'admin-utilisateurs';
    $edit = isset($row['id']);
    $action = $edit ? 'update' : 'create';
    if ($error && (!$management || (($_POST['action'] ?? '') === $action && ($_POST['id'] ?? '') === (string) ($row['id'] ?? '')))) {
        foreach (['name', 'email', 'role'] as $key) {
            if (is_string($_POST[$key] ?? null)) {
                $row[$key] = $_POST[$key];
            }
        }
    }
?>
<form method="post" class="sheet" data-validation-kind="<?= $login ? 'login' : 'account' ?>">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<?php if ($management): ?>
<input type="hidden" name="action" value="<?= $action ?>">
<?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><?php endif; ?>
<?php endif; ?>
<div class="form-grid">
<?php if (!$login): ?><label class="form-control">Identifiant (lettres, chiffres, tiret, tiret bas ou espace simple)<input name="name" minlength="3" maxlength="50" pattern="[a-zA-Z0-9_\-]+( [a-zA-Z0-9_\-]+)*" required value="<?= e($row['name'] ?? '') ?>"></label><?php endif; ?>
<label class="form-control">Adresse e-mail<input type="email" autocomplete="username" name="email" required maxlength="150" value="<?= e($row['email'] ?? '') ?>"></label>
<label class="form-control"><?= $edit ? 'Nouveau mot de passe (facultatif)' : 'Mot de passe' ?>
<input type="password" name="password" autocomplete="<?= $login ? 'current-password' : 'new-password' ?>" <?= $login ? '' : 'minlength="8" data-pw-strength' ?> <?= $edit ? '' : 'required' ?>>
<?php if ($page === 'inscription'): ?>
<span class="ag-pw-meter" data-pw-meter hidden aria-live="polite">
  <span class="ag-pw-bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
  <span class="ag-pw-label" data-pw-label></span>
</span>
<?php endif; ?>
</label>
<?php if ($page === 'inscription'): ?><label class="form-control">Confirmer le mot de passe<input type="password" name="password_confirm" autocomplete="new-password" minlength="8" required></label><?php endif; ?>
<?php if ($management): ?><label class="form-control">Rôle<select name="role" required>
<option value="user">Agriculteur</option><option value="admin" <?= ($row['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Administrateur</option>
</select></label><?php endif; ?></div>
<?php if ($page === 'inscription'): ?>
<div class="ag-terms-box">
  <label class="ag-terms-check">
    <input type="checkbox" name="accept_terms" value="1" required <?= !empty($_POST['accept_terms']) ? 'checked' : '' ?>>
    <span>J’accepte les conditions d’utilisation, les mentions légales (conformes aux lois tunisiennes et internationales) et la politique de confidentialité (mes données restent privées et ne sont jamais partagées avec des tiers).</span>
  </label>
</div>
<?php endif; ?>
<button class="primary-btn"><?= $login ? 'Se connecter' : ($edit ? 'Enregistrer' : 'Créer le compte') ?></button>
</form>
<?php }; ?>
<?php if ($admin): ?>
<section class="sheet"><h2>Ajouter un utilisateur</h2><?php $form(); ?></section>
<section class="sheet"><h2>Utilisateurs (<?= count($accounts) ?>)</h2>
<?php foreach ($accounts as $row): ?>
<article class="sheet"><h3><?= e($row['name']) ?></h3><p><?= e($row['email']) ?> · <?= $row['role'] === 'admin' ? 'Administrateur' : 'Agriculteur' ?></p>
<details <?= $error && ($_POST['id'] ?? '') === (string) $row['id'] ? 'open' : '' ?>><summary>Modifier</summary><?php $form($row); ?></details>
<?php if ((int) $row['id'] !== (int) $account['id']): ?><details><summary>Supprimer ce compte</summary><form method="post">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
<button class="danger-btn" name="action" value="delete">Confirmer la suppression</button></form></details><?php endif; ?>
</article><?php endforeach; ?></section>
<?php else: $form(); ?>
<div class="ag-account-alt-row">
  <a class="outline-btn" href="<?= route($page === 'connexion' ? 'inscription' : 'connexion') ?>"><?= $page === 'connexion' ? 'Créer un compte agriculteur' : 'J’ai déjà un compte' ?></a>
  <?php if ($page === 'connexion'): ?>
  <details class="ag-forgot-box">
    <summary class="ag-forgot-toggle">Mot de passe oublié ?</summary>
    <form method="post" class="sheet ag-forgot-form" data-validation-kind="forgot">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="forgot_password">
      <p class="ag-forgot-hint">Saisissez l’adresse e-mail de votre compte : une demande sera transmise immédiatement aux administrateurs AgriGreen pour réinitialiser votre accès.</p>
      <div class="ag-forgot-row">
        <label class="form-control">Adresse e-mail du compte<input type="email" name="email" required maxlength="150" autocomplete="email" placeholder="exemple@domaine.tn"></label>
        <button type="submit" class="primary-btn">Demander une réinitialisation</button>
      </div>
    </form>
  </details>
  <?php endif; ?>
</div>
<?php endif; ?></main>
<footer class="space-footer">
  <a href="<?= route('accueil') ?>">AgriGreen <span>· Tunisie</span></a>
  <span class="team-credit-pill"><span>Conçu par</span><img class="inovara-logo-light" src="public/img/inovara-team-logo.png" alt="Équipe INOVARA" width="39" height="50" loading="lazy"><img class="inovara-logo-dark" src="public/img/inovara-team-logo-dark.png" alt="Équipe INOVARA" width="39" height="50" loading="lazy"></span>
  <a href="<?= route('accueil') ?>">Accueil public</a>
</footer>
<script src="<?= e(asset('public/js/validation-rules.js')) ?>" defer></script><script src="<?= e(asset('public/js/form-validation.js')) ?>" defer></script><script src="<?= e(asset('public/js/password-toggle.js')) ?>" defer></script><script src="<?= e(asset('public/js/custom-select.js')) ?>" defer></script><script src="<?= e(asset('public/js/pro-ux.js')) ?>" defer></script><?php if (function_exists('currentLang') && currentLang() === 'en'): ?><script src="<?= e(asset('public/js/i18n-en.js')) ?>" defer></script><?php endif; ?>
</body></html>
