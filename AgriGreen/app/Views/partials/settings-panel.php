<?php
/** Panneau partagé Paramètres du compte (Front Office & Back Office) — mise en page compacte 2 colonnes sans scroll. */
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
    <p>Gérez votre photo de profil, vos informations personnelles, la langue d’affichage et la sécurité de votre compte.</p>
  </section>

  <?php if (!empty($context['error'])): ?>
    <section class="stg-alert stg-alert--error" role="alert"><?= e($context['error']) ?></section>
  <?php endif; ?>
  <?php if (!empty($context['notice'])): ?>
    <section class="stg-alert stg-alert--notice" role="status"><?= e($context['notice']) ?></section>
  <?php endif; ?>

  <div class="stg-grid stg-grid--compact">
    <!-- Colonne gauche : Profil unifié (Photo + Infos + Langue + 1 seul bouton Enregistrer) -->
    <section class="sheet stg-card stg-card--profile">
      <div class="stg-card-head">
        <div>
          <h2>Profil &amp; préférences</h2>
          <p>Photo, identité et langue d’interface en un seul enregistrement.</p>
        </div>
        <span class="stg-role-badge"><?= e($roleLabel) ?></span>
      </div>

      <form method="post" action="<?= e(route($pageRoute)) ?>" enctype="multipart/form-data" class="stg-unified-form" data-avatar-form data-validation-kind="account">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="save_all">

        <!-- 1. Photo de profil compacte -->
        <div class="stg-avatar-row">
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
              <span class="stg-file-name" data-avatar-filename></span>
            </div>
          </div>

          <div class="stg-avatar-controls">
            <label class="stg-upload-pill">
              <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp" data-avatar-input>
              <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
              <span>Changer la photo</span>
            </label>
            <?php if ($avatarUrl): ?>
              <button type="submit" form="stg-remove-avatar-form" class="stg-remove-btn" title="Supprimer la photo">Supprimer</button>
            <?php endif; ?>
          </div>
        </div>

        <hr class="stg-divider">

        <!-- 2. Nom & E-mail côte à côte -->
        <div class="stg-fields stg-fields--two">
          <label class="form-control">
            <span>Nom d’utilisateur</span>
            <input name="name" minlength="3" maxlength="50" pattern="[a-zA-Z0-9_\-]+( [a-zA-Z0-9_\-]+)*" required value="<?= e($displayName) ?>" placeholder="Ex. Oussama Bouali">
          </label>
          <label class="form-control">
            <span>Adresse e-mail</span>
            <input type="email" name="email" maxlength="150" required value="<?= e($displayEmail) ?>">
          </label>
        </div>

        <hr class="stg-divider">

        <!-- 3. Langue de l'interface -->
        <div class="stg-lang-block">
          <span class="stg-sub-label">Langue de l’interface</span>
          <div class="stg-lang-grid">
            <label class="stg-lang-option <?= $activeLang === 'fr' ? 'is-selected' : '' ?>">
              <input type="radio" name="lang" value="fr" <?= $activeLang === 'fr' ? 'checked' : '' ?>>
              <span class="stg-lang-code">FR</span>
              <span>
                <strong>Français</strong>
                <small>Interface en français</small>
              </span>
            </label>
            <label class="stg-lang-option <?= $activeLang === 'en' ? 'is-selected' : '' ?>">
              <input type="radio" name="lang" value="en" <?= $activeLang === 'en' ? 'checked' : '' ?>>
              <span class="stg-lang-code">EN</span>
              <span>
                <strong>English</strong>
                <small>Full English interface</small>
              </span>
            </label>
          </div>
        </div>

        <div class="stg-actions stg-actions--footer">
          <button type="submit" class="primary-btn">Enregistrer les modifications</button>
        </div>
      </form>

      <?php if ($avatarUrl): ?>
      <form id="stg-remove-avatar-form" method="post" action="<?= e(route($pageRoute)) ?>" data-confirm-delete data-confirm-message="Supprimer votre photo de profil ?" hidden>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="action" value="remove_avatar">
      </form>
      <?php endif; ?>
    </section>

    <!-- Colonne droite : Sécurité & Mot de passe (séparé, inchangé dans sa logique) -->
    <section class="sheet stg-card stg-card--security">
      <div class="stg-card-head">
        <div>
          <h2>Sécurité et mot de passe</h2>
          <p>Modifiez votre mot de passe (8 caractères minimum).</p>
        </div>
        <span class="stg-sec-ico" aria-hidden="true">🔒</span>
      </div>
      <form method="post" action="<?= e(route($pageRoute)) ?>" class="stg-unified-form" data-validation-kind="password-change">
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
        <div class="stg-actions stg-actions--footer">
          <button type="submit" class="primary-btn">Changer le mot de passe</button>
        </div>
      </form>
    </section>
  </div>
</div>
