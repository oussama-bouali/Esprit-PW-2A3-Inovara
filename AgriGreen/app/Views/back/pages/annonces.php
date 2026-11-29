<script src="public/js/module-c-validation.js" defer></script>
<section class="hero" data-hero="residus">
  <div class="eyebrow">Administration › Résidus</div>
  <h1>Modération des annonces</h1>
  <p>Contrôlez et modérez les publications de résidus agricoles des exploitants.</p>
</section>
<?php
$statuts = ['publiee' => 'Publiée', 'fermee' => 'Fermée', 'masquee' => 'Masquée'];
$filtre = $_GET['statut'] ?? '';
if (!is_string($filtre) || !isset($statuts[$filtre])) {
    $filtre = '';
}
$annonces = array_filter($data['annonces'], static fn ($row) =>
    $filtre === '' || $row['annonce']->getStatut() === $filtre);
?>
<section class="sheet">
  <?php if ($data['flash']): ?>
    <p role="<?=$data['flash']['ok'] ? 'status' : 'alert'?>"><?=e($data['flash']['message'])?></p>
  <?php endif; ?>
  <div class="section-heading">
    <div><h2 class="section-title">Annonces à modérer</h2></div>
    <input class="field-search" data-target="#admin-annonces-table" aria-label="Rechercher une annonce" placeholder="Rechercher une annonce…">
  </div>

  <form method="get" action="index.php" class="form-foot">
    <input type="hidden" name="page" value="admin-annonces">
    <label>Statut
      <select name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach ($statuts as $code => $label): ?>
          <option value="<?=e($code)?>" <?=$filtre === $code ? 'selected' : ''?>><?=e($label)?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="outline-btn">Filtrer</button>
  </form>

  <div class="table-scroll">
    <table class="data-table" id="admin-annonces-table">
      <thead><tr><th>Annonce</th><th>Origine</th><th>Quantité</th><th>Statut</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if (!$annonces): ?><tr><td colspan="5">Aucune annonce pour ce statut.</td></tr><?php endif; ?>
        <?php foreach ($annonces as ['annonce' => $a, 'nom' => $nom]): ?>
          <?php $statut = $a->getStatut(); ?>
          <tr>
            <td>
              <strong><?=e($a->getTitre())?></strong>
              <div class="fine"><?=e($a->getTypeResidu())?> · <?=e($nom)?></div>
            </td>
            <td>📍 <?=e($a->getLocalisation())?></td>
            <td><strong><?=e($a->getQuantite())?> <?=e($a->getUnite())?></strong></td>
            <td><span class="status <?=$statut === 'publiee' ? '' : 'warning'?>"><?=e($statuts[$statut])?></span></td>
            <td>
              <?php if ($statut !== 'fermee'): ?>
                <form class="actions" method="post" data-residu-form action="<?=e(route('admin-annonces'))?>">
                  <input type="hidden" name="csrf" value="<?=e($data['csrf'])?>">
                  <input type="hidden" name="id" value="<?=$a->getIdAnnonce()?>">
                  <?php if ($statut === 'publiee'): ?>
                    <button class="danger-btn" name="action" value="masquer">Masquer</button>
                  <?php else: ?>
                    <button class="outline-btn" name="action" value="retablir">Rétablir</button>
                  <?php endif; ?>
                </form>
              <?php else: ?>—<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
