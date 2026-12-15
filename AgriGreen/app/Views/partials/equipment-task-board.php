<?php
$taskData = $context['data'];
$tasks = $taskData['tasks'];
$equipment = $taskData['equipment'];
$assignees = $taskData['assignees'];
$isAdmin = $taskData['is_admin'];
$actionUrl = route($context['page']);
$statusLabels = EquipmentTaskModel::STATUSES;
?>
<section class="task-hero">
  <p class="eyebrow"><?= $isAdmin ? 'Administration › Équipements' : 'Mon exploitation › Équipements' ?></p>
  <h1><?= e($taskPageTitle) ?></h1>
  <p><?= e($taskPageIntro) ?></p>
</section>
<?php if ($context['error']): ?>
  <section class="task-message task-message--error" role="alert"><?= e($context['error']) ?></section>
<?php endif; ?>
<?php if ($context['notice']): ?>
  <section class="task-message" role="status"><?= e($context['notice']) ?></section>
<?php endif; ?>

<?php if ($taskData['can_create']): ?>
<section class="task-panel">
  <h2>Créer et attribuer une tâche</h2>
  <form method="post" action="<?= e($actionUrl) ?>" class="task-form">
    <input type="hidden" name="csrf" value="<?= e($context['csrf']) ?>">
    <input type="hidden" name="action" value="create">
    <label>Équipement
      <select name="equipment_id" required>
        <option value="">Choisir un équipement</option>
        <?php foreach ($equipment as $item): ?>
          <option value="<?=(int)$item['id']?>"><?=e($item['nom'])?><?= $isAdmin ? ' — ' . e($item['owner_name']) : '' ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Responsable
      <select name="assigned_to" required>
        <option value="">Choisir un membre actif</option>
        <?php foreach ($assignees as $member): ?>
          <option value="<?=(int)$member['id']?>"><?=e($member['username'])?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Titre
      <input name="title" maxlength="120" required>
    </label>
    <label>Échéance
      <input type="date" name="due_date">
    </label>
    <label class="task-form__wide">Description
      <textarea name="description" rows="3" maxlength="1000"></textarea>
    </label>
    <button class="primary-btn" type="submit">Créer la tâche</button>
  </form>
</section>
<?php elseif (!$equipment): ?>
<section class="task-panel"><p>Ajoutez d’abord un équipement pour pouvoir planifier une tâche.</p><a class="primary-btn" href="<?=route($isAdmin ? 'admin-equipements' : 'equipements')?>">Gérer les équipements</a></section>
<?php elseif (!$assignees): ?>
<section class="task-panel"><p>Aucun compte agriculteur actif n’est disponible pour l’attribution des tâches.</p></section>
<?php endif; ?>

<section class="task-panel">
  <div class="task-panel__heading">
    <div><h2><?= $isAdmin ? 'Tâches de la plateforme' : 'Tâches de mes équipements' ?></h2>
      <p><?= count($tasks) ?> tâche(s) visible(s). Les personnes assignées ne voient que les tâches qui leur sont confiées.</p>
    </div>
  </div>
  <?php if (!$tasks): ?>
    <p>Aucune tâche à afficher.</p>
  <?php else: ?>
    <div class="task-list">
    <?php foreach ($tasks as $task): ?>
      <article class="task-card">
        <div class="task-card__header">
          <div>
            <p class="task-card__equipment"><?=e($task['equipment_name'])?></p>
            <h3><?=e($task['title'])?></h3>
          </div>
          <span class="task-status"><?=e($task['status'])?></span>
        </div>
        <?php if ($task['description'] !== ''): ?><p><?=nl2br(e($task['description']))?></p><?php endif; ?>
        <dl class="task-meta">
          <div><dt>Responsable</dt><dd><?=e($task['assignee_name'])?></dd></div>
          <div><dt>Échéance</dt><dd><?=$task['due_date'] ? e($task['due_date']) : 'Non définie'?></dd></div>
          <div><dt>Créée par</dt><dd><?=e($task['creator_name'] ?? 'Compte supprimé')?></dd></div>
        </dl>
        <?php if ($task['can_update_status']): ?>
        <form method="post" action="<?=e($actionUrl)?>" class="task-inline-form">
          <input type="hidden" name="csrf" value="<?=e($context['csrf'])?>">
          <input type="hidden" name="action" value="status">
          <input type="hidden" name="id" value="<?=(int)$task['id']?>">
          <label>Mettre à jour le statut
            <select name="status"><?php foreach($statusLabels as $status): ?>
              <option value="<?=e($status)?>" <?=$task['status']===$status?'selected':''?>><?=e($status)?></option>
            <?php endforeach; ?></select>
          </label>
          <button class="outline-btn" type="submit">Enregistrer</button>
        </form>
        <?php endif; ?>
        <?php if ($task['can_manage']): ?>
        <details class="task-edit">
          <summary>Modifier les détails</summary>
          <form method="post" action="<?=e($actionUrl)?>" class="task-form">
            <input type="hidden" name="csrf" value="<?=e($context['csrf'])?>">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?=(int)$task['id']?>">
            <label>Équipement
              <select name="equipment_id" required><?php foreach($equipment as $item): ?>
                <option value="<?=(int)$item['id']?>" <?=(int)$item['id']===(int)$task['equipment_id']?'selected':''?>><?=e($item['nom'])?><?= $isAdmin ? ' — ' . e($item['owner_name']) : '' ?></option>
              <?php endforeach; ?></select>
            </label>
            <label>Responsable
              <select name="assigned_to" required><?php foreach($assignees as $member): ?>
                <option value="<?=(int)$member['id']?>" <?=(int)$member['id']===(int)$task['assigned_to']?'selected':''?>><?=e($member['username'])?></option>
              <?php endforeach; ?></select>
            </label>
            <label>Titre<input name="title" maxlength="120" value="<?=e($task['title'])?>" required></label>
            <label>Échéance<input type="date" name="due_date" value="<?=e($task['due_date'] ?? '')?>"></label>
            <label class="task-form__wide">Description<textarea name="description" rows="3" maxlength="1000"><?=e($task['description'])?></textarea></label>
            <label>Statut<select name="status"><?php foreach($statusLabels as $status): ?>
              <option value="<?=e($status)?>" <?=$task['status']===$status?'selected':''?>><?=e($status)?></option>
            <?php endforeach; ?></select></label>
            <button class="primary-btn" type="submit">Enregistrer les modifications</button>
          </form>
          <form method="post" action="<?=e($actionUrl)?>" data-confirm-delete class="task-delete">
            <input type="hidden" name="csrf" value="<?=e($context['csrf'])?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?=(int)$task['id']?>">
            <button class="danger-btn" type="submit">Supprimer la tâche</button>
          </form>
        </details>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
