<?php $stats=$data['stats']; $charts=$data['charts'];?>
<section class="hero"><div class="eyebrow">Administration › Analyses</div><h1>Statistiques globales</h1><p>Indicateurs calculés directement depuis MySQL.</p></section>
<div class="kpi-grid"><div class="kpi"><div><strong><?=(int)$stats['total']?></strong><span>Équipements</span></div></div><div class="kpi"><div><strong><?=(int)$stats['users']?></strong><span>Utilisateurs</span></div></div><div class="kpi"><div><strong><?=(int)$stats['admins']?></strong><span>Administrateurs</span></div></div><div class="kpi"><div><strong><?=number_format((float)$stats['average_score'],1,',',' ')?> / 100</strong><span>Score moyen</span></div></div></div>
<div class="platform-charts">
<?php foreach(['categories'=>'Équipements par type','conditions'=>'Équipements par état','costs'=>'Coûts mensuels des maintenances','registrations'=>'Inscriptions mensuelles'] as $key=>$title):?>
<section class="sheet"><h2 class="section-title"><?=e($title)?></h2><div class="bar-chart" data-chart="<?=e($key)?>"><?php foreach($charts[$key] as $row):?><div class="bar-row"><span><?=e((string)$row['label'])?></span><div><i style="width:<?=(int)min(100,max(4,(float)$row['value']*10))?>%"></i></div><strong><?=number_format((float)$row['value'],($key==='costs'?2:0),',',' ')?><?=($key==='costs'?' DT':'')?></strong></div><?php endforeach;?></div></section>
<?php endforeach;?>
</div>
