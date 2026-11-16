<section class="hero" data-hero="depenses">
  <div class="eyebrow">Administration › Dépenses</div>
  <h1>Catégories de dépenses</h1>
  <p>Paramétrez les postes comptables et catégories analytiques pour les exploitations.</p>
</section>

<section class="sheet">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Nomenclature des dépenses</h2>
      <p class="subtitle">Liste des rubriques budgétaires standard</p>
    </div>
    <button class="primary-btn" data-demo>＋ Ajouter une catégorie</button>
  </div>

  <div class="table-scroll">
    <table class="data-table">
      <thead>
        <tr>
          <th>Catégorie</th>
          <th>Description</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach([['Carburant','Dépenses liées au carburant pour engins et tracteurs'],['Eau','Eau de forage et redevances de syndicats d\'irrigation'],['Engrais','Fertilisants organiques, compost et amendements'],['Entretien','Maintenance préventive et curative du matériel']] as $a): ?>
        <tr>
          <td><span class="tag" style="font-size:12px;padding:6px 12px"><?=e($a[0])?></span></td>
          <td><?=e($a[1])?></td>
          <td>
            <div class="actions">
              <button class="outline-btn" data-demo>Modifier</button>
              <button class="danger-btn" data-delete="<?=e($a[0])?>">Supprimer</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
