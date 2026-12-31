<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#133320">
<meta name="description" content="AgriGreen Tunisie — Espace de gestion agroécologique : parcelles, cultures, irrigation, élevage, équipements, dépenses, boutique et forum.">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($title) ?> · AgriGreen">
<meta property="og:image" content="public/stitch/assets/images/Panorama agricole sous les oliviers.png">
<title><?= e($title) ?> · AgriGreen</title>
<link rel="icon" type="image/png" href="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png">
<?php require __DIR__ . '/../front/includes/stitch/fonts.php'; ?>
<link rel="stylesheet" href="<?= e(asset('public/css/agrigreen.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/espace-stitch.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/custom-select.css')) ?>">
<?php if (in_array($page ?? '', ['irrigation', 'admin-irrigation'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/irrigation.css')) ?>">
<?php endif; ?>
<?php if (in_array(($page ?? ''), ['admin-budget', 'budget-depenses'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/budget.css')) ?>">
<?php endif; ?>
<?php if (($page ?? '') === 'admin-categories'): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/category-dashboard.css')) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('public/css/conseils.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/form-validation.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/password-toggle.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/notifications.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/support-widget.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/pro-polish.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/module-themes.css')) ?>">
<?php if (in_array($page ?? '', ['residus', 'admin-annonces', 'admin-residus-statistiques', 'admin-residus-impact', 'residus-recommandations', 'residus-statistiques', 'residus-affiche', 'residus-scan'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/module-c.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/residus-stock.css')) ?>">
<?php if (in_array($page, ['residus', 'residus-affiche'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/residus-affiche.css')) ?>">
<?php endif; ?>
<?php endif; ?>
<?php if (in_array($page ?? '', ['equipements', 'admin-equipements', 'admin-maintenance'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/equipment-health.css')) ?>">
<?php endif; ?>
<?php if (in_array($page ?? '', ['boutique', 'admin-boutique'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/boutique.css')) ?>">
<?php endif; ?>
<?php if (in_array($page ?? '', ['elevage', 'admin-elevage'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/elevage.css')) ?>">
<?php endif; ?>
<?php if (in_array($page ?? '', ['forum', 'admin-forum'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/forum.css')) ?>">
<?php endif; ?>
<?php if (in_array($page ?? '', ['carte', 'admin-carte'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('public/vendor/leaflet/leaflet.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/agrimap.css')) ?>">
<?php endif; ?>
<?php if (in_array($page ?? '', ['intelligence', 'admin-intelligence', 'admin-audit', 'verifier-rapport'], true)): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/intelligence.css')) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('public/css/settings.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/module-analytics.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/stitch/assets/css/home-morph-nav.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/site-animations.css')) ?>">
<?php if (($page ?? '') === 'agriculteur'): ?>
<link rel="stylesheet" href="<?= e(asset('public/css/parcelles.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/farm3d.css')) ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('public/css/dark-mode.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('public/css/pigeon-intro.css')) ?>">
<?php if (!empty($_SESSION['ag_play_pigeon_intro'])): unset($_SESSION['ag_play_pigeon_intro']); ?>
<meta name="ag-pigeon-trigger" content="login">
<?php endif; ?>
<script src="<?= e(asset('public/js/theme-toggle.js')) ?>"></script>
<script src="<?= e(asset('public/js/pigeon-intro.js')) ?>" defer></script>
