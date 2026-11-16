<header class="site-header">
  <a class="brand" href="<?=route('accueil')?>" aria-label="AgriGreen - Accueil">
    <img src="public/img/01_logo_agrigreen.png" alt="Logo AgriGreen">
    <span>
      <span class="brand-title">Agri<span>Green</span></span>
      <span class="brand-sub" style="display:block">Agriculture durable en Tunisie</span>
    </span>
  </a>
  <button class="mobile-menu" type="button" aria-label="Afficher le menu">☰ Menu</button>
  <nav class="top-nav" aria-label="Navigation principale">
    <?php foreach(['accueil'=>'⌂ Accueil','parcelles'=>'▦ Parcelles','irrigation'=>'💧 Irrigation','residus'=>'♻ Résidus','conseils'=>'☘ Conseils','equipements'=>'⚙ Équipements','depenses'=>'◉ Dépenses'] as $key=>$label): ?>
    <a class="<?=($page===$key||($page==='cultures'&&$key==='parcelles')||($page==='ajouter-parcelle'&&$key==='parcelles')||($page==='archives'&&$key==='parcelles')||($page==='statistiques'&&$key==='parcelles'))?'active':''?>" href="<?=route($key)?>"><?=e($label)?></a>
    <?php endforeach; ?>
  </nav>
  <a class="login-pill" href="#" data-demo>♟ Se connecter</a>
</header>
