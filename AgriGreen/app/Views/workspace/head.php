<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#133320">
<title><?= e($title) ?> · AgriGreen</title>
<link rel="icon" href="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png">
<?php require __DIR__ . '/../front/includes/stitch/fonts.php'; ?>
<link rel="stylesheet" href="public/css/agrigreen.css">
<link rel="stylesheet" href="public/css/espace-stitch.css">
<link rel="stylesheet" href="public/css/custom-select.css">
<?php if (in_array($page ?? '', ['irrigation', 'admin-irrigation'], true)): ?>
<link rel="stylesheet" href="public/css/irrigation.css">
<?php endif; ?>
<link rel="stylesheet" href="public/css/form-validation.css">
<?php if (in_array($page ?? '', ['residus', 'admin-annonces', 'admin-residus-statistiques', 'admin-residus-impact', 'residus-recommandations', 'residu-public', 'residu-affiche', 'admin-residus-qr'], true)): ?>
<link rel="stylesheet" href="public/css/module-c.css">
<link rel="stylesheet" href="public/css/residus-share.css">
<?php endif; ?>
