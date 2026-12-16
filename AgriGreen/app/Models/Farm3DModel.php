<?php
declare(strict_types=1);

/**
 * Modèle MVC fournissant les données réelles (KPIs PDO, alertes et routes)
 * de la ferme tunisienne interactive 3D (Accueil public & Tableau de bord agriculteur).
 */
final class Farm3DModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Construit le payload JSON consommé par la vue 3D (strictement sans données sensibles).
     */
    public function buildPayload(?array $account, string $page, string $lang): array
    {
        $loggedIn = $account !== null;
        $isAdmin = $loggedIn && (($account['role'] ?? '') === 'admin');
        $userId = $loggedIn ? (int) ($account['id'] ?? 0) : 0;
        $isEn = ($lang === 'en');

        $counts = [
            'parcelles' => 0,
            'cultures' => 0,
            'equipements' => 0,
            'animaux_tetes' => 0,
            'animaux_lots' => 0,
            'vet_alertes' => 0,
            'irrigation_plans' => 0,
            'irrigation_volume' => 0.0,
            'boutique_actifs' => 0,
            'boutique_commandes_attente' => 0,
            'residus' => 0,
            'articles' => 0,
            'forum_sujets' => 0,
            'depenses_total' => 0.0,
            'depenses_count' => 0,
            'notifications_unread' => 0,
        ];

        try {
            // Compteurs globaux utiles (articles & forum & boutique disponibles)
            $counts['articles'] = (int) $this->scalar("SELECT COUNT(*) FROM articles WHERE statut = 'Publié'");
            $counts['forum_sujets'] = (int) $this->scalar("SELECT COUNT(*) FROM forum_sujets WHERE COALESCE(masque, 0) = 0");
            $counts['boutique_actifs'] = (int) $this->scalar(
                "SELECT COUNT(*) FROM boutique_produits p INNER JOIN users u ON u.id = p.user_id
                 WHERE p.statut = 'Disponible' AND (p.quantite IS NULL OR p.quantite > 0) AND COALESCE(u.is_banned, 0) = 0"
            );

            if ($loggedIn && !$isAdmin && $userId > 0) {
                $counts['parcelles'] = (int) $this->scalar('SELECT COUNT(*) FROM parcelles WHERE user_id = ? AND COALESCE(archive, 0) = 0', [$userId]);
                $counts['cultures'] = (int) $this->scalar('SELECT COUNT(*) FROM cultures WHERE user_id = ? AND COALESCE(archive, 0) = 0', [$userId]);
                $counts['equipements'] = (int) $this->scalar('SELECT COUNT(*) FROM equipements WHERE user_id = ?', [$userId]);

                $elevKpis = (new ElevageModel($this->db))->kpis($userId);
                $counts['animaux_tetes'] = (int) ($elevKpis['total_tetes'] ?? 0);
                $counts['animaux_lots'] = (int) ($elevKpis['total_lots'] ?? 0);
                $counts['vet_alertes'] = (int) ($elevKpis['soins_a_venir'] ?? 0);

                $irrKpis = (new IrrigationModel($this->db))->kpis($userId);
                $counts['irrigation_plans'] = (int) ($irrKpis['plans_actifs'] ?? $irrKpis['nb_plans'] ?? 0);
                $counts['irrigation_volume'] = (float) ($irrKpis['volume_total'] ?? 0.0);

                $counts['boutique_commandes_attente'] = (int) $this->scalar(
                    "SELECT COUNT(*) FROM boutique_commandes WHERE vendeur_id = ? AND statut = 'En attente'",
                    [$userId]
                );
                $counts['residus'] = (int) $this->scalar('SELECT COUNT(*) FROM residu_annonces WHERE user_id = ?', [$userId]);

                $depRow = $this->db->prepare('SELECT COUNT(*) AS c, COALESCE(SUM(montant), 0) AS s FROM depenses WHERE user_id = ?');
                $depRow->execute([$userId]);
                $dep = $depRow->fetch() ?: ['c' => 0, 's' => 0];
                $counts['depenses_count'] = (int) $dep['c'];
                $counts['depenses_total'] = (float) $dep['s'];

                $counts['notifications_unread'] = (int) $this->scalar(
                    'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0',
                    [$userId]
                );
            } else {
                $counts['residus'] = (int) $this->scalar(
                    "SELECT COUNT(*) FROM residu_annonces WHERE statut = 'Publiée' AND COALESCE(masquee, 0) = 0"
                );
            }
        } catch (Throwable) {
            // Repli silencieux avec compteurs à 0 si une table n'est pas encore initialisée.
        }

        $fmtNum = static fn(float $n, int $dec = 0): string => number_format($n, $dec, $isEn ? '.' : ',', ' ');

        $modules = [
            [
                'id' => 'equipements',
                'icon' => 'agriculture',
                'title' => $isEn ? 'Agricultural Equipment' : 'Équipements agricoles',
                'subtitle' => $isEn ? 'Tractor, machinery & maintenance logbook' : 'Tracteur, matériel & suivi des maintenances',
                'description' => $isEn
                    ? 'Track your tractors, plows, pumps, service schedules, and equipment health score.'
                    : 'Suivez vos tracteurs, outils, pannes, maintenances préventives et score de santé du parc.',
                'badge' => $loggedIn
                    ? ($counts['equipements'] . ' ' . ($isEn ? 'machines' : 'équipements'))
                    : ($isEn ? 'Tractor & Fleet' : 'Tracteur & Parc'),
                'route' => route('equipements'),
                'photo' => 'public/stitch/assets/images/Atelier agricole sous l’olivier.png',
                'hotspot' => [0.73, 0.48],
                'hotspotLabel' => $isEn ? 'Inspect tractor & machinery' : 'Cliquer sur le tracteur',
                'alertCount' => 0,
            ],
            [
                'id' => 'elevage',
                'icon' => 'pets',
                'title' => $isEn ? 'Livestock & Animal Health' : 'Élevage & santé animale',
                'subtitle' => $isEn ? 'Barbarine sheep, dairy cows, vaccines & yields' : 'Moutons Barbarins, bovins, vaccins & productions',
                'description' => $isEn
                    ? 'Manage herds, veterinary checkups, vaccinations (bluetongue, enterotoxemia), births, and milk/wool yields.'
                    : 'Gérez vos troupeaux, suivis vétérinaires, vaccins (langue bleue, entérotoxémie), naissances et productions.',
                'badge' => $loggedIn
                    ? ($counts['animaux_tetes'] . ' ' . ($isEn ? 'heads' : 'têtes'))
                    : ($isEn ? 'Herds & Vet care' : 'Troupeaux & Soins'),
                'route' => route('elevage'),
                'photo' => 'public/stitch/assets/images/elevage-agrigreen.jpg',
                'hotspot' => [0.30, 0.68],
                'hotspotLabel' => $isEn ? 'Inspect Barbarine sheep & herd' : 'Cliquer sur les moutons & le troupeau',
                'alertCount' => $counts['vet_alertes'],
            ],
            [
                'id' => 'parcelles',
                'icon' => 'landscape',
                'title' => $isEn ? 'Plots & Crops' : 'Parcelles & cultures',
                'subtitle' => $isEn ? 'Olive groves, wheat fields & vegetable rows' : 'Oliveraies, blé, maraîchage & saisons',
                'description' => $isEn
                    ? 'Map your Tunisian plots, manage soil types, crop cycles, harvests, archives, and agronomy statistics.'
                    : 'Pilotez vos parcelles, types de sol, cycles de cultures, récoltes, archives et statistiques.',
                'badge' => $loggedIn
                    ? ($counts['parcelles'] . ' ' . ($isEn ? 'plots' : 'parcelles') . ' · ' . $counts['cultures'] . ' ' . ($isEn ? 'crops' : 'cultures'))
                    : ($isEn ? 'Fields & Olive groves' : 'Champs & Oliveraies'),
                'route' => route('parcelles'),
                'photo' => 'public/stitch/assets/images/parcelles-cultures-agrigreen.jpg',
                'hotspot' => [0.64, 0.64],
                'hotspotLabel' => $isEn ? 'Explore plots & crops' : 'Cliquer sur les parcelles & cultures',
                'alertCount' => 0,
            ],
            [
                'id' => 'irrigation',
                'icon' => 'water_drop',
                'title' => $isEn ? 'Smart Irrigation' : 'Gestion de l’irrigation',
                'subtitle' => $isEn ? 'Drip lines, sprinklers & water reservoir' : 'Goutte-à-goutte, asperseurs & bassin solaire',
                'description' => $isEn
                    ? 'Plan irrigation schedules, log watering sessions, monitor water volume, and export Excel reports.'
                    : 'Planifiez vos arrosages, suivez les débits et volumes d’eau consommés et exportez vos bilans.',
                'badge' => $loggedIn
                    ? ($counts['irrigation_plans'] . ' ' . ($isEn ? 'plans' : 'plans') . ' · ' . $fmtNum($counts['irrigation_volume']) . ' L')
                    : ($isEn ? 'Water saving' : 'Économie d’eau'),
                'route' => route('irrigation'),
                'photo' => 'public/stitch/assets/images/irrigation-agrigreen.jpg',
                'hotspot' => [0.46, 0.56],
                'hotspotLabel' => $isEn ? 'Manage irrigation & sprinklers' : 'Cliquer sur l’irrigation & asperseurs',
                'alertCount' => 0,
            ],
            [
                'id' => 'boutique',
                'icon' => 'storefront',
                'title' => $isEn ? 'Agricultural Store' : 'Boutique agricole',
                'subtitle' => $isEn ? 'Direct farm-to-farm market & orders' : 'Vente & achat direct entre agriculteurs',
                'description' => $isEn
                    ? 'Buy and sell livestock, tractors, olive oil, harvests, and seeds directly with Tunisian farmers.'
                    : 'Achetez et vendez animaux, matériel, récoltes et semences en direct entre agriculteurs tunisiens.',
                'badge' => $counts['boutique_actifs'] . ' ' . ($isEn ? 'listings' : 'annonces'),
                'route' => route('boutique'),
                'photo' => 'public/stitch/assets/images/boutique-agrigreen.jpg',
                'hotspot' => [0.44, 0.54],
                'hotspotLabel' => $isEn ? 'Enter AgriGreen Store' : 'Entrer dans la Boutique agricole',
                'alertCount' => $counts['boutique_commandes_attente'],
            ],
            [
                'id' => 'residus',
                'icon' => 'recycling',
                'title' => $isEn ? 'Residue Valorization' : 'Valorisation des résidus',
                'subtitle' => $isEn ? 'Compost, olive pomace & straw bales' : 'Compost, grignons d’olive & ballots de paille',
                'description' => $isEn
                    ? 'Turn agricultural residues into value: publish offers, discover nearby biomass, and cut waste.'
                    : 'Valorisez vos grignons, pailles et tailles d’olivier grâce à l’économie circulaire locale.',
                'badge' => $counts['residus'] . ' ' . ($isEn ? 'offers' : 'offres'),
                'route' => route('residus'),
                'photo' => 'public/stitch/assets/images/residus-agricoles-agrigreen.jpg',
                'hotspot' => [0.56, 0.68],
                'hotspotLabel' => $isEn ? 'Explore compost & residues' : 'Cliquer sur le compost & résidus',
                'alertCount' => 0,
            ],
            [
                'id' => 'conseils',
                'icon' => 'menu_book',
                'title' => $isEn ? 'Ecological Guides' : 'Conseils écologiques',
                'subtitle' => $isEn ? 'Agronomist & farmer field consultations' : 'Agronome & bonnes pratiques durables',
                'description' => $isEn
                    ? 'Practical guides on animal diseases, crop protection, drip irrigation, and Mediterranean soil fertility.'
                    : 'Fiches pratiques sur les maladies animales et végétales, l’eau et la fertilité des sols tunisiens.',
                'badge' => $counts['articles'] . ' ' . ($isEn ? 'guides' : 'fiches'),
                'route' => route('conseils'),
                'photo' => 'public/stitch/assets/images/Conseils agricoles au cœur de l’oliveraie.png',
                'hotspot' => [0.50, 0.50],
                'hotspotLabel' => $isEn ? 'Read ecological guides' : 'Consulter les conseils écologiques',
                'alertCount' => 0,
            ],
            [
                'id' => 'forum',
                'icon' => 'forum',
                'title' => $isEn ? 'Farmers Community Forum' : 'Forum d’entraide',
                'subtitle' => $isEn ? 'Farmers sharing advice under the olive tree' : 'Discussions & entraide entre agriculteurs',
                'description' => $isEn
                    ? 'Ask questions, get field-tested answers from fellow farmers, and mark best solutions.'
                    : 'Posez vos questions terrain, partagez vos remèdes et échangez avec la communauté agricole.',
                'badge' => $counts['forum_sujets'] . ' ' . ($isEn ? 'topics' : 'discussions'),
                'route' => route('forum'),
                'photo' => 'public/stitch/assets/images/conseils-ecologiques-agrigreen.jpg',
                'hotspot' => [0.48, 0.44],
                'hotspotLabel' => $isEn ? 'Join farmers discussion' : 'Rejoindre les agriculteurs (Forum)',
                'alertCount' => 0,
            ],
            [
                'id' => 'depenses',
                'icon' => 'account_balance_wallet',
                'title' => $isEn ? 'Farm Budget & Expenses' : 'Budget & dépenses',
                'subtitle' => $isEn ? 'Farmhouse ledger, costs & monthly analytics' : 'Maison de la ferme, comptabilité & bilans',
                'description' => $isEn
                    ? 'Control monthly farm expenses, set budget ceilings, receive alerts, and export financial statements.'
                    : 'Maîtrisez vos dépenses par catégorie, plafonds mensuels, alertes budgétaires et exports Excel.',
                'badge' => $loggedIn
                    ? ($fmtNum($counts['depenses_total'], 0) . ' DT')
                    : ($isEn ? 'Farm Ledger' : 'Gestion financière'),
                'route' => route('depenses'),
                'photo' => 'public/stitch/assets/images/Gestion des dépenses agricoles au champ.png',
                'hotspot' => [0.36, 0.62],
                'hotspotLabel' => $isEn ? 'Open farm budget & ledger' : 'Ouvrir le carnet des dépenses',
                'alertCount' => 0,
            ],
        ];

        $name = (string) ($account['name'] ?? '');
        $initials = strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $name) ?: 'AG', 0, 2));
        $hasAvatar = !empty($account['has_avatar']);

        return [
            'mode' => $loggedIn ? 'farmer' : 'guest',
            'page' => $page,
            'lang' => $lang,
            'user' => [
                'loggedIn' => $loggedIn,
                'name' => $name,
                'initials' => $initials,
                'avatarUrl' => $hasAvatar ? route('avatar') . '&v=' . (int) ($_SESSION['avatar_v'] ?? 1) : '',
            ],
            'urls' => [
                'login' => route('connexion'),
                'register' => route('inscription'),
                'classic' => route($page) . '&view=classic',
                'settings' => route('parametres'),
                'logout' => route('deconnexion'),
                'notifications' => route('notifications'),
                'langSwitch' => langSwitchUrl($isEn ? 'fr' : 'en'),
            ],
            'csrf' => (string) ($_SESSION['csrf'] ?? ''),
            'summary' => $counts,
            'modules' => $modules,
            'i18n' => [
                'loading' => $isEn ? 'Preparing your 3D Tunisian Farm…' : 'Préparation de votre ferme tunisienne 3D…',
                'exploreTitle' => $isEn ? 'Welcome to AgriGreen 3D' : 'Bienvenue sur la Ferme AgriGreen 3D',
                'exploreSubtitle' => $isEn
                    ? 'Orbit around a living Tunisian farm. Click the tractor, sheep, olive fields, sprinklers, market stall, or farmers to open each module.'
                    : 'Explorez une exploitation agricole tunisienne vivante en 3D. Cliquez sur le tracteur, les moutons, l’oliveraie, l’irrigation, la boutique ou les agriculteurs pour ouvrir chaque module.',
                'exploreBtn' => $isEn ? 'Explore the 3D Farm' : 'Explorer la ferme 3D',
                'hintIdle' => $isEn
                    ? 'Drag left/right or scroll to tour the farm at eye level · Click any scene to enter'
                    : 'Glissez gauche/droite ou molette pour parcourir la ferme à hauteur d’yeux · Cliquez sur la scène pour entrer',
                'openingModule' => $isEn ? 'Opening module' : 'Ouverture du module',
                'authRequiredEyebrow' => $isEn ? 'Farmer Space Required' : 'Espace agriculteur requis',
                'authRequiredText' => $isEn
                    ? 'Sign in or create your free Tunisian farmer account to unlock this module and manage your farm.'
                    : 'Connectez-vous ou créez votre compte agriculteur gratuit pour accéder à ce module et gérer votre exploitation.',
                'signIn' => $isEn ? 'Sign in' : 'Se connecter',
                'signUp' => $isEn ? 'Create an account' : 'Créer un compte',
                'close' => $isEn ? 'Back to 3D Farm' : 'Retour à la ferme 3D',
                'classicView' => $isEn ? 'Classic view' : 'Vue classique',
                'resetCam' => $isEn ? 'Reset view' : 'Recentrer',
                'day' => $isEn ? 'Day' : 'Jour',
                'sunset' => $isEn ? 'Sunset' : 'Coucher',
                'night' => $isEn ? 'Night' : 'Nuit',
                'soundOn' => $isEn ? 'Farm audio on' : 'Son nature actif',
                'soundOff' => $isEn ? 'Farm audio off' : 'Son nature coupé',
                'menu' => $isEn ? 'Modules' : 'Modules',
                'openNow' => $isEn ? 'Open module' : 'Ouvrir le module',
            ],
        ];
    }

    private function scalar(string $sql, array $params = []): mixed
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
}
