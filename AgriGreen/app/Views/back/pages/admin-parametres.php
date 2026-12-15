<section class="dash-heading"><div><h1>Paramètres</h1><p>Configuration du compte administrateur et préférences du système</p></div></section>
<section class="dash-card">
  <div class="dash-card-header"><h2>Compte administrateur</h2></div>
  <?php $account=currentAccount(); ?>
  <dl class="dash-health-list">
    <div><span>Nom</span><strong><?=e($account['name'])?></strong></div>
    <div><span>E-mail</span><strong><?=e($account['email'])?></strong></div>
    <div><span>Rôle</span><strong>Administrateur</strong></div>
  </dl>
  <p><a class="outline-btn" href="<?=route('admin-utilisateurs')?>">Gérer les comptes</a></p>
</section>
