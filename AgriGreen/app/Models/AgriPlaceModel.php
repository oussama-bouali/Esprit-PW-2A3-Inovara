<?php
declare(strict_types=1);

/**
 * Modèle Carte des Services Agricoles en Tunisie (AgriMap).
 * Gère le répertoire géolocalisé des fournisseurs de matériel, pharmacies vétérinaires,
 * semences/engrais, irrigation solaire, CRDA, aliments de bétail et marchés/huileries.
 */
final class AgriPlaceModel
{
    public const CATEGORIES = [
        'equipement'  => ['label_fr' => 'Matériel & Équipements',        'label_en' => 'Equipment & Machinery',     'color' => '#b45309', 'ico' => '🚜'],
        'veterinaire' => ['label_fr' => 'Vétérinaires & Médicaments',    'label_en' => 'Vets & Animal Medicines',   'color' => '#dc2626', 'ico' => '💊'],
        'intrants'    => ['label_fr' => 'Semences, Engrais & Phyto',     'label_en' => 'Seeds, Fertilizer & Phyto', 'color' => '#15803d', 'ico' => '🌱'],
        'irrigation'  => ['label_fr' => 'Irrigation & Pompage Solaire',  'label_en' => 'Irrigation & Solar Pumps',  'color' => '#0284c7', 'ico' => '💧'],
        'aliments'    => ['label_fr' => 'Aliments Bétail & Fourrages',   'label_en' => 'Livestock Feed & Forage',   'color' => '#ca8a04', 'ico' => '🌾'],
        'crda'        => ['label_fr' => 'CRDA & Services Officiels',     'label_en' => 'CRDA & Official Services',  'color' => '#4f46e5', 'ico' => '🏛️'],
        'marche'      => ['label_fr' => 'Marchés de Gros & Huileries',   'label_en' => 'Wholesale Markets & Mills', 'color' => '#0f766e', 'ico' => '🫒'],
    ];

    public const GOVERNORATES = [
        'Tunis'       => [36.8065, 10.1815],
        'Ben Arous'   => [36.7531, 10.2189],
        'Ariana'      => [36.8665, 10.1647],
        'Nabeul'      => [36.4561, 10.7376],
        'Bizerte'     => [37.2744,  9.8739],
        'Béja'        => [36.7256,  9.1817],
        'Jendouba'    => [36.5011,  8.7802],
        'Zaghouan'    => [36.4029, 10.1429],
        'Sousse'      => [35.8256, 10.6369],
        'Monastir'    => [35.7643, 10.8113],
        'Kairouan'    => [35.6781, 10.0963],
        'Kasserine'   => [35.1676,  8.8365],
        'Sidi Bouzid' => [35.0382,  9.4849],
        'Sfax'        => [34.7406, 10.7603],
        'Gafsa'       => [34.4250,  8.7842],
        'Gabès'       => [33.8815, 10.0982],
        'Tozeur'      => [33.9197,  8.1335],
        'Médenine'    => [33.3549, 10.5055],
    ];

    public function __construct(private PDO $db)
    {
        $this->ensureSchema();
    }

