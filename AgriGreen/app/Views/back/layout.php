<?php $page=$context['page'];$title=$context['title'];$data=$context['data']; ?>
<!doctype html><html lang="fr"><head><?php require_once __DIR__ . '/partials/head.php'; ?></head><body class="back back-main">
<?php require_once __DIR__.'/partials/header.php'; ?>
<div class="app-layout"><?php require_once __DIR__.'/partials/sidebar.php'; ?><main class="app-main" id="contenu"><?php require_once __DIR__.'/pages/'.$file.'.php'; ?></main></div>
<?php require_once __DIR__.'/partials/footer.php';require_once __DIR__.'/partials/scripts.php'; ?>
</body></html>
