<section class="hero" data-hero="depenses"><div class="eyebrow">Administration › Dépenses</div><h1>Catégories de dépenses</h1><p>Gérez la nomenclature des catégories disponibles pour la comptabilité agricole.</p></section>
<?php if($context['error']): ?><section class="sheet" role="alert"><?=e($context['error'])?></section><?php endif; ?>
<?php if($context['notice']): ?><section class="sheet" role="status"><?=e($context['notice'])?></section><?php endif; ?>
<section class="sheet"><h2 class="section-title">Ajouter une catégorie</h2>
<form method="post" action="<?=e(route('admin-categories'))?>" data-validation-kind="category">
<input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="action" value="create">
<div class="form-grid"><label class="form-control">Nom<input name="nom" maxlength="80" required></label><label class="form-control">Description<input name="description" maxlength="250"></label></div>
<div class="form-foot"><button class="primary-btn">Ajouter</button></div></form></section>
<section class="sheet"><h2 class="section-title">Catégories enregistrées (<?=count($data['category_records'])?>)</h2>
<?php if(!$data['category_records']): ?><p>Aucune catégorie.</p><?php endif;?>
<?php foreach($data['category_records'] as $r): ?>
<details class="mini-item" style="margin:12px 0"><summary><strong><?=e($r['nom'])?></strong> · <?=e($r['description'])?> · Modifier / Supprimer</summary>
<form method="post" action="<?=e(route('admin-categories'))?>" data-validation-kind="category">
<input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><input type="hidden" name="action" value="update">
<div class="form-grid"><label class="form-control">Nom<input name="nom" maxlength="80" value="<?=e($r['nom'])?>" required></label><label class="form-control">Description<input name="description" maxlength="250" value="<?=e($r['description'])?>"></label></div>
<div class="form-foot"><button class="primary-btn">Enregistrer</button></div></form>
<form method="post" action="<?=e(route('admin-categories'))?>"><input type="hidden" name="csrf" value="<?=e($context['csrf'])?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><input type="hidden" name="action" value="delete"><button class="danger-btn">Supprimer</button></form>
</details><?php endforeach;?></section>

