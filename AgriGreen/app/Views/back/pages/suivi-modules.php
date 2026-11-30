<?php
$labels=['depenses'=>'Dépenses / catégories','irrigation'=>'Irrigation / arrosages',
'equipements'=>'Équipements / maintenances','residus'=>'Résidus / demandes'];
?>
<section class="hero"><div class="eyebrow">Administration › Suivi des modules</div><h1>Suivi de l'exploitation</h1>
<p>Vue Back Office sur les enregistrements créés en Front Office. Les relations sont établies par les jointures PDO, sans données de démonstration.</p></section>
<?php foreach ($context['data']['modules'] as $module=>$rows): ?>
<section class="sheet"><h2 class="section-title"><?=e($labels[$module]??$module)?> (<?=count($rows)?> affichés)</h2>
<?php if (!$rows): ?><p>Aucun enregistrement.</p><?php endif; ?>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Agriculteur</th><th>Information</th><th>Statut / valeur</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?>
<tr><td>#<?=(int)$row['id']?></td><td><?=e($row['proprietaire'])?></td>
<td><?=e((string)($row['libelle']??''))?><?=isset($row['parcelle'])?' — '.e($row['parcelle']):''?></td>
<td><?=e((string)($row['montant']??$row['statut']??$row['etat']??''))?><?=isset($row['enfants'])?' · '.(int)$row['enfants'].' élément(s) liés':''?></td></tr>
<?php endforeach; ?></tbody></table></div></section>
<?php endforeach; ?>
