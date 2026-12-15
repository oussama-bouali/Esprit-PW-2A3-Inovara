<?php
$parcelles = $data['parcelles'] ?? [];
$cultures = $data['cultures'] ?? [];
$plans = $data['plans'] ?? [];
$depenses = $data['depenses'] ?? [];
$equipements = $data['equipements'] ?? [];
$annonces = $data['annonces'] ?? [];
$elevageKpis = $data['elevage_kpis'] ?? ['total_heads' => 0, 'total_lots' => 0];
$totalHeads = (int) ($elevageKpis['total_heads'] ?? 0);
$totalLots = (int) ($elevageKpis['total_lots'] ?? 0);
$activePlans = count(array_filter($plans, static fn(array $plan): bool => ($plan['statut'] ?? '') === 'Actif'));
$totalDepenses = array_sum(array_map(static fn(array $d): float => (float) ($d['montant'] ?? 0), $depenses));

$spaceName = 'Espace agriculteur';
$heading = 'Mon exploitation,';
$accent = 'en un regard.';
$intro = 'Retrouvez en temps réel vos parcelles, votre élevage, vos plans d’irrigation, vos équipements et le suivi financier de votre exploitation.';
$actionRoute = count($parcelles) > 0 ? 'parcelles' : 'ajouter-parcelle';
$actionLabel = count($parcelles) > 0 ? 'Voir mes parcelles' : 'Ajouter ma première parcelle';
$photo = 'Vallée agricole et oliveraie ensoleillée.png';
$photoAlt = 'Vallée tunisienne bordée d’oliviers au soleil';
$metrics = [
    'Parcelles enregistrées' => count($parcelles),
    'Cultures suivies' => count($cultures),
    'Têtes d’élevage' => $totalHeads,
    'Plans d’irrigation actifs' => $activePlans,
];
$toolsTitle = 'Mes modules agricoles';
$cards = [
    ['parcelles', 'Parcelles et cultures', count($parcelles) > 0 ? count($parcelles) . ' parcelle(s) et ' . count($cultures) . ' culture(s) actives.' : 'Enregistrez vos parcelles, cultures et superficies.', 'parcelles-cultures-agrigreen.jpg'],
    ['irrigation', 'Irrigation', count($plans) > 0 ? $activePlans . ' plan(s) actif(s) sur ' . count($plans) . ' plan(s) suivi(s).' : 'Planifiez et suivez l’irrigation de vos parcelles.', 'irrigation-agrigreen.jpg'],
    ['residus', 'Résidus agricoles', count($annonces) > 0 ? count($annonces) . ' annonce(s) enregistrée(s).' : 'Publiez vos résidus et gérez les demandes de valorisation.', 'residus-agricoles-agrigreen.jpg'],
    ['conseils', 'Conseils écologiques', 'Parcourir les conseils publiés sur les sols, l’eau et les cultures.', 'conseils-ecologiques-agrigreen.jpg'],
    ['equipements', 'Équipements agricoles', count($equipements) > 0 ? count($equipements) . ' équipement(s) suivi(s) dans votre parc.' : 'Enregistrez votre matériel et son calendrier de maintenance.', 'Atelier agricole sous l’olivier.png'],
    ['depenses', 'Dépenses agricoles', count($depenses) > 0 ? number_format($totalDepenses, 2, ',', ' ') . ' DT sur ' . count($depenses) . ' dépense(s).' : 'Suivez vos charges agricoles et votre budget mensuel.', 'Gestion des dépenses agricoles au champ.png'],
];
$storeSpotlight = true;
$livestockSpotlight = [
    'heads' => $totalHeads,
    'lots' => $totalLots,
    'vet' => (int) ($elevageKpis['total_vet'] ?? 0),
];
$forumKpis = $data['forum_kpis'] ?? ['total_topics' => 0, 'total_replies' => 0, 'resolved_topics' => 0];
$forumSpotlight = [
    'topics' => (int) ($forumKpis['total_topics'] ?? 0),
    'replies' => (int) ($forumKpis['total_replies'] ?? 0),
    'resolved' => (int) ($forumKpis['resolved_topics'] ?? 0),
    'recent' => $data['forum_recent'] ?? [],
];
require __DIR__ . '/../../workspace/overview.php';
