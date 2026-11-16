<aside class="app-sidebar" aria-label="Navigation du module">
<div class="sidebar-head"><span class="orb">🌱</span><strong><?=($page==='parcelles'||$page==='cultures'||$page==='ajouter-parcelle'||$page==='archives'||$page==='statistiques')?'Parcelles et cultures':e($title)?></strong></div>
<nav class="side-nav">
<?php $links= [
'parcelles'=>['▦','Mes parcelles'], 'cultures'=>['☘','Mes cultures'], 'irrigation'=>['💧','Irrigation'],
'residus'=>['♻','Résidus agricoles'], 'conseils'=>['✿','Conseils écologiques'], 'equipements'=>['⚙','Équipements'],
'depenses'=>['◉','Dépenses'], 'archives'=>['▣','Archives'], 'statistiques'=>['▥','Statistiques']]; ?>
<?php foreach($links as $url=>$item): ?><a href="<?=route($url)?>" class="<?=($page===$url||($page==='ajouter-parcelle'&&$url==='parcelles'))?'active':''?>"><span class="nav-icon"><?=$item[0]?></span><?=e($item[1])?></a><?php endforeach; ?>
</nav></aside>
