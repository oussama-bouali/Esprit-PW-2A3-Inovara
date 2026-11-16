<?php $page=$context['page'];$title=$context['title'];$data=$context['data']; ?>
<!doctype html><html lang="fr"><head><?php require_once __DIR__ . '/includes/head.php'; ?></head><body>
<?php require_once __DIR__ . '/includes/spinner.php'; require_once __DIR__ . '/includes/navbar.php'; ?>
<?php if($page==='accueil'): ?>
 <div class="public-home"><main><?php require_once __DIR__ . '/pages/'.$file.'.php'; ?></main></div>
<?php else: ?>
 <div class="app-layout"><?php require_once __DIR__.'/includes/sidebar.php'; ?><main class="app-main" id="contenu"><?php require_once __DIR__.'/pages/'.$file.'.php'; ?></main></div>
<?php endif; ?>
<?php require_once __DIR__.'/includes/footer.php'; require_once __DIR__.'/includes/scripts.php'; ?>
</body></html>
