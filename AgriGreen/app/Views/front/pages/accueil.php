<section class="hero"><img class="hero-feature-img" src="public/img/01_tablette_recadree.png" alt="Tablette AgriGreen"><div class="eyebrow">Une plateforme pensée pour l'agriculture tunisienne</div><h1>Une agriculture plus intelligente et durable</h1><p>Gérez vos parcelles, planifiez l'irrigation, valorisez les résidus et maîtrisez vos dépenses dans un seul espace dédié aux exploitants tunisiens.</p><div class="form-foot"><a class="primary-btn" href="<?=route('parcelles')?>">Explorer AgriGreen →</a><a class="ghost-btn" href="<?=route('admin')?>">Voir le Back Office (démo)</a></div></section>

<div class="kpi-grid">
  <div class="kpi"><div class="kpi-icon">▦</div><div><strong>3</strong><span>Parcelles suivies</span></div></div>
  <div class="kpi"><div class="kpi-icon">💧</div><div><strong>-25%</strong><span>Consommation d'eau ciblée</span></div></div>
  <div class="kpi"><div class="kpi-icon">♻</div><div><strong>1,35 t</strong><span>Résidus revalorisés</span></div></div>
  <div class="kpi"><div class="kpi-icon">🌱</div><div><strong>8,5 ha</strong><span>Terres durables</span></div></div>
</div>

<div class="section-heading" style="margin-top:28px">
  <div>
    <h2 class="section-title">Modules de gestion agricole</h2>
    <p class="subtitle">Accédez directement aux différents outils de votre exploitation.</p>
  </div>
</div>

<div class="three-grid">
<?php
$tiles = [
  ['▦','Gestion des parcelles','Organisez vos terres, analysez les sols et planifiez vos cultures.','parcelles','02_parcelles.png'],
  ['💧','Suivi de l\'irrigation','Optimisez l\'arrosage goutte-à-goutte et préservez les ressources.','irrigation','08_irrigation.png'],
  ['♻','Valorisation des résidus','Publiez des annonces et échangez pailles et branchages.','residus','09_residus_agricoles.png'],
  ['☘','Conseils écologiques','Consultez les guides pratiques pour une agriculture pérenne.','conseils','10_conseils_ecologiques.png'],
  ['⚙','Équipements agricoles','Suivez le carnet d\'entretien de vos tracteurs et motopompes.','equipements','14_tracteur_agricole.png'],
  ['◉','Dépenses agricoles','Pilotez les coûts de carburant, semences et fertilisants.','depenses','07_monnaie.png']
];
foreach($tiles as $tile): ?>
<a class="mini-item" href="<?=route($tile[3])?>"><div class="card-thumb-wrap"><img class="card-thumb" src="public/img/<?=$tile[4]?>" alt="<?=e($tile[1])?>"></div><span class="mini-icon"><?=$tile[0]?></span><h3><?=e($tile[1])?></h3><p><?=e($tile[2])?></p><span class="fine" style="display:block;margin-top:14px;color:#1a8c43;font-weight:850">Découvrir le module →</span></a><?php endforeach; ?>
</div>

<div class="sheet" style="margin-top:32px;padding:32px;background:linear-gradient(135deg,#ffffff 0%,#f5faf6 100%);border:1px solid #dcebe1">
  <div style="display:grid;grid-template-columns:1.2fr 0.8fr;gap:28px;align-items:center" class="panel-grid">
    <div>
      <span class="tag" style="background:#e4f5e7;color:#18683b;margin-bottom:10px">Territoire & Proximité</span>
      <h2 style="font-size:26px;color:#0c3e2d;margin:6px 0 12px;font-family:'Playfair Display',serif">Une solution conçue pour les agriculteurs de Tunisie</h2>
      <p style="color:#4a685b;font-size:14.5px;line-height:1.65;margin-bottom:18px">De la vallée de la Medjerda au Cap Bon et au Sahel, AgriGreen accompagne les agriculteurs dans la transition agro-écologique : réduction du stress hydrique, valorisation des sous-produits de l'olivier et gestion raisonnée des sols.</p>
      <div style="display:flex;gap:18px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:10px"><span style="font-size:22px">🫒</span><div><strong style="font-size:14px;color:#103c31;display:block">Oléiculture</strong><span class="fine">Taille & broyage</span></div></div>
        <div style="display:flex;align-items:center;gap:10px"><span style="font-size:22px">💧</span><div><strong style="font-size:14px;color:#103c31;display:block">Économie d'eau</strong><span class="fine">Goutte-à-goutte</span></div></div>
        <div style="display:flex;align-items:center;gap:10px"><span style="font-size:22px">🚜</span><div><strong style="font-size:14px;color:#103c31;display:block">Entraide</strong><span class="fine">Partage matériel</span></div></div>
      </div>
    </div>
    <div style="display:flex;gap:14px;justify-content:center;align-items:center">
      <img src="public/img/16_agriculteurs.png" alt="Agriculteurs tunisiens" style="width:55%;border-radius:18px;box-shadow:0 8px 24px rgba(0,0,0,.08);object-fit:cover;height:220px">
      <img src="public/img/15_carte_tunisie.png" alt="Carte de la Tunisie" style="width:40%;border-radius:18px;object-fit:contain;max-height:220px;filter:drop-shadow(0 4px 12px rgba(0,0,0,.06))">
    </div>
  </div>
</div>

<p class="fine" style="margin-top:22px;text-align:center">Prototype pédagogique Technologies Web 2A — Données fictives illustratives.</p>
