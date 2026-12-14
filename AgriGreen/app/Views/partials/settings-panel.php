<?php
/** Panneau partagé Paramètres du compte (Front Office & Back Office). */
$acc = $context['data']['account'] ?? [];
$csrf = $context['csrf'] ?? '';
$pageRoute = $context['page'] ?? 'parametres';
$activeLang = $context['data']['lang'] ?? currentLang();
$avatarUrl = $context['data']['avatar_url'] ?? null;
$displayName = (string) ($acc['name'] ?? 'Utilisateur');
$displayEmail = (string) ($acc['email'] ?? '');
$roleLabel = ($acc['role'] ?? '') === 'admin' ? 'Administrateur' : 'Agriculteur';
$initials = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $displayName) ?: 'AG', 0, 2));
?>
<div class="stg-page">
  <section class="hero stg-hero">
    <div class="eyebrow"><?= ($acc['role'] ?? '') === 'admin' ? 'Administration › Paramètres' : 'Mon compte › Paramètres' ?></div>
    <h1>Paramètres du compte</h1>
    <p>Modifiez votre photo de profil, vos informations personnelles, votre mot de passe et la langue du site.</p>
  </section>

  <?php if (!empty($context['error'])): ?>
    <section class="stg-alert stg-alert--error" role="alert"><?= e($context['error']) ?></section>
  <?php endif; ?>
  <?php if (!empty($context['notice'])): ?>
    <section class="stg-alert stg-alert--notice" role="status"><?= e($context['notice']) ?></section>
  <?php endif; ?>

  <div class="stg-grid">
    <!-- 1. Photo de profil -->
    <section class="sheet stg-card">
      <div class="stg-card-head">
        <h2>Photo de profil</h2>
        <p>Personnalisez votre avatar affiché dans la barre supérieure.</p>
      </div>
      <div class="stg-avatar-box">
        <div class="stg-avatar-ring" data-avatar-preview-box>
          <?php if ($avatarUrl): ?>
            <img src="<?= e($avatarUrl) ?>" alt="Photo de profil" data-avatar-img>
          <?php else: ?>
            <span class="stg-avatar-initials" data-avatar-initials><?= e($initials) ?></span>
            <img src="" alt="Aperçu photo de profil" data-avatar-img hidden>
          <?php endif; ?>
        </div>
        <div class="stg-avatar-meta">
          <strong><?= e($displayName) ?></strong>
          <span><?= e($displayEmail) ?></span>
          <span class="stg-role-badge"><?= e($roleLabel) ?></span>
        </div>
      </div>

      <form method="post" action="<?= e(route($pageRoute)) ?>" enctype="multipart/form-data" data-avatar-form>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="avatar">
        <label class="stg-dropzone">
          <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required data-avatar-input>
          <span class="stg-dropzone-title">Choisir une nouvelle photo</span>
          <small>JPG, PNG ou WEBP · redimensionnée automatiquement</small>
          <span class="stg-file-name" data-avatar-filename></span>
        </label>
        <div class="stg-actions">
          <button type="submit" class="primary-btn">Enregistrer la photo</button>
        </div>
      </form>

      <?php if ($avatarUrl): ?>
      <form method="post" action="<?= e(route($pageRoute)) ?>" data-confirm-delete data-confirm-message="Supprimer votre photo de profil ?" style="margin-top:10px">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="remove_avatar">
        <button type="submit" class="danger-btn">Supprimer la photo</button>
      </form>
      <?php endif; ?>
    </section>

    <!-- 2. Langue de l'interface -->
    <section class="sheet stg-card">
      <div class="stg-card-head">
        <h2>Langue de l'interface</h2>
        <p>Choisissez la langue d'affichage d'AgriGreen. Le changement s'applique immédiatement à tout le site.</p>
      </div>
      <form method="post" action="<?= e(route($pageRoute)) ?>">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="language">
        <div class="stg-lang-grid">
          <label class="stg-lang-option <?= $activeLang === 'fr' ? 'is-selected' : '' ?>">
            <input type="radio" name="lang" value="fr" <?= $activeLang === 'fr' ? 'checked' : '' ?>>
            <span class="stg-lang-code">FR</span>
            <span>
              <strong>Français</strong>
              <small>Langue par défaut de la plateforme</small>
            </span>
          </label>
          <label class="stg-lang-option <?= $activeLang === 'en' ? 'is-selected' : '' ?>">
            <input type="radio" name="lang" value="en" <?= $activeLang === 'en' ? 'checked' : '' ?>>
            <span class="stg-lang-code">EN</span>
            <span>
              <strong>English</strong>
              <small>Full English interface across all modules</small>
            </span>
          </label>
        </div>
        <div class="stg-actions">
          <button type="submit" class="primary-btn">Appliquer la langue</button>
        </div>
      </form>
    </section>

    <!-- 3. Informations personnelles -->
    <section class="sheet stg-card">
      <div class="stg-card-head">
        <h2>Informations du profil</h2>
        <p>Mettez à jour votre identifiant et votre adresse e-mail de connexion.</p>
      </div>
      <form method="post" action="<?= e(route($pageRoute)) ?>" data-validation-kind="account">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="profile">
        <div class="stg-fields">
          <label class="form-control">
            <span>Nom d'utilisateur</span>
            <input name="name" minlength="3" maxlength="50" pattern="[a-zA-Z0-9_\-]{3,50}" required value="<?= e($displayName) ?>">
          </label>
          <label class="form-control">
            <span>Adresse e-mail</span>
            <input type="email" name="email" maxlength="150" required value="<?= e($displayEmail) ?>">
          </label>
        </div>
        <div class="stg-actions">
          <button type="submit" class="primary-btn">Enregistrer le profil</button>
        </div>
      </form>
    </section>

    <!-- 4. Sécurité & Mot de passe -->
    <section class="sheet stg-card">
      <div class="stg-card-head">
        <h2>Sécurité et mot de passe</h2>
        <p>Saisissez votre mot de passe actuel puis confirmez votre nouveau mot de passe (8 caractères minimum).</p>
      </div>
      <form method="post" action="<?= e(route($pageRoute)) ?>" data-validation-kind="password-change">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="password">
        <div class="stg-fields">
          <label class="form-control">
            <span>Mot de passe actuel</span>
            <input type="password" name="current_password" autocomplete="current-password" required>
          </label>
          <label class="form-control">
            <span>Nouveau mot de passe</span>
            <input type="password" name="password" autocomplete="new-password" minlength="8" maxlength="72" required>
          </label>
          <label class="form-control">
            <span>Confirmer le nouveau mot de passe</span>
            <input type="password" name="password_confirm" autocomplete="new-password" minlength="8" maxlength="72" required>
          </label>
        </div>
        <div class="stg-actions">
          <button type="submit" class="primary-btn">Changer le mot de passe</button>
        </div>
      </form>
    </section>
  </div>
</div>
