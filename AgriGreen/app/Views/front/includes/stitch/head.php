<meta charset="utf-8" />

  <meta content="width=device-width, initial-scale=1.0" name="viewport" />

  <meta content="web_standard" name="shell-type" />

  <title><?= e($title) ?></title>

  <meta name="description" content="AgriGreen Tunisie — Plateforme digitale d’agriculture durable : parcelles, irrigation, élevage, équipements, dépenses, boutique agricole et ferme interactive 3D." />

  <meta property="og:type" content="website" />

  <meta property="og:title" content="<?= e($title) ?>" />

  <meta property="og:description" content="Gérez vos parcelles, cultures, irrigation, élevage et finances agricoles en Tunisie avec AgriGreen (INOVARA)." />

  <meta property="og:image" content="public/stitch/assets/images/Panorama agricole sous les oliviers.png" />

  <link rel="icon" type="image/png" href="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" />

  <?php require_once __DIR__ . '/fonts.php'; ?>



  <style>

    @layer base {



      html,

      body {

        margin: 0;

        padding: 0;

      }



      body {

        overscroll-behavior: none;

      }



      main> :first-child {

        margin-top: 0 !important;

      }



      main> :last-child {

        margin-bottom: 0 !important;

      }

    }



    ::-webkit-scrollbar {

      display: none;

    }



    @keyframes float-subtle {



      0%,

      100% {

        transform: translateY(0px);

      }



      50% {

        transform: translateY(-6px);

      }

    }



    @keyframes pulse-soft {



      0%,

      100% {

        opacity: 0.9;

        transform: scale(1);

      }



      50% {

        opacity: 1;

        transform: scale(1.03);

      }

    }



    @keyframes leaf-shimmer {

      0% {

        opacity: 0.3;

        transform: rotate(0deg) scale(0.98);

      }



      50% {

        opacity: 0.6;

        transform: rotate(3deg) scale(1.02);

      }



      100% {

        opacity: 0.3;

        transform: rotate(0deg) scale(0.98);

      }

    }



    .animate-float {

      animation: float-subtle 6s ease-in-out infinite;

    }



    .animate-shimmer {

      animation: leaf-shimmer 8s ease-in-out infinite;

    }



    .card-lift {

      transition: transform 0.28s cubic-bezier(0.2, 0, 0, 1), box-shadow 0.28s cubic-bezier(0.2, 0, 0, 1), border-color 0.28s ease;

    }



    .card-lift:hover {

      transform: translateY(-4px);

    }

  </style>

  <meta

    content="AgriGreen, plateforme tunisienne de gestion agricole durable. Consultez les annonces de résidus, découvrez les conseils écologiques et explorez six modules pour votre exploitation."

    name="description" />

  <meta content="#133320" name="theme-color" />

  <link href="<?= e(asset('public/stitch/assets/css/stitch-utilities.css')) ?>" rel="stylesheet" />

  <link href="<?= e(asset('public/stitch/assets/css/agrigreen-premium.css')) ?>" rel="stylesheet" />

  <link href="<?= e(asset('public/css/module-analytics.css')) ?>" rel="stylesheet" />

  <link href="<?= e(asset('public/css/valley.css')) ?>" rel="stylesheet" />

  <link href="<?= e(asset('public/css/boutique-teaser.css')) ?>" rel="stylesheet" />

  <link href="<?= e(asset('public/css/pro-polish.css')) ?>" rel="stylesheet" />

  <link href="<?= e(asset('public/css/dark-mode.css')) ?>" rel="stylesheet" />

  <link href="<?= e(asset('public/css/pigeon-intro.css')) ?>" rel="stylesheet" />

  <script src="<?= e(asset('public/js/theme-toggle.js')) ?>"></script>

  <script src="<?= e(asset('public/js/pigeon-intro.js')) ?>" defer></script>
