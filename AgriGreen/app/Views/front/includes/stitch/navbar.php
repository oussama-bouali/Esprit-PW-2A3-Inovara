<?php
$links = ['accueil'=>'Accueil', 'modules'=>'Modules', 'boutique-preview'=>'Boutique', 'bourse'=>'Annonces', 'guides'=>'Conseils', 'forum-preview'=>'Forum', 'apropos'=>'À propos'];
?>
<header class="valley-nav" id="header">
  <a class="valley-brand" href="#accueil">
    <img src="public/stitch/assets/images/Emblème circulaire éco-agricole tunisien.png" alt="AgriGreen Tunisie - Emblème officiel" width="44" height="44">
    <span>AgriGreen<small>Agriculture durable en Tunisie</small></span>
  </a>
  <nav aria-label="Navigation principale">
    <?php foreach ($links as $id=>$label): ?>
      <a href="#<?= $id ?>" data-section="<?= $id ?>"><?= $label ?></a>
    <?php endforeach ?>
  </nav>
  <div class="valley-auth">
    <?= renderLangPill() ?>
    <a href="<?= route('connexion') ?>">Connexion</a>
    <a class="valley-join" href="<?= route('inscription') ?>">S’inscrire</a>
    <button id="toggle" aria-expanded="false" aria-controls="menu" aria-label="Menu"><svg width="24" height="24" stroke="currentColor"><path d="M2 6h20M2 12h20M2 18h20"/></svg></button>
  </div>
  <div id="menu" hidden>
    <?php foreach ($links as $id=>$label): ?><a href="#<?= $id ?>"><?= $label ?></a><?php endforeach ?>
    <a href="<?= route('inscription') ?>">S’inscrire</a>
    <?= renderLangPill() ?>
  </div>
</header>