    private function ensureSchema(): void
    {
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS agri_places (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(140) NOT NULL,
                categorie VARCHAR(40) NOT NULL,
                gouvernorat VARCHAR(60) NOT NULL,
                adresse VARCHAR(200) NOT NULL DEFAULT '',
                telephone VARCHAR(60) NOT NULL DEFAULT '',
                horaires VARCHAR(100) NOT NULL DEFAULT 'Lun–Sam · 08h00–17h30',
                services VARCHAR(300) NOT NULL DEFAULT '',
                lat DECIMAL(9,6) NOT NULL,
                lng DECIMAL(9,6) NOT NULL,
                verified TINYINT(1) NOT NULL DEFAULT 1,
                created_by INT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_agri_places_cat (categorie),
                INDEX idx_agri_places_gov (gouvernorat)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $count = (int) $this->db->query('SELECT COUNT(*) FROM agri_places')->fetchColumn();
        if ($count === 0) {
            $this->seedTunisiaPlaces();
        }
    }

    private function seedTunisiaPlaces(): void
    {
        $rows = [
            // ── 1. MATÉRIEL & ÉQUIPEMENTS AGRICOLES ──
            ['Espace Machinisme Agricole & Pièces — Mégrine', 'equipement', 'Ben Arous', 'Zone Industrielle Saint-Gobain, Mégrine', '+216 71 432 180', 'Lun–Sam · 08h00–17h30', 'Tracteurs Massey Ferguson & New Holland, charrues, pièces détachées, SAV hydraulique', 36.768900, 10.236400],
            ['Comptoir Matériel Agricole du Cap Bon', 'equipement', 'Nabeul', 'Route de Tunis Km 2, Grombalia', '+216 72 255 410', 'Lun–Sam · 07h30–17h30', 'Pulvérisateurs, broyeurs de rameaux, remorques bennes, atelier réparation tracteurs', 36.601200, 10.498500],
            ['Sfax Machinisme & Outillage Oléicole', 'equipement', 'Sfax', 'Route de Tunis Km 7, Sakiet Ezzit, Sfax', '+216 74 851 290', 'Lun–Sam · 08h00–18h00', 'Vibreurs d’olives, peignes électriques, broyeurs, groupes électrogènes et pièces', 34.798600, 10.774500],
            ['Atelier & Vente Matériel Céréalier Béja', 'equipement', 'Béja', 'Route de Tabarka Km 3, Béja', '+216 78 452 630', 'Lun–Sam · 07h30–17h00', 'Semoirs céréales, moissonneuses-batteuses, faucheuses, pièces détachées et révision', 36.734200, 9.172800],
            ['Centre Équipements Agricoles Kairouan', 'equipement', 'Kairouan', 'Avenue de la République, Zone Industrielle Kairouan', '+216 77 231 540', 'Lun–Sam · 08h00–17h30', 'Tracteurs, bennes agricoles, citernes d’eau, outillage de taille et motoculteurs', 35.689400, 10.107200],
            ['Sidi Bouzid Matériel & Mécanique Agricole', 'equipement', 'Sidi Bouzid', 'Route de Sfax Km 1, Sidi Bouzid', '+216 76 632 415', 'Lun–Sam · 07h30–17h30', 'Motoculteurs, serres tunnels, pièces tracteurs, flexibles hydrauliques sur mesure', 35.035800, 9.498600],
            ['Comptoir Machinisme & Fourrage Mateur', 'equipement', 'Bizerte', 'Route de Bizerte, Mateur', '+216 72 465 320', 'Lun–Sam · 08h00–17h00', 'Faucheuses rotatives, presses à balles, tracteurs et entretien matériel de fenaison', 37.041200, 9.665400],
            ['Équipements Agricoles du Sud — Gabès', 'equipement', 'Gabès', 'Zone Industrielle Chatt Essalem, Gabès', '+216 75 274 110', 'Lun–Sam · 08h00–17h00', 'Motopompes, outillage oasien, filets d’ombrage, pulvérisateurs et pièces de rechange', 33.902400, 10.088500],

            // ── 2. PHARMACIES VÉTÉRINAIRES & MÉDICAMENTS ANIMAUX ──
            ['Clinique & Pharmacie Vétérinaire du Cap Bon', 'veterinaire', 'Nabeul', 'Avenue Habib Bourguiba, Soliman', '+216 72 290 845', 'Lun–Sam · 08h00–19h00 (Urgences 24/7)', 'Vaccins bovins/ovins (Covexin, fièvre aphteuse), antibiotiques, échographie gestation', 36.696400, 10.491800],
            ['Pharmacie Vétérinaire El Hencha — Sfax', 'veterinaire', 'Sfax', 'Centre-ville El Hencha, Route GP1, Sfax', '+216 74 870 315', 'Lun–Sam · 08h00–18h30', 'Médicaments vétérinaires, vermifuges, anti-tiques, vitamines et conseils troupeaux ovins', 35.122800, 10.746200],
            ['Cabinet Vétérinaire & Pharmacie Testour', 'veterinaire', 'Béja', 'Route du Kef, Testour, Béja', '+216 78 570 420', 'Lun–Sam · 08h00–18h00', 'Soins bovins laitiers & caprins, prophylaxie, mammite, antiparasitaires et minéraux', 36.551400, 9.443200],
            ['Clinique Vétérinaire Sbikha — Kairouan', 'veterinaire', 'Kairouan', 'Avenue de l’Indépendance, Sbikha', '+216 77 365 190', 'Lun–Sam · 07h30–18h30', 'Vaccination entérotoxémie & langue bleue, soins agnelage, pharmacie vétérinaire complète', 35.933200, 10.021400],
            ['Pharmacie Vétérinaire Mateur — Bizerte', 'veterinaire', 'Bizerte', 'Rue de la Liberté, Mateur', '+216 72 466 810', 'Lun–Sam · 08h00–18h00', 'Produits vétérinaires bovins/ovins, vaccins volailles, compléments minéraux & oligo-éléments', 37.039800, 9.669500],
            ['Cabinet & Dépôt Vétérinaire Regueb', 'veterinaire', 'Sidi Bouzid', 'Avenue Habib Bourguiba, Regueb', '+216 76 640 725', 'Lun–Sam · 08h00–18h00', 'Médicaments ovins et volailles, vaccins, suivi sanitaire élevage intensif et extensif', 34.859200, 9.786400],
            ['Pharmacie Vétérinaire Zaghouan', 'veterinaire', 'Zaghouan', 'Avenue de l’Environnement, Zaghouan', '+216 72 676 240', 'Lun–Sam · 08h30–17h30', 'Soins ovins/caprins, traitements apicoles anti-varroa, vaccins et désinfectants', 36.404800, 10.145200],
            ['Clinique Vétérinaire Oasis — Gabès', 'veterinaire', 'Gabès', 'Avenue Farhat Hached, Gabès', '+216 75 272 660', 'Lun–Sam · 08h00–18h00', 'Pharmacie vétérinaire, soins volailles, camelins, ovins et suivi sanitaire des élevages', 33.884200, 10.096800],
            ['Pharmacie Vétérinaire Centrale Sousse', 'veterinaire', 'Sousse', 'Route de Msaken Km 2, Sousse', '+216 73 280 510', 'Lun–Sam · 08h00–18h30', 'Grossiste & détail médicaments vétérinaires, vaccins avicoles et bovins, matériel de traite', 35.786500, 10.608400],

            // ── 3. SEMENCES, ENGRAIS & PHYTOSANITAIRE ──
            ['Comptoir Semences & Phytosanitaire Nabeul', 'intrants', 'Nabeul', 'Route de Korba Km 1, Menzel Temime', '+216 72 344 520', 'Lun–Sam · 07h30–17h30', 'Plants piment Baklouti & tomate, engrais bio, soufre, cuivre, pièges Tuta absoluta', 36.783400, 10.986200],
            ['COSEM — Centre Semences Certifiées Béja', 'intrants', 'Béja', 'Route de Tunis Km 2, Béja', '+216 78 451 120', 'Lun–Ven · 08h00–16h30', 'Semences certifiées Blé dur Karim & Maali, Orge Rihane, légumineuses et fourrages', 36.726800, 9.198500],
            ['Agri-Intrants & Engrais Bio Sfax', 'intrants', 'Sfax', 'Route de Gabès Km 4, Sfax', '+216 74 456 780', 'Lun–Sam · 08h00–17h30', 'Bouillie bordelaise, compost certifié, pièges mouche de l’olive, engrais foliaires', 34.714200, 10.742600],
            ['Maison des Semences & Engrais Regueb', 'intrants', 'Sidi Bouzid', 'Route de Sfax, Regueb', '+216 76 641 180', 'Lun–Sam · 07h30–18h00', 'Semences maraîchères hybrides, engrais solubles fertigation, substrats et films serres', 34.862500, 9.791200],
            ['Comptoir Phytosanitaire & Intrants Kairouan', 'intrants', 'Kairouan', 'Route de Sousse Km 2, Kairouan', '+216 77 228 490', 'Lun–Sam · 08h00–17h30', 'Traitement œil de paon, engrais NPK/DAP, biostimulants et pépinière plants d’olivier', 35.681200, 10.119400],
            ['Coopérative Intrants Agroécologiques Zaghouan', 'intrants', 'Zaghouan', 'Route d’El Fahs, Zaghouan', '+216 72 678 905', 'Lun–Sam · 08h00–17h00', 'Intrants homologués agriculture biologique, compost mûr, semences locales et ruches', 36.374200, 9.908500],
            ['Comptoir Agricole & Pépinière Bizerte', 'intrants', 'Bizerte', 'Route de Mateur Km 4, Bizerte', '+216 72 431 940', 'Lun–Sam · 08h00–17h30', 'Semences fourragères (vesce-avoine, luzerne), engrais, produits phytosanitaires', 37.241200, 9.845600],
            ['Fournitures Agricoles & Oasis Gabès', 'intrants', 'Gabès', 'Route de Chenini, Gabès', '+216 75 278 340', 'Lun–Sam · 08h00–17h30', 'Semences maraîchères oasiennes, engrais organiques, soufre et protection biologique', 33.881200, 10.068400],

            // ── 4. IRRIGATION & POMPAGE SOLAIRE ──
            ['Tunis Irrigation & Pompage Solaire', 'irrigation', 'Ben Arous', 'Zone Industrielle El Mghira, Fouchana', '+216 71 409 650', 'Lun–Sam · 08h00–17h30', 'Stations filtration, goutte-à-goutte autorégulant, pompes solaires + onduleurs MPPT', 36.689400, 10.172500],
            ['Cap Bon Irrigation & Énergie Solaire', 'irrigation', 'Nabeul', 'Route de Soliman Km 3, Soliman', '+216 72 291 330', 'Lun–Sam · 08h00–17h30', 'Kits goutte-à-goutte agrumes & maraîchage, électrovannes, géomembranes bassins', 36.691500, 10.478200],
            ['Sfax Hydro-Irrigation & Filtration', 'irrigation', 'Sfax', 'Route de Mahdia Km 6, Sfax', '+216 74 862 410', 'Lun–Sam · 08h00–18h00', 'Goutteurs 4 L/h olivier, filtres à sable & disques, tuyaux PEHD et kits solaires', 34.789200, 10.788500],
            ['Hydro-Solaire Sidi Bouzid', 'irrigation', 'Sidi Bouzid', 'Route de Gafsa Km 2, Sidi Bouzid', '+216 76 633 890', 'Lun–Sam · 08h00–17h30', 'Pompage photovoltaïque pour forages profonds, gaines goutte-à-goutte et programmateurs', 35.029400, 9.471200],
            ['Irrigation Moderne Kairouan', 'irrigation', 'Kairouan', 'Route de Tunis Km 3, Kairouan', '+216 77 234 710', 'Lun–Sam · 08h00–17h30', 'Réseaux goutte-à-goutte, fertigation, compteurs d’eau agricoles et pompes immergées', 35.702400, 10.092800],
            ['Sud Hydraulique & Solaire — Gabès', 'irrigation', 'Gabès', 'Route de Médenine Km 3, Gabès', '+216 75 276 520', 'Lun–Sam · 08h00–17h00', 'Pompage solaire oasien, conduites PEHD, goutte-à-goutte anti-calcaire et bassins', 33.861400, 10.109500],

            // ── 5. ALIMENTS DE BÉTAIL & FOURRAGES ──
            ['Centrale Aliments Bétail & Fourrages Mateur', 'aliments', 'Bizerte', 'Zone Industrielle Mateur, Bizerte', '+216 72 465 980', 'Lun–Sam · 07h00–17h30', 'Concentré vaches laitières, son, orge, pierres à lécher minérales, foin de luzerne', 37.046500, 9.674200],
            ['Comptoir Aliments Élevage Sfax', 'aliments', 'Sfax', 'Route de Gremda Km 8, Sfax', '+216 74 620 450', 'Lun–Sam · 07h30–18h00', 'Aliments ovins engraissement, aliment pondeuses, paille pressée et compléments vitaminés', 34.772500, 10.711200],
            ['Dépôt Fourrages & Concentrés Béja', 'aliments', 'Béja', 'Route de Mjez El Bab, Béja', '+216 78 454 310', 'Lun–Sam · 07h30–17h30', 'Balles de foin vesce-avoine, paille de blé, aliments composés bovins et caprins', 36.718500, 9.211400],
            ['Aliments Bétail du Cap Bon — Nabeul', 'aliments', 'Nabeul', 'Route de Hammamet, Nabeul', '+216 72 286 740', 'Lun–Sam · 07h30–17h30', 'Aliments volailles pondeuses & poulets, concentré laitier, minéraux et abreuvoirs', 36.449200, 10.718500],
            ['Marché & Dépôt Fourrages Kairouan', 'aliments', 'Kairouan', 'Route de Haffouz Km 2, Kairouan', '+216 77 230 920', 'Lun–Sam · 07h00–17h30', 'Orge fourragère, foin, paille en bottes, aliments brebis Barbarine et agneaux', 35.671200, 10.072400],

            // ── 6. CRDA & SERVICES AGRICOLES OFFICIELS ──
            ['CRDA Tunis — Commissariat Régional Agricole', 'crda', 'Tunis', 'Rue Alain Savary, Cité El Khadra, Tunis', '+216 71 786 833', 'Lun–Ven · 08h00–16h30', 'Subventions APIA, dossiers irrigation économe, vulgarisation et analyses de sol', 36.828400, 10.184600],
            ['CRDA Nabeul — Cap Bon', 'crda', 'Nabeul', 'Avenue Taïeb Mhiri, Nabeul', '+216 72 285 244', 'Lun–Ven · 08h00–16h30', 'Appui agrumes & maraîchage, subventions goutte-à-goutte, suivi phytosanitaire', 36.453800, 10.735200],
            ['CRDA Sfax — Pôle Oléicole', 'crda', 'Sfax', 'Route de l’Aéroport Km 2, Sfax', '+216 74 241 620', 'Lun–Ven · 08h00–16h30', 'Conseil oléicole, laboratoire sol & eau, aides équipements agricoles et élevage', 34.732400, 10.741800],
            ['CRDA Béja — Pôle Céréalier & Élevage', 'crda', 'Béja', 'Avenue Habib Bourguiba, Béja', '+216 78 450 210', 'Lun–Ven · 08h00–16h30', 'Appui grandes cultures, santé animale, campagnes de vaccination et subventions', 36.725200, 9.184200],
            ['CRDA Kairouan', 'crda', 'Kairouan', 'Avenue de l’Environnement, Kairouan', '+216 77 227 115', 'Lun–Ven · 08h00–16h30', 'Gestion ressources hydriques, appui oliveraies & élevage ovin, dossiers APIA', 35.676800, 10.101400],
            ['CRDA Sidi Bouzid', 'crda', 'Sidi Bouzid', 'Avenue Habib Bourguiba, Sidi Bouzid', '+216 76 632 045', 'Lun–Ven · 08h00–16h30', 'Vulgarisation maraîchage & arboriculture, énergie solaire agricole, analyses d’eau', 35.039400, 9.486200],
            ['CRDA Bizerte', 'crda', 'Bizerte', 'Avenue Hassan Nouri, Bizerte', '+216 72 431 280', 'Lun–Ven · 08h00–16h30', 'Appui filières laitière & céréalière, conservation des sols et forêts', 37.273800, 9.869200],
            ['CRDA Zaghouan', 'crda', 'Zaghouan', 'Avenue de la Liberté, Zaghouan', '+216 72 675 310', 'Lun–Ven · 08h00–16h30', 'Cellule apicole, agriculture biologique, valorisation oléicole et hydraulique', 36.401800, 10.141600],
            ['CRDA Gabès — Pôle Oasien', 'crda', 'Gabès', 'Avenue Mohamed Ali, Gabès', '+216 75 270 430', 'Lun–Ven · 08h00–16h30', 'Développement oasien, économie d’eau, grenadier de Gabès et appui aux agriculteurs', 33.882800, 10.097400],

            // ── 7. MARCHÉS DE GROS, HUILERIES & COLLECTE ──
            ['Marché de Gros de Bir El Kassaa (SOTUMAG)', 'marche', 'Ben Arous', 'Route de Naâssen, Bir El Kassaa, Ben Arous', '+216 71 382 100', 'Tous les jours · 03h00–13h00', 'Principal marché de gros de Tunisie : fruits, légumes, agrumes et produits maraîchers', 36.731800, 10.224600],
            ['Huilerie Moderne & Collecte El Hencha', 'marche', 'Sfax', 'Route GP1, El Hencha, Sfax', '+216 74 870 920', 'Lun–Dim · 07h00–20h00 (Saison)', 'Trituration d’olives 2-phases, stockage huile vierge extra et valorisation grignons', 35.118400, 10.742100],
            ['Marché Agricole & Collecte Soliman', 'marche', 'Nabeul', 'Route de Grombalia, Soliman', '+216 72 290 412', 'Mar–Dim · 05h00–14h00', 'Commercialisation oranges Maltaises, piment Baklouti, tomates et produits du Cap Bon', 36.694800, 10.486400],
            ['Centre de Collecte Céréales — Béja', 'marche', 'Béja', 'Zone Industrielle Sud, Béja', '+216 78 453 790', 'Lun–Sam · 07h00–17h00', 'Pesage, agréage et collecte blé dur, orge et légumineuses (Office des Céréales)', 36.716400, 9.189200],
            ['Marché Agricole Régional de Regueb', 'marche', 'Sidi Bouzid', 'Route de Sidi Bouzid, Regueb', '+216 76 640 310', 'Lun–Dim · 05h00–15h00', 'Marché de production maraîchère (tomates, piments, melons) et olives', 34.857600, 9.782400],
        ];

        $stmt = $this->db->prepare(
            'INSERT INTO agri_places (nom, categorie, gouvernorat, adresse, telephone, horaires, services, lat, lng, verified)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
        );
        foreach ($rows as $r) {
            $stmt->execute($r);
        }
    }

    public function listAll(): array
    {
        return $this->db->query(
            'SELECT id, nom, categorie, gouvernorat, adresse, telephone, horaires, services, lat, lng, verified, created_by
             FROM agri_places ORDER BY gouvernorat ASC, nom ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data, int $userId, bool $isAdmin): int
    {
        $nom = InputValidator::text((string) ($data['nom'] ?? ''), 'Nom du lieu', 140, true);
        $cat = InputValidator::choice((string) ($data['categorie'] ?? ''), array_keys(self::CATEGORIES), 'Catégorie');
        $gov = InputValidator::choice((string) ($data['gouvernorat'] ?? ''), array_keys(self::GOVERNORATES), 'Gouvernorat');
        $adresse = InputValidator::text((string) ($data['adresse'] ?? ''), 'Adresse', 200, true);
        $tel = InputValidator::text((string) ($data['telephone'] ?? ''), 'Téléphone', 60, false);
        $horaires = InputValidator::text((string) ($data['horaires'] ?? ''), 'Horaires', 100, false);
        if ($horaires === '') {
            $horaires = 'Lun–Sam · 08h00–17h30';
        }
        $services = InputValidator::text((string) ($data['services'] ?? ''), 'Services / Produits', 300, true);

        $lat = (float) str_replace(',', '.', trim((string) ($data['lat'] ?? '0')));
        $lng = (float) str_replace(',', '.', trim((string) ($data['lng'] ?? '0')));
        if ($lat < 30.0 || $lat > 38.0 || $lng < 7.0 || $lng > 12.0) {
            // Fallback to selected governorate center if coordinates are outside Tunisia
            [$lat, $lng] = self::GOVERNORATES[$gov];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO agri_places (nom, categorie, gouvernorat, adresse, telephone, horaires, services, lat, lng, verified, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$nom, $cat, $gov, $adresse, $tel, $horaires, $services, $lat, $lng, $isAdmin ? 1 : 0, $userId]);
        return (int) $this->db->lastInsertId();
    }

    public function delete(int $id, int $userId, bool $isAdmin): void
    {
        if ($isAdmin) {
            $stmt = $this->db->prepare('DELETE FROM agri_places WHERE id = ?');
            $stmt->execute([$id]);
            return;
        }
        $stmt = $this->db->prepare('DELETE FROM agri_places WHERE id = ? AND created_by = ?');
        $stmt->execute([$id, $userId]);
    }
}
