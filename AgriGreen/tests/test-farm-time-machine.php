<?php
declare(strict_types=1);

/**
 * Tests automatisés : Farm Time Machine (service PHP + rendu de la vue carte + payload bilingue).
 * Sans base de données : utilise un PDO factice pour vérifier le repli gracieux du service.
 * Exécution : php tests/test-farm-time-machine.php
 */
require_once __DIR__ . '/../app/bootstrap.php';

$passed = 0;
$failed = 0;
function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL: $label\n");
    }
}

// 1. Constantes & seed
assertTrue(FarmTimeMachineService::SEASON_DAYS === 90, 'SEASON_DAYS = 90');
assertTrue(abs(FarmTimeMachineService::CO2_PER_KG_RESIDUE - 0.68) < 1e-9, 'CO2_PER_KG_RESIDUE = 0.68');
$seedUser = FarmTimeMachineService::seed(7, false);
$seedAdmin = FarmTimeMachineService::seed(7, true);
assertTrue($seedUser > 0 && $seedAdmin > 0, 'Seeds positifs');
assertTrue($seedUser === FarmTimeMachineService::seed(7, false), 'Seed déterministe');
assertTrue($seedUser !== $seedAdmin, 'Seed admin distinct');

// 2. Extraction GPS depuis texte libre
$coords = FarmTimeMachineService::parseCoordinates('5 sommets · 36.91250, 10.17800');
assertTrue($coords !== null && abs($coords['lat'] - 36.9125) < 1e-6 && abs($coords['lng'] - 10.178) < 1e-6, 'GPS extrait (virgule)');
$coords2 = FarmTimeMachineService::parseCoordinates('point 33.8815;10.0982 zone');
assertTrue($coords2 !== null && abs($coords2['lat'] - 33.8815) < 1e-6 && abs($coords2['lng'] - 10.0982) < 1e-6, 'GPS extrait (point-virgule)');
assertTrue(FarmTimeMachineService::parseCoordinates('Raoued, Ariana') === null, 'Texte sans GPS → null');
assertTrue(FarmTimeMachineService::parseCoordinates('48.8500, 2.3500 Paris') === null, 'Coordonnées hors Tunisie rejetées');
assertTrue(FarmTimeMachineService::parseCoordinates('') === null, 'Texte vide → null');
$coords3 = FarmTimeMachineService::parseCoordinates('48.8500, 2.3500 puis 36.8000, 10.1800');
assertTrue($coords3 !== null && abs($coords3['lat'] - 36.8) < 1e-6, 'Première paire tunisienne retenue');

// 3. Détection gouvernorat (accents / casse)
assertTrue(FarmTimeMachineService::detectGovernorate('Raoued / El Ghazala, Ariana') === 'Ariana', 'Ariana détecté');
assertTrue(FarmTimeMachineService::detectGovernorate('route de BÉJA nord') === 'Béja', 'Béja avec accent/casse');
assertTrue(FarmTimeMachineService::detectGovernorate('zone de gabes') === 'Gabès', 'Gabès sans accent');
assertTrue(FarmTimeMachineService::detectGovernorate('Sfax centre ville') === 'Sfax', 'Sfax détecté');
assertTrue(FarmTimeMachineService::detectGovernorate('Médenine') === 'Médenine', 'Médenine détecté');
assertTrue(FarmTimeMachineService::detectGovernorate('Paris, France') === null, 'Gouvernorat inconnu → null');
assertTrue(FarmTimeMachineService::detectGovernorate('') === null, 'Texte vide → null');

// 4. Repli gracieux si la base est indisponible (PDO factice qui échoue)
if (!class_exists('FakePdoForFtm', false)) {
    final class FakePdoForFtm extends PDO
    {
        public function __construct() {}
        public function prepare(string $query, array $options = []): PDOStatement|false
        {
            throw new PDOException('Base indisponible (test)');
        }
        public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
        {
            throw new PDOException('Base indisponible (test)');
        }
    }
}
$service = new FarmTimeMachineService(new FakePdoForFtm());
$empty = $service->build(7, false, '2026-12-31');
assertTrue(($empty['season_days'] ?? 0) === 90, 'Fallback : season_days = 90');
assertTrue(($empty['start_date'] ?? '') === '2026-10-03', 'Fallback : fenêtre 90 jours (début)');
assertTrue(($empty['end_date'] ?? '') === '2026-12-31' && ($empty['today'] ?? '') === '2026-12-31', 'Fallback : fenêtre 90 jours (fin)');
assertTrue($empty['parcels'] === [], 'Fallback : aucune parcelle inventée');
assertTrue(($empty['residues']['total_kg'] ?? -1) === 0.0 && $empty['residues']['items'] === [], 'Fallback : résidus vides');
assertTrue(($empty['summary']['parcels'] ?? -1) === 0 && ($empty['summary']['area_ha'] ?? -1) === 0.0, 'Fallback : résumé nul');
$adminEmpty = $service->build(7, true, '2026-12-31');
assertTrue(($adminEmpty['scope'] ?? '') === 'all', 'Fallback admin : scope = all');

