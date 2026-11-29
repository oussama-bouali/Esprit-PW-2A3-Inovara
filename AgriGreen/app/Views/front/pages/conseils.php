<section class="hero" data-hero="conseils"><div class="eyebrow">Accueil › Conseils</div><h1>Conseils écologiques</h1><p>Découvrez les bonnes pratiques pour une agriculture durable.</p></section>
<section class="sheet"><div class="section-heading"><h2 class="section-title">Articles et conseils</h2><div class="action-bar"><input class="field-search" placeholder="Rechercher un conseil…"><select class="filter"><option>Toutes les catégories</option><option>Économie d'eau</option><option>Sol</option><option>Compostage</option></select></div></div><div class="three-grid">
<?php
$articles = [
  ['💧','Économiser l\'eau au quotidien','Irrigation','Adaptez les apports en eau aux besoins des cultures.','03_eau.png'],
  ['🌱','Protéger la qualité des sols','Sol','Préservez la fertilité naturelle et réduisez les intrants.','05_feuille.png'],
  ['♻','Composter les résidus végétaux','Compostage','Valorisez les déchets organiques de votre exploitation.','04_recyclage.png']
];
foreach($articles as $a): ?><article class="mini-item card-article"><div class="article-art"><img src="public/img/<?=$a[4]?>" alt="<?=e($a[1])?>" style="width:100%;height:100%;object-fit:cover"></div><span class="tag"><?=e($a[2])?></span><h3><?=$a[0]?> <?=e($a[1])?></h3><p><?=e($a[3])?></p><div class="form-foot"><button class="outline-btn" data-demo>Lire l'article</button></div></article><?php endforeach; ?>
</div></section><p class="fine">La création et la publication des articles sont réservées au Back Office administrateur.</p>
