<?php
$equipements=$context['data']['equipements'];$owners=$context['data']['owners'];$csrf=$context['csrf'];
?>
<section class="hero"><div class="eyebrow">Administration › Équipements</div><h1>Gestion des équipements agricoles</h1><p>Supervisez tous les équipements et leurs propriétaires.</p></section>
<?php if($context['error']):?><section class="sheet" role="alert"><?=e($context['error'])?></section><?php endif;?>
<?php if($context['notice']):?><section class="sheet" role="status"><?=e($context['notice'])?></section><?php endif;?>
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
  <h2 class="section-title">Tous les équipements (<?=count($equipements)?>)</h2>
  <p>Jointure utilisée : <code>equipements.user_id = users.id</code>, maintenances liées par <code>equipements.id = maintenances.equipement_id</code>.</p>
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
