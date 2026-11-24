<script src="public/js/module-c-validation.js" defer></script>
<section class="hero" data-hero="residus">
  <div class="eyebrow">Accueil › Résidus</div>
  <h1>Valorisation des résidus agricoles</h1>
  <p>Proposez des résidus disponibles et échangez avec d’autres agriculteurs.</p>
</section>
<?php
$statuts = [
    'publiee' => 'Publiée', 'fermee' => 'Fermée', 'masquee' => 'Masquée',
    'en_attente' => 'En attente', 'acceptee' => 'Acceptée', 'refusee' => 'Refusée', 'annulee' => 'Annulée',
];
$formAction = e(route('residus'));
$champsAnnonce = static function (?AnnonceResidu $annonce): void {
    $champs = [
        ['titre', 'Titre', 150, $annonce?->getTitre()],
        ['type', 'Type de résidu', 100, $annonce?->getTypeResidu()],
        ['localisation', 'Localisation', 150, $annonce?->getLocalisation()],
        ['quantite', 'Quantité', 13, $annonce?->getQuantite()],
    ];
    if ($annonce === null) {
        $champs[] = ['unite', 'Unité (ex. kg)', 20, null];
    }
    foreach ($champs as [$name, $label, $max, $value]): ?>
      <label class="form-control"><?=e($label)?>
        <input name="<?=e($name)?>" maxlength="<?=$max?>" value="<?=e($value)?>" required
          <?php if ($name === 'quantite'): ?>inputmode="decimal" pattern="[0-9]{1,9}([.,][0-9]{1,3})?"<?php endif; ?>>
      </label>
    <?php endforeach;
};
?>
<?php if ($data['flash']): ?>
  <p class="sheet" role="<?=$data['flash']['ok'] ? 'status' : 'alert'?>"><?=e($data['flash']['message'])?></p>
<?php endif; ?>

<section class="sheet">
  <div class="section-heading">
    <div><h2 class="section-title">Annonces de résidus agricoles</h2><p class="subtitle">Publication, consultation et demandes.</p></div>
    <a class="primary-btn" href="#publication-residu">＋ Publier une annonce</a>
  </div>
  <?php if (!$data['annonces']): ?><p>Aucune annonce disponible.</p><?php endif; ?>
  <div class="three-grid">
    <?php foreach (array_values($data['annonces']) as $i => ['annonce' => $a, 'nom' => $nom]): ?>
      <?php $img = ['11_recyclage.png', '04_recyclage.png', '13_feuille_verte.png'][$i % 3]; ?>
      <article class="mini-item">
        <div class="card-thumb-wrap"><img class="card-thumb" src="public/img/<?=e($img)?>" alt=""></div>
        <div class="mini-icon" aria-hidden="true">♻</div>
        <h3><?=e($a->getTitre())?></h3>
        <div class="card-tags"><span class="tag"><?=e($a->getTypeResidu())?></span><span class="tag"><?=e($a->getLocalisation())?></span></div>
        <p><strong><?=e($a->getQuantite())?> <?=e($a->getUnite())?></strong> · <?=e($nom)?></p>
        <form method="post" data-residu-form action="<?=$formAction?>" data-available="<?=e($a->getQuantite())?>">
          <input type="hidden" name="csrf" value="<?=e($data['csrf'])?>">
          <input type="hidden" name="id" value="<?=$a->getIdAnnonce()?>">
          <label class="form-control">Quantité souhaitée (<?=e($a->getUnite())?>)
            <input name="quantite" inputmode="decimal" maxlength="13" pattern="[0-9]{1,9}([.,][0-9]{1,3})?">
          </label>
          <label class="form-control">Message facultatif <textarea name="message" maxlength="2000" rows="2"></textarea></label>
          <div class="form-foot"><button class="outline-btn" name="action" value="envoyer">Envoyer une demande</button></div>
        </form>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<section class="sheet" id="publication-residu">
  <h2 class="section-title">Publier une annonce</h2>
  <form method="post" data-residu-form action="<?=$formAction?>">
    <input type="hidden" name="csrf" value="<?=e($data['csrf'])?>">
    <div class="two-grid"><?php $champsAnnonce(null); ?></div>
    <div class="form-foot"><button class="primary-btn" name="action" value="publier">Publier</button></div>
  </form>
