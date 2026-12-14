<?php
$equipements=$context['data']['equipements'];$maintenances=$context['data']['maintenances'];$csrf=$context['csrf'];
$totalCost=array_sum(array_map(static fn(array $r):float=>(float)($r['cout']??0),$maintenances));
$avgCost=count($maintenances)>0?$totalCost/count($maintenances):0.0;
$servicedEq=count(array_unique(array_map(static fn(array $r):int=>(int)($r['equipement_id']??0),$maintenances)));
$exportXlsxUrl=route('admin-maintenance').'&export=xlsx';
$exportCsvUrl=route('admin-maintenance').'&export=csv';
?>
<section class="hero"><div class="eyebrow">Administration › Maintenances</div><h1>Gestion des maintenances</h1><p>Consultez et gérez les interventions sur tous les équipements.</p>
<div class="ag-export-bar"><a class="outline-btn" href="<?=e(route('admin-equipements'))?>">Équipements (<?=count($equipements)?>)</a><?php require __DIR__.'/../../partials/export-buttons.php'; ?></div></section>
<section class="ag-kpi-strip" aria-label="Indicateurs maintenances">
  <article class="ag-kpi-card"><span class="ag-kpi-label">Maintenances suivies</span><strong class="ag-kpi-val"><?=count($maintenances)?></strong><span class="ag-kpi-sub">Interventions enregistrées</span></article>
  <article class="ag-kpi-card ag-kpi-card--gold"><span class="ag-kpi-label">Coût total entretien</span><strong class="ag-kpi-val"><?=number_format($totalCost,2,',',' ')?> DT</strong><span class="ag-kpi-sub">Toutes interventions</span></article>
  <article class="ag-kpi-card ag-kpi-card--teal"><span class="ag-kpi-label">Coût moyen</span><strong class="ag-kpi-val"><?=number_format($avgCost,2,',',' ')?> DT</strong><span class="ag-kpi-sub">Par intervention</span></article>
  <article class="ag-kpi-card ag-kpi-card--forest"><span class="ag-kpi-label">Machines entretenues</span><strong class="ag-kpi-val"><?=$servicedEq?> / <?=count($equipements)?></strong><span class="ag-kpi-sub">Couverture du parc</span></article>
</section>
<?php if($context['error']):?><section class="sheet" role="alert"><?=e($context['error'])?></section><?php endif;?>
<?php if($context['notice']):?><section class="sheet" role="status"><?=e($context['notice'])?></section><?php endif;?>
<section class="sheet">
  <h2 class="section-title">Ajouter une maintenance</h2>
  <?php if(!$equipements):?><p>Créez d’abord un équipement.</p><?php else:?>
  <form method="post" action="<?=e(route('admin-maintenance'))?>" data-validation-kind="maintenance">
    <input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="entity" value="maintenance"><input type="hidden" name="action" value="create">
    <div class="form-grid">
      <label class="form-control"><span>Équipement</span><select name="equipement_id" required><option value="">Choisir un équipement</option><?php foreach($equipements as $equipement):?><option value="<?=(int)$equipement['id']?>">#<?=(int)$equipement['id']?> — <?=e($equipement['nom'])?> (<?=e($equipement['proprietaire'])?>)</option><?php endforeach;?></select></label>
      <label class="form-control"><span>Date</span><input type="date" name="date_maintenance" required></label>
      <label class="form-control"><span>Description</span><input name="description" maxlength="250" required></label>
      <label class="form-control"><span>Coût (DT)</span><input type="number" name="cout" min="0" step="0.01" max="999999999.99" required></label>
    </div><div class="form-foot"><button class="primary-btn">Ajouter</button></div>
  </form>
  <?php endif;?>
</section>
<section class="sheet">
  <h2 class="section-title">Toutes les maintenances (<?=count($maintenances)?>)</h2>
  <?php if(!$maintenances):?><p>Aucune maintenance.</p><?php endif;?>
  <?php foreach($maintenances as $maintenance):?>
  <details class="mini-item" style="margin:12px 0">
    <summary><strong><?=e($maintenance['equipement_nom'])?></strong> · <?=e($maintenance['proprietaire'])?> · <?=e($maintenance['date_maintenance'])?> · <?=e($maintenance['description'])?> · <?=number_format((float)$maintenance['cout'],2,'.','')?> DT</summary>
    <form method="post" action="<?=e(route('admin-maintenance'))?>" data-validation-kind="maintenance" style="margin-top:14px">
      <input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="entity" value="maintenance"><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?=(int)$maintenance['id']?>">
      <div class="form-grid">
        <label class="form-control"><span>Équipement</span><select name="equipement_id" required><?php foreach($equipements as $equipement):?><option value="<?=(int)$equipement['id']?>" <?=(int)$maintenance['equipement_id']===(int)$equipement['id']?'selected':''?>><?=e($equipement['nom'])?> (<?=e($equipement['proprietaire'])?>)</option><?php endforeach;?></select></label>
        <label class="form-control"><span>Date</span><input type="date" name="date_maintenance" value="<?=e($maintenance['date_maintenance'])?>" required></label>
        <label class="form-control"><span>Description</span><input name="description" maxlength="250" value="<?=e($maintenance['description'])?>" required></label>
        <label class="form-control"><span>Coût (DT)</span><input type="number" name="cout" min="0" step="0.01" max="999999999.99" value="<?=e($maintenance['cout'])?>" required></label>
      </div><div class="form-foot"><button class="primary-btn">Modifier</button></div>
    </form>
    <form method="post" action="<?=e(route('admin-maintenance'))?>" data-confirm-delete style="margin-top:8px">
      <input type="hidden" name="csrf" value="<?=e($csrf)?>"><input type="hidden" name="entity" value="maintenance"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$maintenance['id']?>"><button class="danger-btn">Supprimer</button>
    </form>
  </details>
  <?php endforeach;?>
</section>
