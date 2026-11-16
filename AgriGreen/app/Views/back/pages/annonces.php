<section class="hero" data-hero="residus">
  <div class="eyebrow">Administration › Résidus</div>
  <h1>Modération des annonces</h1>
  <p>Contrôlez et modérez les publications de résidus agricoles des exploitants.</p>
</section>

<section class="sheet">
  <div class="section-heading">
    <div>
      <h2 class="section-title">Annonces à modérer</h2>
      <p class="subtitle">Validation de la conformité des offres de sous-produits organiques</p>
    </div>
    <input class="field-search" data-target="#admin-annonces-table" placeholder="Rechercher une annonce…">
  </div>

  <div class="table-scroll">
    <table class="data-table" id="admin-annonces-table">
      <thead>
        <tr>
          <th>Annonce</th>
          <th>Origine</th>
          <th>Quantité</th>
          <th>Statut</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($data['annonces'] as $a): ?>
        <tr>
          <td>
            <strong><?=e($a['titre'])?></strong>
            <div class="fine">Type : <?=e($a['type'])?></div>
          </td>
          <td>📍 <?=e($a['origine'])?></td>
          <td><strong><?=e($a['qte'])?></strong></td>
          <td>
            <span class="status <?=($a['etat']==='Publiée'?'':'warning')?>"><?=e($a['etat'])?></span>
          </td>
          <td>
            <div class="actions">
              <button class="danger-btn" data-demo>Masquer</button>
              <button class="outline-btn" data-demo>Rétablir</button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
