<?php $users=$context['users']; $editing=$context['editing']; $errors=$context['errors']; $csrf=$context['csrf']; $flash=$_SESSION['flash']??null; unset($_SESSION['flash']); ?>
<section class="sheet" style="padding:24px;margin:24px auto;max-width:1200px">
  <div class="section-heading"><div><h1 class="section-title">Gestion des utilisateurs</h1><p>Ajouter, consulter, modifier et supprimer les comptes AgriGreen.</p></div><strong><?=count($users)?> compte(s)</strong></div>
  <?php if($flash): ?><p style="padding:12px;background:#e9f7ec;color:#236b35;border-radius:8px"><?=e($flash)?></p><?php endif; ?>
  <?php foreach($errors as $error): ?><p style="padding:12px;background:#fff0f0;color:#9b2525;border-radius:8px"><?=e($error)?></p><?php endforeach; ?>
  <h2><?= $editing ? 'Modifier un utilisateur' : 'Ajouter un utilisateur' ?></h2>
  <form method="post" action="index.php?page=admin-users" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;align-items:end;margin:18px 0 30px">
    <input type="hidden" name="csrf_token" value="<?=e($csrf)?>"><input type="hidden" name="action" value="<?=$editing?'update':'create'?>">
    <?php if($editing): ?><input type="hidden" name="id" value="<?=(int)$editing['id']?>"><?php endif; ?>
    <label>Nom d'utilisateur<input name="username" required minlength="3" maxlength="50" pattern="[A-Za-zÀ-ÿ0-9_-]{3,50}" value="<?=e($editing['username']??'')?>" style="display:block;width:100%;padding:10px;border:1px solid #ccd8ce;border-radius:7px"></label>
    <label>Email<input name="email" type="email" required maxlength="150" value="<?=e($editing['email']??'')?>" style="display:block;width:100%;padding:10px;border:1px solid #ccd8ce;border-radius:7px"></label>
    <label>Rôle<select name="role" required style="display:block;width:100%;padding:10px;border:1px solid #ccd8ce;border-radius:7px"><option value="agriculteur" <?=($editing['role']??'agriculteur')==='agriculteur'?'selected':''?>>Agriculteur</option><option value="admin" <?=($editing['role']??'')==='admin'?'selected':''?>>Administrateur</option></select></label>
    <label>Mot de passe <?=$editing?'(laisser vide pour conserver)':''?><input name="password" type="password" <?=$editing?'':'required'?> minlength="8" autocomplete="new-password" style="display:block;width:100%;padding:10px;border:1px solid #ccd8ce;border-radius:7px"></label>
    <div><button class="primary-btn" type="submit"><?=$editing?'Enregistrer':'Ajouter'?></button> <?php if($editing): ?><a class="outline-btn" href="index.php?page=admin-users">Annuler</a><?php endif; ?></div>
  </form>
  <h2>Liste des utilisateurs</h2><div class="table-scroll"><table class="data-table"><thead><tr><th>ID</th><th>Nom</th><th>Email</th><th>Rôle</th><th>Créé le</th><th>Actions</th></tr></thead><tbody>
  <?php foreach($users as $user): ?><tr><td><?=(int)$user['id']?></td><td><?=e($user['username'])?></td><td><?=e($user['email'])?></td><td><span class="tag"><?=e($user['role'])?></span></td><td><?=e((string)$user['created_at'])?></td><td><div class="actions"><a class="outline-btn" href="index.php?page=admin-users&amp;edit=<?=(int)$user['id']?>">Modifier</a><form method="post" action="index.php?page=admin-users" onsubmit="return confirm('Supprimer cet utilisateur ?')"><input type="hidden" name="csrf_token" value="<?=e($csrf)?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$user['id']?>"><button class="danger-btn" type="submit" <?=((int)$user['id']===(int)$_SESSION['user_id'])?'disabled title="Votre compte actuel"':''?>>Supprimer</button></form></div></td></tr><?php endforeach; ?>
  <?php if(!$users): ?><tr><td colspan="6">Aucun utilisateur enregistré.</td></tr><?php endif; ?></tbody></table></div>
</section>
