<?php
declare(strict_types=1);

/**
 * Peuple la table articles avec 6 guides agroécologiques tunisiens authentiques si la table est vide.
 * Idempotent : n'insère rien si des articles existent déjà.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

$db = database();
$existing = (int) $db->query('SELECT COUNT(*) FROM articles')->fetchColumn();
if ($existing > 0) {
    echo "Articles déjà présents ($existing). Aucun ajout.\n";
    exit(0);
}

$adminId = (int) ($db->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1);
$catRows = $db->query('SELECT id, nom FROM categories_conseils')->fetchAll();
$catMap = [];
foreach ($catRows as $r) {
    $catMap[$r['nom']] = (int) $r['id'];
}

$guides = [
    [
        'titre' => 'Optimiser l’irrigation goutte-à-goutte pour l’olivier en climat semi-aride',
        'categorie' => 'Irrigation',
        'views' => 48,
        'contenu' => "En Tunisie, l'irrigation localisée (goutte-à-goutte) permet de réduire jusqu'à 45 % la consommation d'eau tout en améliorant la régularité de la récolte d'olives.\n\n1. Fréquence et horaires : privilégiez des apports fractionnés tôt le matin ou en fin de journée pour limiter l'évaporation estivale.\n2. Positionnement des goutteurs : placez les rampes à la limite de la frondaison, là où les racines actives absorbent le mieux l'humidité.\n3. Entretien des filtres : nettoyez les filtres à disques ou à tamis chaque semaine afin d'éviter le colmatage par le calcaire.\n4. Suivi du débit : contrôlez régulièrement vos volumes enregistrés dans le module Irrigation d'AgriGreen pour ajuster la durée selon les stades critiques (floraison, nouaison et grossissement du fruit).",
    ],
    [
        'titre' => 'Transformer les grignons d’olive et tailles en compost agricole fertile',
        'categorie' => 'Compostage',
        'views' => 36,
        'contenu' => "Les sous-produits oléicoles (grignons, feuilles et bois de taille broyé) représentent une richesse organique majeure pour régénérer les sols tunisiens.\n\n1. Équilibre Carbone / Azote : mélangez 60 % de matières carbonées (bois broyé, paille, feuilles sèches) avec 40 % de matières riches en azote (fumier bien mûr ou résidus verts).\n2. Humidification et aération : maintenez une humidité semblable à une éponge essorée et retournez l'andain toutes les 3 à 4 semaines pour assurer la montée en température (55–65 °C) qui élimine les graines d'adventices.\n3. Maturation : au bout de 4 à 6 mois, vous obtenez un humus noir à odeur de sous-bois, prêt à être épandu à raison de 10 à 15 tonnes par hectare avant les pluies d'automne.",
    ],
    [
        'titre' => 'Couvert végétal et non-labour : protéger la fertilité des sols méditerranéens',
        'categorie' => 'Sol',
        'views' => 29,
        'contenu' => "Le labour profond répété expose les sols secs à l'érosion hydrique et éolienne tout en accélérant la perte de matière organique.\n\n1. Semis direct et travail superficiel : privilégiez un griffage léger en surface qui préserve la vie microbienne et les vers de terre.\n2. Couverts d'hiver : semez un mélange vesce-avoine ou féverole entre les rangs d'arbres fruitiers pour fixer l'azote atmosphérique et retenir les eaux de pluie.\n3. Paillage organique : laissez les résidus broyés en surface afin de conserver la fraîcheur du sol de 3 à 5 °C en plein été et réduire la levée des mauvaises herbes.",
    ],
    [
        'titre' => 'Rotation des cultures céréalières et légumineuses pour limiter les engrais chimiques',
        'categorie' => 'Agroécologie',
        'views' => 41,
        'contenu' => "Alterner blé dur, orge et légumineuses (pois chiche, fève, lentille, sulla) casse naturellement le cycle des maladies fongiques et enrichit la parcelle.\n\n1. Fixation symbiotique de l'azote : une culture de légumineuses laisse entre 40 et 70 unités d'azote disponible pour la céréale suivante.\n2. Gestion des adventices : l'alternance de dates de semis et de familles botaniques réduit fortement la dépendance aux herbicides.\n3. Planification parcellaire : suivez vos rotations saison par saison dans le module Parcelles & Cultures afin d'éviter la monoculture sur un même terrain.",
    ],
    [
        'titre' => 'Installer des haies brise-vent et bandes fleuries pour favoriser les pollinisateurs',
        'categorie' => 'Biodiversité',
        'views' => 22,
        'contenu' => "La biodiversité fonctionnelle autour de vos parcelles est votre meilleure alliée contre les ravageurs et les vents chauds (sirocco).\n\n1. Haies composites locales : associez romarin, caroubier, grenadier, figuier de Barbarie et cyprès pour briser le vent et abriter les auxiliaires (coccinelles, chrysopes, oiseaux insectivores).\n2. Bandes mellifères : semez coriandre, phacélie et trèfle en bordure de verger pour soutenir les abeilles et augmenter le taux de pollinisation des cultures maraîchères et arboricoles.\n3. Réduction des traitements : préservez toujours des zones refuges non traitées pour permettre le retour rapide des prédateurs naturels.",
    ],
    [
        'titre' => 'Récupération des eaux pluviales et gestion des bassins de stockage à la ferme',
        'categorie' => 'Irrigation',
        'views' => 31,
        'contenu' => "Dans les régions à pluviométrie irrégulière, capter les pluies d'automne et d'hiver sécurise les apports d'eau critiques du printemps.\n\n1. Collecte de toiture et ruissellement : orientez les gouttières des hangars et les fossés en courbes de niveau vers une citerne ou un bassin géomembrane.\n2. Limitation de l'évaporation : installez un ombrière légère ou des flotteurs au-dessus des bassins ouverts pour économiser jusqu'à 30 % du volume stocké.\n3. Filtration avant injection : prévoyez un bac de décantation en amont de la pompe afin de prolonger la durée de vie de vos équipements d'irrigation.",
    ],
];

$stmt = $db->prepare(
    "INSERT INTO articles (titre, categorie, categorie_id, contenu, image_path, auteur_id, statut, views)
     VALUES (?, ?, ?, ?, NULL, ?, 'Publié', ?)"
);

foreach ($guides as $g) {
    $catId = $catMap[$g['categorie']] ?? null;
    $stmt->execute([$g['titre'], $g['categorie'], $catId, $g['contenu'], $adminId, $g['views']]);
}

echo "6 guides écologiques tunisiens publiés avec succès.\n";