// 5. Rendu de la vue carte (FR) avec les données mockées
function renderCarteView(array $context): string
{
    ob_start();
    require __DIR__ . '/../app/Views/front/pages/carte.php';
    return (string) ob_get_clean();
}

$tmSample = [
    'season_days' => 90,
    'start_date' => '2026-10-03',
    'end_date' => '2026-12-31',
    'today' => '2026-12-31',
    'seed' => 12345,
    'scope' => 'own',
    'parcels' => [
        [
            'id' => 1,
            'nom' => 'Oliveraie Nord',
            'owner' => 'amina',
            'superficie' => 2.4,
            'localisation' => 'Raoued, Ariana',
            'sol' => 'Argilo-calcaire',
            'statut' => 'production',
            'description' => '5 sommets · 36.91250, 10.17800',
            'lat' => 36.9125,
            'lng' => 10.178,
            'gov' => 'Ariana',
            'crops' => [[
                'id' => 11, 'nom' => 'Olivier', 'superficie' => 2.0,
                'plantation' => '2020-03-01', 'recolte' => null,
                'variete' => 'Chemlali', 'statut' => 'production', 'illustration' => 'olivier',
            ]],
            'plans' => [[
                'id' => 101, 'nom' => 'Goutte Nord', 'methode' => 'Goutte-à-goutte',
                'frequence' => 4, 'statut' => 'actif',
                'arrosages' => [['date' => '2026-12-01', 'quantite_eau' => 12.0, 'duree_minutes' => 60]],
            ]],
        ],
    ],
    'residues' => [
        'total_kg' => 900.0, 'co2_saved_kg' => 612.0, 'compost_tons' => 0.41,
        'trees_equivalent' => 28,
        'items' => [['date' => '2026-11-20', 'kg' => 400.0, 'type' => 'olive', 'titre' => 'Grignon']],
    ],
    'summary' => ['parcels' => 1, 'crops' => 1, 'plans' => 1, 'arrosages' => 1, 'area_ha' => 2.4],
];

$mockData = [
    'places' => [],
    'categories' => [
        'vehicule' => ['color' => '#0a7', 'ico' => '🚜', 'label_fr' => 'Matériel', 'label_en' => 'Equipment'],
    ],
    'governorates' => ['Ariana' => [36.8665, 10.1647], 'Sfax' => [34.7406, 10.7603]],
    'counts' => ['vehicule' => 0],
    'user_id' => 7,
    'is_admin' => false,
    'time_machine' => $tmSample,
];
$context = [
    'page' => 'carte',
    'title' => 'Carte des services agricoles',
    'error' => '',
    'notice' => '',
    'created_parcel_id' => 0,
    'csrf' => 'csrf-test-token',
    'data' => $mockData,
];

$_SESSION['lang'] = 'fr';
$htmlFr = renderCarteView($context);

