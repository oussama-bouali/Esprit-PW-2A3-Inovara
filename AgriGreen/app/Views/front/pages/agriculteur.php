<?php
$parcelles = $data['parcelles'] ?? [];
$cultures = $data['cultures'] ?? [];
$plans = $data['plans'] ?? [];
$depenses = $data['depenses'] ?? [];
$equipements = $data['equipements'] ?? [];
$annonces = $data['annonces'] ?? [];
$activePlans = count(array_filter($plans, static fn(array $plan): bool => ($plan['statut'] ?? '') === 'Actif'));
$totalDepenses = array_sum(array_map(static fn(array $d): float => (float) ($d['montant'] ?? 0), $depenses));

$spaceName = 'Espace agriculteur';
$heading = 'Mon exploitation,';
$accent = 'en un regard.';
$intro = 'Retrouvez en temps réel vos parcelles, vos plans d’irrigation, vos équipements et le suivi financier de votre exploitation.';
$actionRoute = count($parcelles) > 0 ? 'parcelles' : 'ajouter-parcelle';
$actionLabel = count($parcelles) > 0 ? 'Voir mes parcelles' : 'Ajouter ma première parcelle';
$photo = 'Vallée agricole et oliveraie ensoleillée.png';
$photoAlt = 'Vallée tunisienne bordée d’oliviers au soleil';
$metrics = [
    'Parcelles enregistrées' => count($parcelles),
    'Cultures suivies' => count($cultures),
    'Plans d’irrigation actifs' => $activePlans,
];
$toolsTitle = 'Mes modules agricoles';
$cards = [
    ['parcelles', 'Parcelles et cultures', count($parcelles) > 0 ? count($parcelles) . ' parcelle(s) et ' . count($cultures) . ' culture(s) actives.' : 'Enregistrez vos parcelles, cultures et superficies.', 'Paysage agricole tunisien ensoleillé.png'],
    ['irrigation', 'Irrigation', count($plans) > 0 ? $activePlans . ' plan(s) actif(s) sur ' . count($plans) . ' plan(s) suivi(s).' : 'Planifiez et suivez l’irrigation de vos parcelles.', 'Ferme méditerranéenne irriguée sous le soleil.png'],
    ['residus', 'Résidus agricoles', count($annonces) > 0 ? count($annonces) . ' annonce(s) enregistrée(s).' : 'Publiez vos résidus et gérez les demandes de valorisation.', 'Gestion des résidus agricoles à l’oliveraie.png'],
    ['conseils', 'Conseils écologiques', 'Parcourir les conseils publiés sur les sols, l’eau et les cultures.', 'Conseils agricoles au cœur de l’oliveraie.png'],
    ['equipements', 'Équipements agricoles', count($equipements) > 0 ? count($equipements) . ' équipement(s) suivi(s) dans votre parc.' : 'Enregistrez votre matériel et son calendrier de maintenance.', 'Atelier agricole sous l’olivier.png'],
    ['depenses', 'Dépenses agricoles', count($depenses) > 0 ? number_format($totalDepenses, 2, ',', ' ') . ' DT sur ' . count($depenses) . ' dépense(s).' : 'Suivez vos charges agricoles et votre budget mensuel.', 'Gestion des dépenses agricoles au champ.png'],
];
require __DIR__ . '/../../workspace/overview.php';
?>
<section class="store-spotlight" aria-labelledby="store-spotlight-title">
  <div class="store-spotlight-copy">
    <span class="store-spotlight-badge"><span></span>AgriGreen Store · Espace Marketplace Indépendant</span>
    <h2 id="store-spotlight-title">Boutique agricole AgriGreen</h2>
    <p>Un espace dédié et indépendant de vos modules de gestion pour acheter, vendre et échanger directement avec la communauté agricole tunisienne.</p>
    <div class="store-spotlight-tags" aria-hidden="true">
      <span>Animaux &amp; Élevage</span>
      <span>Véhicules &amp; Matériel</span>
      <span>Cultures &amp; Récoltes</span>
      <span>Semences &amp; Équipements</span>
    </div>
    <a class="store-spotlight-cta" href="<?= route('boutique') ?>">
      <span>Accéder à la Boutique</span>
      <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
    </a>
  </div>
  <figure class="store-spotlight-media">
    <img src="public/stitch/assets/images/boutique-agrigreen.jpg" alt="AgriGreen Store — Achetez, Vendez, Échangez" loading="lazy">
  </figure>
</section>
