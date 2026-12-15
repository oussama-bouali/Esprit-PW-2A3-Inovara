<?php
$equipements=$context['data']['equipements'];$maintenances=$context['data']['maintenances']??[];$owners=$context['data']['owners'];$csrf=$context['csrf'];
$equipmentSearchFilters=$context['data']['equipment_filters'];$equipmentSearchOptions=$context['data']['equipment_filter_options'];
$equipmentSearchCount=$context['data']['equipment_result_count'];$equipmentSearchPage=$context['page'];
$opCount=count(array_filter($equipements,static fn(array $r):bool=>($r['etat']??'')==='Opérationnel'));
$opRate=count($equipements)>0?round(($opCount/count($equipements))*100,1):0.0;
$totalMaintCost=array_sum(array_map(static fn(array $r):float=>(float)($r['cout']??0),$maintenances));
$byState=[];
foreach($equipements as $eq){$st=(string)($eq['etat']?:'Autre');$byState[$st]=($byState[$st]??0)+1;}
$exportXlsxUrl=route('admin-equipements').'&export=xlsx';
$exportCsvUrl=route('admin-equipements').'&export=csv';
?>
<section class="hero"><div class="eyebrow">Administration › Équipements</div><h1>Gestion des équipements agricoles</h1><p>Supervisez tous les équipements et leurs propriétaires.</p>
<div class="ag-export-bar"><a class="outline-btn" href="<?=e(route('admin-maintenance'))?>">Maintenances (<?=count($maintenances)?>)</a><?php require __DIR__.'/../../partials/export-buttons.php'; ?></div></section>
<section class="ag-kpi-strip" aria-label="Indicateurs parc équipements">
  <article class="ag-kpi-card"><span class="ag-kpi-label">Équipements totaux</span><strong class="ag-kpi-val"><?=count($equipements)?></strong><span class="ag-kpi-sub">Machines enregistrées</span></article>
  <article class="ag-kpi-card ag-kpi-card--forest"><span class="ag-kpi-label">Opérationnels</span><strong class="ag-kpi-val"><?=$opCount?> / <?=count($equipements)?></strong><span class="ag-kpi-sub">Taux opérationnel : <?=number_format($opRate,1,',',' ')?> %</span></article>
  <article class="ag-kpi-card ag-kpi-card--teal"><span class="ag-kpi-label">Maintenances</span><strong class="ag-kpi-val"><?=count($maintenances)?></strong><span class="ag-kpi-sub">Interventions suivies</span></article>
  <article class="ag-kpi-card ag-kpi-card--gold"><span class="ag-kpi-label">Coût total entretien</span><strong class="ag-kpi-val"><?=number_format($totalMaintCost,2,',',' ')?> DT</strong><span class="ag-kpi-sub">Cumul toutes exploitations</span></article>
</section>
<?php if($byState): ?>
<section class="ag-breakdown-grid"><article class="ag-breakdown-card"><h3>Répartition par état</h3><div class="ag-bar-list">
<?php foreach($byState as $stName=>$stCnt): $pct=count($equipements)>0?round(($stCnt/count($equipements))*100,1):0; ?>
  <div class="ag-bar-row"><div class="ag-bar-meta"><span><?=e($stName)?></span><strong><?=$stCnt?> (<?=$pct?> %)</strong></div><div class="ag-bar-track"><div class="ag-bar-fill <?=$stName!=='Opérationnel'?'ag-bar-fill--gold':''?>" style="width:<?=$pct?>%"></div></div></div>
<?php endforeach; ?>
</div></article></section>
<?php endif; ?>
<?php if($context['error']):?><section class="sheet" role="alert"><?=e($context['error'])?></section><?php endif;?>
<?php if($context['notice']):?><section class="sheet" role="status"><?=e($context['notice'])?></section><?php endif;?>
<?php require __DIR__.'/../../partials/equipment-search-filters.php'; ?>
<section class="sheet">
  <h2 class="section-title">Ajouter un équipement</h2>
  <form method="post" action="<?=e(route('admin-equipements'))?>" data-validation-kind="equipement" data-today="<?=e(date('Y-m-d'))?>">
    <input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="entity" value="equipement"><input type="hidden" name="action" value="create">
    <div class="form-grid">
      <label class="form-control"><span>Propriétaire</span><select name="user_id" required><option value="">Choisir un agriculteur</option><?php foreach($owners as $owner):?><option value="<?=(int)$owner['id']?>"><?=e($owner['username'])?> (<?=e($owner['email'])?>)</option><?php endforeach;?></select></label>
      <label class="form-control"><span>Nom</span><input name="nom" maxlength="100" required></label>
      <label class="form-control"><span>Type</span><input name="type" maxlength="80" required></label>
      <label class="form-control"><span>État</span><select name="etat" required><option value="">Choisir un état</option><option>Opérationnel</option><option>Maintenance prévue</option><option>Hors service</option></select></label>
      <label class="form-control"><span>Date d’acquisition</span><input type="date" name="date_acquisition" max="<?=e(date('Y-m-d'))?>" required></label>
    </div><div class="form-foot"><button class="primary-btn" type="submit">Ajouter</button></div>
  </form>
</section>
<section class="sheet">
  <h2 class="section-title">Résultats des équipements (<?=count($equipements)?>)</h2>
  <?php if(!$equipements):?><p>Aucun équipement.</p><?php endif;?>
  <?php foreach($equipements as $equipement):?>
  <details class="mini-item" style="margin:12px 0">
    <summary><strong>#<?=(int)$equipement['id']?> — <?=e($equipement['nom'])?></strong> · <?=e($equipement['proprietaire'])?> · <?=e($equipement['type'])?> · <?=e($equipement['etat'])?> · <?=e($equipement['date_acquisition'])?> · <?=(int)$equipement['nb_maintenances']?> maintenance(s)</summary>
    <form method="post" action="<?=e(route('admin-equipements'))?>" data-validation-kind="equipement" data-today="<?=e(date('Y-m-d'))?>" style="margin-top:14px">
      <input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="entity" value="equipement"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?=(int)$equipement['id']?>">
      <div class="form-grid">
        <label class="form-control"><span>Propriétaire</span><select name="user_id" required><?php foreach($owners as $owner):?><option value="<?=(int)$owner['id']?>" <?=(int)$equipement['user_id']===(int)$owner['id']?'selected':''?>><?=e($owner['username'])?> (<?=e($owner['email'])?>)</option><?php endforeach;?></select></label>
        <label class="form-control"><span>Nom</span><input name="nom" maxlength="100" value="<?=e($equipement['nom'])?>" required></label>
        <label class="form-control"><span>Type</span><input name="type" maxlength="80" value="<?=e($equipement['type'])?>" required></label>
        <label class="form-control"><span>État</span><select name="etat" required><?php foreach(['Opérationnel','Maintenance prévue','Hors service'] as $etat):?><option <?=$equipement['etat']===$etat?'selected':''?>><?=e($etat)?></option><?php endforeach;?></select></label>
        <label class="form-control"><span>Date d’acquisition</span><input type="date" name="date_acquisition" max="<?=e(date('Y-m-d'))?>" value="<?=e($equipement['date_acquisition'])?>" required></label>
      </div><div class="form-foot"><button class="primary-btn">Modifier</button></div>
    </form>
    <form method="post" action="<?=e(route('admin-equipements'))?>" data-confirm-delete style="margin-top:8px">
      <input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="entity" value="equipement"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$equipement['id']?>">
      <button class="danger-btn">Supprimer</button>
    </form>
  </details>
  <?php endforeach;?>
</section>