assertTrue(str_contains($htmlFr, 'id="agmap-app"'), 'Vue : conteneur #agmap-app présent');
assertTrue(str_contains($htmlFr, 'data-agmap-payload="'), 'Vue : payload AgriMap présent');
assertTrue(str_contains($htmlFr, 'id="farm-time-machine"'), 'Vue : ancre #farm-time-machine présente');
assertTrue(str_contains($htmlFr, 'data-agftm-root'), 'Vue : racine Time Machine présente');
assertTrue(substr_count($htmlFr, 'data-agftm-toggle') >= 2, 'Vue : boutons d’ouverture (hero + contrôle carte)');
assertTrue(str_contains($htmlFr, 'data-agftm-hud'), 'Vue : HUD présent');
assertTrue(str_contains($htmlFr, 'data-agftm-intro'), 'Vue : écran d’introduction présent');
assertTrue(str_contains($htmlFr, 'data-agftm-empty'), 'Vue : état vide présent');
assertTrue(str_contains($htmlFr, 'data-agftm-chart'), 'Vue : graphique présent');
assertTrue(str_contains($htmlFr, 'data-agftm-scrub'), 'Vue : curseur de saison présent');
assertTrue(str_contains($htmlFr, 'data-agftm-play'), 'Vue : bouton lecture présent');
assertTrue(str_contains($htmlFr, 'data-agftm-speed="1"') && str_contains($htmlFr, 'data-agftm-speed="4"'), 'Vue : vitesses 1×/4× présentes');
assertTrue(str_contains($htmlFr, 'Lancer le film'), 'Vue FR : bouton « Lancer le film »');
assertTrue(str_contains($htmlFr, 'Regardez la saison de votre ferme comme un film'), 'Vue FR : titre intro');
assertTrue(str_contains($htmlFr, 'Aucune parcelle à rejouer'), 'Vue FR : état vide');
assertTrue(str_contains($htmlFr, 'Carbone évité') && str_contains($htmlFr, 'Hydratation du sol') && str_contains($htmlFr, 'Croissance cultures'), 'Vue FR : cartes de statistiques');
// Les fonctionnalités existantes de la carte restent intactes
assertTrue(str_contains($htmlFr, 'data-agmap-gps'), 'Vue : bouton GPS existant conservé');
assertTrue(str_contains($htmlFr, 'data-agmap-poly-toggle'), 'Vue : bouton polygone existant conservé');
assertTrue(str_contains($htmlFr, 'data-agmap-add-modal'), 'Vue : modale d’ajout existante conservée');
assertTrue(str_contains($htmlFr, 'data-agmap-search'), 'Vue : recherche existante conservée');
assertTrue(str_contains($htmlFr, 'data-agmap-list'), 'Vue : liste des lieux existante conservée');

// 6. Payload JSON embarqué
$payloadOk = preg_match('/data-agmap-payload="([^"]+)"/', $htmlFr, $m) === 1;
assertTrue($payloadOk, 'Vue : attribut payload lisible');
if ($payloadOk) {
    $decoded = json_decode(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), true);
    assertTrue(is_array($decoded), 'Vue : payload JSON valide');
    assertTrue(($decoded['timeMachine']['season_days'] ?? 0) === 90, 'Payload : timeMachine.season_days = 90');
    assertTrue(($decoded['timeMachine']['parcels'][0]['nom'] ?? '') === 'Oliveraie Nord', 'Payload : parcelle réelle incluse');
    assertTrue(abs((float) ($decoded['timeMachine']['residues']['total_kg'] ?? 0) - 900.0) < 1e-6, 'Payload : résidus inclus');
    assertTrue(($decoded['places'] ?? null) === [] && ($decoded['csrf'] ?? '') === 'csrf-test-token', 'Payload : champs carte existants intacts');
    assertTrue(($decoded['route'] ?? '') === 'index.php?page=carte', 'Payload : route carte conservée');
}

// 7. Rendu EN
$_SESSION['lang'] = 'en';
$htmlEn = renderCarteView($context);
assertTrue(str_contains($htmlEn, 'Play the season'), 'Vue EN : « Play the season »');
assertTrue(str_contains($htmlEn, "Watch your farm's season as a movie"), 'Vue EN : titre intro');
assertTrue(str_contains($htmlEn, 'No plots to replay yet'), 'Vue EN : état vide');
assertTrue(str_contains($htmlEn, 'Carbon saved') && str_contains($htmlEn, 'Soil moisture') && str_contains($htmlEn, 'Crop growth'), 'Vue EN : cartes de statistiques');
assertTrue(str_contains($htmlEn, 'Exit Time Machine'), 'Vue EN : aria-label fermeture');
$_SESSION['lang'] = 'fr';

// 8. Vue robuste sans time_machine (ancien contexte)
$contextNoTm = $context;
unset($contextNoTm['data']['time_machine']);
$htmlNoTm = renderCarteView($contextNoTm);
assertTrue(str_contains($htmlNoTm, 'data-agftm-root'), 'Vue sans payload TM : structure toujours rendue');
assertTrue(preg_match('/"timeMachine":null/', html_entity_decode((string) preg_replace('/^.*?data-agmap-payload="/s', '', $htmlNoTm), ENT_QUOTES, 'UTF-8')) === 1, 'Vue sans payload TM : timeMachine null');

// 9. Rendu admin (zone back : mêmes sélecteurs, liens adaptés)
$contextAdmin = $context;
$contextAdmin['page'] = 'admin-carte';
$contextAdmin['data']['is_admin'] = true;
$htmlAdmin = renderCarteView($contextAdmin);
assertTrue(str_contains($htmlAdmin, 'data-agftm-root') && str_contains($htmlAdmin, 'admin-exploitations'), 'Vue admin : état vide pointe vers admin-exploitations');
assertTrue(str_contains($htmlAdmin, 'Administration ›'), 'Vue admin : fil d’Ariane admin conservé');

echo "Farm Time Machine PHP tests: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
