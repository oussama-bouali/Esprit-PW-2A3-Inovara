<?php
$errEn = function_exists('currentLang') && currentLang() === 'en';
$errAccount = isset($_SESSION['user_id']) ? currentAccount() : null;
$errDash = $errAccount ? ($errAccount['role'] === 'admin' ? route('admin') : (route('agriculteur') . '&mode=2d')) : route('connexion');
?>
<section class="sheet ag-err-card" aria-labelledby="ag-err-heading">
  <div class="ag-err-badge" aria-hidden="true">404</div>
  <h1 id="ag-err-heading"><?= $errEn ? 'Page not found' : 'Page introuvable' ?></h1>
  <p><?= $errEn
    ? 'The page you are looking for may have been moved, renamed, or is temporarily unavailable.'
    : 'La page que vous recherchez a peut-être été déplacée, renommée ou n’existe plus.' ?></p>
  <div class="ag-err-actions">
    <a class="primary-btn" href="<?= route('accueil') ?>"><?= $errEn ? 'Back to home' : 'Retour à l’accueil' ?></a>
    <a class="outline-btn" href="<?= e($errDash) ?>"><?= $errAccount ? ($errEn ? 'Open my dashboard' : 'Ouvrir mon tableau de bord') : ($errEn ? 'Sign in' : 'Se connecter') ?></a>
  </div>
</section>
