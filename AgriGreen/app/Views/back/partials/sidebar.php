<aside class="app-sidebar"><div class="sidebar-head"><span class="orb">⚙</span><strong>Administration</strong></div><nav class="side-nav">
<?php foreach(['admin'=>['▥','Tableau de bord'],'admin-annonces'=>['♻','Modérer les annonces'],'admin-articles'=>['✿','Gérer les articles'],'admin-categories'=>['◉','Catégories de dépenses']] as $url=>$item): ?>
<a class="<?=$page===$url?'active':''?>" href="<?=route($url)?>"><span class="nav-icon"><?=$item[0]?></span><?=e($item[1])?></a><?php endforeach; ?>
<div class="nav-section">Retour au site</div><a href="<?=route('accueil')?>"><span class="nav-icon">↗</span>Front Office</a>
</nav></aside>