</section>

<section class="sheet">
  <h2 class="section-title">Mes annonces</h2>
  <?php if (!$data['mes_annonces']): ?><p>Vous n’avez encore publié aucune annonce.</p><?php endif; ?>
  <div class="two-grid">
    <?php foreach ($data['mes_annonces'] as ['annonce' => $a]): ?>
      <article class="mini-item">
        <h3><?=e($a->getTitre())?></h3>
        <span class="status"><?=e($statuts[$a->getStatut()])?></span>
        <p><?=e($a->getTypeResidu())?> · <?=e($a->getLocalisation())?> · <?=e($a->getQuantite())?> <?=e($a->getUnite())?></p>
        <?php if ($a->getStatut() === 'publiee'): ?>
          <details>
            <summary>Modifier l’annonce</summary>
            <form method="post" data-residu-form action="<?=$formAction?>">
              <input type="hidden" name="csrf" value="<?=e($data['csrf'])?>">
              <input type="hidden" name="id" value="<?=$a->getIdAnnonce()?>">
              <div class="two-grid"><?php $champsAnnonce($a); ?></div>
              <div class="form-foot"><button class="outline-btn" name="action" value="modifier">Enregistrer</button></div>
            </form>
          </details>
          <form method="post" data-residu-form action="<?=$formAction?>" class="form-foot">
            <input type="hidden" name="csrf" value="<?=e($data['csrf'])?>">
            <input type="hidden" name="id" value="<?=$a->getIdAnnonce()?>">
            <button class="danger-btn" name="action" value="fermer">Fermer l’annonce</button>
          </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<div class="two-grid">
  <?php foreach (['envoyees' => 'Demandes envoyées', 'recues' => 'Demandes reçues'] as $liste => $heading): ?>
    <section class="sheet">
      <h2 class="section-title"><?=e($heading)?></h2>
      <?php if (!$data[$liste]): ?><p>Aucune demande.</p><?php endif; ?>
      <?php foreach ($data[$liste] as $row): ?>
        <?php $d = $row['demande']; $recue = $liste === 'recues'; ?>
        <article class="mini-item">
          <h3><?=e($row['titre'])?></h3>
          <?php if ($recue): ?><p>Demandeur · <?=e($row['nom'])?></p><?php endif; ?>
          <p><?=e($d->getQuantiteSouhaitee() === null ? 'Quantité non précisée' : $d->getQuantiteSouhaitee() . ' ' . $row['unite'])?></p>
          <?php if ($d->getMessage() !== ''): ?><p><?=e($d->getMessage())?></p><?php endif; ?>
          <span class="status <?=$d->getStatut() === 'en_attente' ? 'warning' : ''?>"><?=e($statuts[$d->getStatut()])?></span>
          <p class="fine">Envoyée le <?=e($d->getDateEnvoi()->format('d/m/Y H:i'))?>
            <?php if ($d->getDateReponse()): ?> · Traitée le <?=e($d->getDateReponse()->format('d/m/Y H:i'))?><?php endif; ?>
          </p>
          <?php if ($d->getStatut() === 'en_attente'): ?>
            <form method="post" data-residu-form action="<?=$formAction?>" class="form-foot">
              <input type="hidden" name="csrf" value="<?=e($data['csrf'])?>">
              <input type="hidden" name="id" value="<?=$d->getIdDemande()?>">
              <?php if ($recue): ?>
                <?php if ($row['statut_annonce'] === 'publiee'): ?>
                  <button class="outline-btn" name="action" value="accepter">Accepter</button>
                <?php endif; ?>
                <button class="danger-btn" name="action" value="refuser">Refuser</button>
              <?php else: ?>
                <button class="ghost-btn" name="action" value="annuler">Annuler ma demande</button>
              <?php endif; ?>
            </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </section>
  <?php endforeach; ?>
</div>
