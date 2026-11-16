<section class="hero" data-hero="conseils">
  <div class="eyebrow">Administration › Articles</div>
  <h1>Conseils écologiques</h1>
  <p>Rédigez, publiez et gérez les guides de bonnes pratiques agricoles diffusés aux exploitants.</p>
</section>

<section class="sheet">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Gestion des articles</h2>
      <p class="subtitle">Inventaire des publications éditoriales</p>
    </div>
    <button class="primary-btn" data-demo>＋ Créer un article</button>
  </div>

  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Aperçu</th>
          <th>Article</th>
          <th>Catégorie</th>
          <th>Statut</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $adminArticles = [
          ['Économie d’eau et goutte-à-goutte','Irrigation','Publié','03_eau.png'],
          ['Compostage des résidus végétaux','Compostage','Brouillon','04_recyclage.png'],
          ['Limiter l’érosion des sols','Sols','Publié','05_feuille.png']
        ];
        foreach($adminArticles as $a): ?>
        <tr>
          <td style="width:65px">
            <img src="public/img/<?=$a[3]?>" alt="<?=e($a[0])?>" style="width:48px;height:38px;object-fit:cover;border-radius:8px">
          </td>
          <td><strong><?=e($a[0])?></strong></td>
          <td><span class="tag"><?=e($a[1])?></span></td>
          <td><span class="status <?=($a[2]==='Publié'?'':'warning')?>"><?=e($a[2])?></span></td>
          <td>
            <div class="actions">
              <button class="outline-btn" data-demo>Modifier</button>
              <button class="ghost-btn" data-demo>Publier / Dépublier</button>
              <button class="danger-btn" data-delete="<?=e($a[0])?>">Supprimer</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
