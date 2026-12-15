<?php
declare(strict_types=1);

/**
 * Peuple de manière idempotente les guides de Santé Animale (ex. Langue bleue / Bluetongue,
 * Entérotoxémie, Parasitoses, Mammite) et Santé des Plantes (Œil de paon, Mildiou/Oïdium, Tuta absoluta)
 * dans la bibliothèque Conseils Écologiques (tables categories_conseils & articles).
 */
function seedConseilsSante(PDO $db): int
{
    foreach (['Santé animale', 'Santé des plantes'] as $catName) {
        $db->prepare('INSERT IGNORE INTO categories_conseils (nom) VALUES (?)')->execute([$catName]);
    }

    $catRows = $db->query('SELECT id, nom FROM categories_conseils')->fetchAll();
    $catMap = [];
    foreach ($catRows as $r) {
        $catMap[$r['nom']] = (int) $r['id'];
    }
    $adminId = (int) ($db->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1")->fetchColumn() ?: 1);

    $guides = [
        [
            'titre' => 'Fièvre catarrhale ovine (Langue bleue / Bluetongue) : prévention, vaccins et soins',
            'categorie' => 'Santé animale',
            'views' => 74,
            'contenu' => "La fièvre catarrhale ovine (FCO), connue sous le nom de « Langue bleue » (Bluetongue), est une maladie virale transmise par les moucherons piqueurs (Culicoides) qui touche principalement les moutons (brebis, béliers) et peut infecter les bovins et caprins en Tunisie.\n\n1. Symptômes à repérer tôt : forte fièvre (40–42 °C), abattement, œdème des lèvres, de la face et des oreilles, jetage nasal, ulcères buccaux, salivation abondante, boiterie (inflammation du bourrelet coronaire) et parfois langue cyanosée.\n2. Vaccination préventive (arme n°1) : faites vacciner votre troupeau chaque année avant la saison chaude avec les vaccins inactivés adaptés aux sérotypes circulants en Tunisie (ex. BTV-1, BTV-4, BTV-8 via les campagnes vétérinaires et le CRDA).\n3. Lutte contre les moucherons vecteurs : appliquez un antiparasitaire externe répulsif à base de pyréthrinoïdes (ex. deltaméthrine en pour-on) recommandé par votre vétérinaire, rentrez les troupeaux en bergerie du crépuscule à l'aube et supprimez les flaques d'eau stagnante autour des étables.\n4. Traitements de soutien (sur ordonnance vétérinaire) : il n'existe pas d'antiviral spécifique ; le vétérinaire prescrit des anti-inflammatoires non stéroïdiens (flunixine méglumine ou méloxicam) pour faire baisser la fièvre et la douleur, une antibiothérapie de couverture (ex. oxytétracycline retard) uniquement contre les surinfections bactériennes, des soins antiseptiques locaux de la bouche ainsi qu'une hydratation et une alimentation molle à l'ombre.\n\n⚠️ Important : déclarez immédiatement tout cas suspect à votre vétérinaire sanitaire ou au CRDA et respectez les délais d'attente lait/viande.",
        ],
        [
            'titre' => 'Entérotoxémie ovine et caprine : protocole vaccinal (Covexin / Miloxan) et prévention',
            'categorie' => 'Santé animale',
            'views' => 58,
            'contenu' => "L'entérotoxémie (maladie du rein pulpeux), causée par la bactérie Clostridium perfringens, provoque des pertes brutales chez les agneaux, chevreaux et adultes lors des changements rapides d'alimentation.\n\n1. Protocole vaccinal indispensable : utilisez un vaccin polyvalent contre les clostridioses (type Covexin, Miloxan ou Coglavax selon disponibilité vétérinaire). Primo-vaccination en 2 injections à 4 semaines d'intervalle, puis rappel annuel — et rappel chez les brebis gestantes 3 à 4 semaines avant l'agnelage pour protéger les nouveau-nés par le colostrum.\n2. Transition alimentaire progressive : évitez tout passage brutal d'une ration sèche à un pâturage vert riche ou à un excès d'orge/concentrés ; introduisez tout nouvel aliment sur 10 à 14 jours en maintenant toujours suffisamment de foin ou de paille fibreuse.\n3. En cas de crise : isolez les animaux atteints et contactez d'urgence le vétérinaire (sérum antitoxique ou traitement de soutien précoce) tout en réduisant immédiatement les concentrés sur le reste du lot.",
        ],
        [
            'titre' => 'Parasitoses du cheptel (strongles, douve, tiques) : vermifugation raisonnée',
            'categorie' => 'Santé animale',
            'views' => 51,
            'contenu' => "Les parasites internes (vers digestifs, douve du foie) et externes (tiques, gale, poux) affaiblissent la croissance, la production de lait et la fertilité des troupeaux.\n\n1. Familles de médicaments vétérinaires usuels : benzimidazoles (albendazole, fenbendazole) contre les vers gastro-intestinaux, lactones macrocycliques (ivermectine, doramectine) contre les vers et parasites externes, et douvicides spécifiques (closantel, triclabendazole) en zones humides.\n2. Éviter les résistances : ne surdosez pas et ne sous-dosez pas (pesez l'animal le plus lourd du lot), alternez les familles de molécules d'une année sur l'autre sur conseil vétérinaire et pratiquez un pâturage tournant.\n3. Délais d'attente stricts : respectez scrupuleusement le délai avant consommation du lait ou abattage indiqué sur la notice (ex. certains produits comme l'ivermectine ou l'albendazole sont interdits chez les femelles laitières en lactation ou en début de gestation).",
        ],
        [
            'titre' => 'Mammite chez la vache laitière et la brebis : dépistage précoce et hygiène de traite',
            'categorie' => 'Santé animale',
            'views' => 44,
            'contenu' => "La mammite (inflammation de la mamelle) est l'une des principales causes de baisse de rendement laitier en élevage bovin et ovin.\n\n1. Dépistage rapide : observez les premiers jets sur un bol à fond noir (grumeaux, lait aqueux ou rosé) et réalisez régulièrement un test CMT (California Mastitis Test) pour détecter les mammites subcliniques.\n2. Hygiène préventive : lavez et essuyez les trayons avec des lavettes individuelles propres avant la traite, pratiquez le trempage post-traite avec une solution antiseptique iodée ou à la chlorhexidine, et gardez une litière sèche.\n3. Prise en charge vétérinaire : consultez votre vétérinaire pour un traitement intramammaire ou injectable ciblé (bêta-lactamines, céphalosporines ou macrolides selon l'antibiogramme), complété par un anti-inflammatoire si la mamelle est chaude et douloureuse, et écartez le lait pendant toute la durée du délai d'attente.",
        ],
        [
            'titre' => 'Œil de paon de l’olivier et mouche de l’olive : prévention et traitements écologiques',
            'categorie' => 'Santé des plantes',
            'views' => 63,
            'contenu' => "En Tunisie, l'œil de paon (champignon Spilocaea oleagina) et la mouche de l'olive (Bactrocera oleae) sont les deux principaux ennemis de l'oliveraie.\n\n1. Lutte contre l'œil de paon : réalisez une taille d'éclaircie pour aérer la ramure et appliquez préventivement un fongicide cuprique autorisé en agriculture biologique — bouillie bordelaise (sulfate de cuivre neutralisé) ou hydroxyde de cuivre — après les premières pluies d'automne puis au redémarrage printanier.\n2. Lutte contre la mouche de l'olive : installez dès juillet des pièges de capture massive (bouteilles appâtées au phosphate diammonique ou phéromones) et pulvérisez de l'argile kaolin calciné sur les fruits pour former une barrière minérale répulsive sans résidus chimiques.\n3. Prophylaxie : ramassez les olives tombées au sol en fin de récolte afin de limiter les larves hivernantes pour la saison suivante.",
        ],
        [
            'titre' => 'Mildiou et oïdium (tomate, pomme de terre, vigne) : soufre, cuivre et gestes préventifs',
            'categorie' => 'Santé des plantes',
            'views' => 55,
            'contenu' => "Le mildiou (taches huileuses et feutrage blanchâtre sous les feuilles par temps humide) et l'oïdium (poudre blanche sur les feuilles par temps chaud et sec) peuvent détruire rapidement les cultures maraîchères et la vigne.\n\n1. Traitements connus et raisonnés : contre le mildiou, appliquez préventivement de la bouillie bordelaise ou de l'oxychlorure de cuivre avant les épisodes pluvieux ; contre l'oïdium, utilisez du soufre mouillable ou du bicarbonate de potassium (en évitant les pulvérisations au-dessus de 30 °C pour ne pas brûler le feuillage).\n2. Prévention agronomique : privilégiez l'irrigation goutte-à-goutte (ne mouillez jamais le feuillage le soir), espacez correctement les plants, effeuillez la base des tomates pour aérer et respectez une rotation de 3 à 4 ans hors solanacées.\n3. Surveillance : retirez et évacuez hors parcelle les premières feuilles atteintes dès leur apparition.",
        ],
        [
            'titre' => 'Pucerons, cochenilles et Tuta absoluta : lutte biologique et traitements naturels',
            'categorie' => 'Santé des plantes',
            'views' => 49,
            'contenu' => "Les ravageurs piqueurs-suceurs (pucerons, cochenilles, aleurodes) et la mineuse de la tomate (Tuta absoluta) causent des dégâts majeurs sous serre et en plein champ.\n\n1. Contre Tuta absoluta : installez des pièges à phéromones dès la plantation et pulvérisez en fin de journée du Bacillus thuringiensis (Bt kurstaki), un bio-insecticide sélectif qui cible les chenilles sans détruire les auxiliaires.\n2. Contre pucerons et cochenilles : pulvérisez une solution de savon noir potassique agricole (15 à 20 ml/L d'eau douce) ou d'huile de neem (azadirachtine) le soir, en insistant sous les feuilles.\n3. Auxiliaires et équilibre : évitez les excès d'engrais azotés qui rendent les pousses trop tendres et préservez les coccinelles, chrysopes et punaises prédatrices (Nesidiocoris) qui régulent naturellement les populations.",
        ],
    ];

    $checkStmt = $db->prepare('SELECT 1 FROM articles WHERE titre = ? LIMIT 1');
    $insStmt = $db->prepare(
        "INSERT INTO articles (titre, categorie, categorie_id, contenu, image_path, auteur_id, statut, views)
         VALUES (?, ?, ?, ?, NULL, ?, 'Publié', ?)"
    );

    $added = 0;
    foreach ($guides as $g) {
        $checkStmt->execute([$g['titre']]);
        if ($checkStmt->fetchColumn()) {
            continue;
        }
        $catId = $catMap[$g['categorie']] ?? null;
        $insStmt->execute([$g['titre'], $g['categorie'], $catId, $g['contenu'], $adminId, $g['views']]);
        $added++;
    }
    return $added;
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require_once dirname(__DIR__) . '/app/bootstrap.php';
    $added = seedConseilsSante(database());
    echo "Guides santé animale & plantes ajoutés : $added.\n";
}
