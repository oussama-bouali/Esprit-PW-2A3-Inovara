<?php
declare(strict_types=1);

class HomeController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        if ($page === 'agriculteur' && !empty($_GET['export'])) {
            ModuleExportService::handleExportIfRequested(database(), 'farmer-global', (int) ($_SESSION['user_id'] ?? 0), false);
        }
        if ($page === 'agriculteur' && (($_GET['format'] ?? '') === 'json')) {
            $data = $this->data($page);
            $payload = $this->buildFarmJson($data);
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
            echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
        parent::render($zone, $file, $title, $page);
    }

    private function buildFarmJson(array $data): array
    {
        $parcelles = $data['parcelles'] ?? [];
        $cultures = $data['cultures'] ?? [];
        $plans = $data['plans'] ?? [];
        $depenses = $data['depenses'] ?? [];
        $equipements = $data['equipements'] ?? [];
        $annonces = $data['annonces'] ?? [];
        $articles = $data['articles'] ?? [];
        $ik = $data['irrigation_kpis'] ?? [];
        $boutiqueProducts = $data['boutique_products'] ?? [];
        $boutiqueKpis = $data['boutique_kpis'] ?? [];
        $forumTopics = $data['forum_topics'] ?? [];
        $forumKpis = $data['forum_kpis'] ?? [];
        $elevageKpis = $data['elevage_kpis'] ?? [];
        $elevageAnimals = $data['elevage_animals'] ?? [];

        $usedByParcel = [];
        $cropsByParcel = [];
        foreach ($cultures as $c) {
            $pid = (int) ($c['parcelle_id'] ?? 0);
            $usedByParcel[$pid] = ($usedByParcel[$pid] ?? 0.0) + (float) ($c['superficie'] ?? 0);
            $cropsByParcel[$pid] = ($cropsByParcel[$pid] ?? 0) + 1;
        }

        $byCategory = [];
        $totalDepenses = 0.0;
        foreach ($depenses as $d) {
            $amt = (float) ($d['montant'] ?? 0);
            $totalDepenses += $amt;
            $cat = (string) ($d['categorie'] ?? 'Autre');
            $byCategory[$cat] = ($byCategory[$cat] ?? 0.0) + $amt;
        }
        arsort($byCategory);

        $opCount = 0;
        $maintCount = 0;
        $brokenCount = 0;
        foreach ($equipements as $eq) {
            $etat = (string) ($eq['etat'] ?? '');
            if ($etat === 'Opérationnel') {
                $opCount++;
            } elseif (str_contains($etat, 'Panne') || str_contains($etat, 'Hors')) {
                $brokenCount++;
            } else {
                $maintCount++;
            }
        }

        $totalResiduesQty = 0.0;
        foreach ($annonces as $a) {
            $totalResiduesQty += (float) ($a['quantite'] ?? 0);
        }

        $account = currentAccount();
        return [
            'farmer' => [
                'id' => (int) ($account['id'] ?? 0),
                'name' => (string) ($account['name'] ?? 'Agriculteur'),
            ],
            'parcelles' => array_map(static function (array $p) use ($usedByParcel, $cropsByParcel): array {
                $id = (int) ($p['id'] ?? 0);
                return [
                    'id' => $id,
                    'nom' => (string) ($p['nom'] ?? ''),
                    'superficie' => (float) ($p['superficie'] ?? 0),
                    'localisation' => (string) ($p['localisation'] ?? ''),
                    'statut' => (string) ($p['statut'] ?? 'Active'),
                    'sol' => (string) ($p['sol'] ?? ''),
                    'used_area' => round($usedByParcel[$id] ?? 0.0, 2),
                    'crop_count' => $cropsByParcel[$id] ?? 0,
                ];
            }, $parcelles),
            'cultures' => array_map(static fn(array $c): array => [
                'id' => (int) ($c['id'] ?? 0),
                'parcelle_id' => (int) ($c['parcelle_id'] ?? 0),
                'nom' => (string) ($c['nom'] ?? ''),
                'variete' => (string) ($c['variete'] ?? ''),
                'superficie' => (float) ($c['superficie'] ?? 0),
                'statut' => (string) ($c['statut'] ?? ''),
                'plantation' => (string) ($c['plantation'] ?? ''),
            ], $cultures),
            'irrigation' => [
                'plans' => array_map(static fn(array $pl): array => [
                    'id' => (int) ($pl['id'] ?? 0),
                    'parcelle_id' => (int) ($pl['parcelle_id'] ?? 0),
                    'nom' => (string) ($pl['nom'] ?? ''),
                    'methode' => (string) ($pl['methode'] ?? ''),
                    'frequence' => (int) ($pl['frequence'] ?? 0),
                    'statut' => (string) ($pl['statut'] ?? ''),
                ], $plans),
                'kpis' => [
                    'total_water' => (float) ($ik['total_water'] ?? 0),
                    'total_arrosages' => (int) ($ik['total_arrosages'] ?? 0),
                    'active_plans' => (int) ($ik['active_plans'] ?? 0),
                    'total_plans' => (int) ($ik['total_plans'] ?? count($plans)),
                    'overdue_plans' => (int) ($ik['overdue_plans'] ?? 0),
                ],
            ],
            'depenses' => [
                'total' => round($totalDepenses, 2),
                'count' => count($depenses),
                'by_category' => array_map(
                    static fn(string $k, float $v): array => ['categorie' => $k, 'total' => round($v, 2)],
                    array_keys($byCategory),
                    array_values($byCategory)
                ),
                'recent' => array_slice(array_map(static fn(array $d): array => [
                    'id' => (int) ($d['id'] ?? 0),
                    'categorie' => (string) ($d['categorie'] ?? ''),
                    'description' => (string) ($d['description'] ?? ''),
                    'montant' => (float) ($d['montant'] ?? 0),
                    'date_depense' => (string) ($d['date_depense'] ?? ''),
                ], $depenses), 0, 8),
            ],
            'equipements' => [
                'total' => count($equipements),
                'operational' => $opCount,
                'maintenance' => $maintCount,
                'broken' => $brokenCount,
                'items' => array_map(static fn(array $eq): array => [
                    'id' => (int) ($eq['id'] ?? 0),
                    'nom' => (string) ($eq['nom'] ?? ''),
                    'type' => (string) ($eq['type'] ?? ''),
                    'etat' => (string) ($eq['etat'] ?? ''),
                    'date_acquisition' => (string) ($eq['date_acquisition'] ?? ''),
                ], $equipements),
            ],
            'residus' => [
                'count' => count($annonces),
                'total_qty' => round($totalResiduesQty, 2),
                'annonces' => array_slice(array_map(static fn(array $a): array => [
                    'id' => (int) ($a['id'] ?? 0),
                    'titre' => (string) ($a['titre'] ?? ''),
                    'type' => (string) ($a['type'] ?? ''),
                    'quantite' => (float) ($a['quantite'] ?? 0),
                    'unite' => (string) ($a['unite'] ?? 'kg'),
                    'statut' => (string) ($a['statut'] ?? ''),
                ], $annonces), 0, 8),
            ],
            'conseils' => [
                'count' => count($articles),
                'articles' => array_map(static fn(array $ar): array => [
                    'id' => (int) ($ar['id'] ?? 0),
                    'titre' => (string) ($ar['titre'] ?? ''),
                    'categorie' => (string) ($ar['categorie_nom'] ?? $ar['categorie'] ?? 'Écologie'),
                    'views' => (int) ($ar['views'] ?? 0),
                ], $articles),
            ],
            'boutique' => [
                'available' => (int) ($boutiqueKpis['available_products'] ?? count($boutiqueProducts)),
                'total' => (int) ($boutiqueKpis['total_products'] ?? count($boutiqueProducts)),
                'orders' => (int) ($boutiqueKpis['total_orders'] ?? 0),
                'products' => array_map(static fn(array $p): array => [
                    'id' => (int) ($p['id'] ?? 0),
                    'nom' => (string) ($p['nom'] ?? ''),
                    'type' => (string) ($p['type'] ?? ''),
                    'prix' => (float) ($p['prix'] ?? 0),
                    'unite' => (string) ($p['unite'] ?? ''),
                    'vendeur' => (string) ($p['vendeur'] ?? ''),
                    'localisation' => (string) ($p['localisation'] ?? ''),
                    'statut' => (string) ($p['statut'] ?? 'Disponible'),
                ], $boutiqueProducts),
            ],
            'forum' => [
                'total_topics' => (int) ($forumKpis['total_topics'] ?? count($forumTopics)),
                'open_topics' => (int) ($forumKpis['open_topics'] ?? 0),
                'resolved_topics' => (int) ($forumKpis['resolved_topics'] ?? 0),
                'total_replies' => (int) ($forumKpis['total_replies'] ?? 0),
                'topics' => array_map(static fn(array $t): array => [
                    'id' => (int) ($t['id'] ?? 0),
                    'titre' => (string) ($t['titre'] ?? ''),
                    'categorie' => (string) ($t['categorie'] ?? ''),
                    'statut' => (string) ($t['statut'] ?? 'Ouvert'),
                    'auteur' => (string) ($t['auteur'] ?? ''),
                    'nb_reponses' => (int) ($t['nb_reponses'] ?? 0),
                ], $forumTopics),
            ],
            'elevage' => [
                'total_heads' => (int) ($elevageKpis['total_heads'] ?? 0),
                'total_lots' => (int) ($elevageKpis['total_lots'] ?? count($elevageAnimals)),
                'healthy_rate' => (float) ($elevageKpis['healthy_rate'] ?? 100),
                'attention_heads' => (int) ($elevageKpis['attention_heads'] ?? 0),
                'total_vet' => (int) ($elevageKpis['total_vet'] ?? 0),
                'milk_liters' => (float) ($elevageKpis['milk_liters'] ?? 0),
                'eggs_count' => (int) ($elevageKpis['eggs_count'] ?? 0),
                'honey_kg' => (float) ($elevageKpis['honey_kg'] ?? 0),
                'animals' => array_map(static fn(array $a): array => [
                    'id' => (int) ($a['id'] ?? 0),
                    'nom' => (string) ($a['nom'] ?? ''),
                    'espece' => (string) ($a['espece'] ?? ''),
                    'effectif' => (int) ($a['effectif'] ?? 0),
                    'etat_sante' => (string) ($a['etat_sante'] ?? 'Sain'),
                    'destination' => (string) ($a['destination'] ?? ''),
                ], $elevageAnimals),
            ],
            'extras' => [
                'elevage_heads' => (int) ($data['elevage_kpis']['total_heads'] ?? 0),
                'elevage_lots' => (int) ($data['elevage_kpis']['total_lots'] ?? 0),
                'forum_topics' => (int) ($data['forum_kpis']['total_topics'] ?? 0),
            ],
        ];
    }

    protected function data(string $page): array
    {
        $data = parent::data($page);

        if (in_array($page, ['agriculteur', 'rapport-ferme'], true)) {
            $db = database();
            $owner = (int) ($_SESSION['user_id'] ?? 0);
            $farm = new ParcelleModel($db);
            foreach (['parcelles', 'cultures'] as $table) {
                $data[$table] = $farm->list($table, $owner, false);
            }
            $team = new TeamModuleModel($db);
            $data['plans'] = $team->rows('irrigation', $owner);
            $data['depenses'] = $team->rows('depenses', $owner);
            $data['equipements'] = $team->rows('equipements', $owner);
            $data['annonces'] = $team->rows('residus', $owner);
            $data['irrigation_kpis'] = (new IrrigationModel($db))->kpis($owner);
            $elevageModel = new ElevageModel($db);
            $data['elevage_kpis'] = $elevageModel->kpis($owner);
            $data['elevage_animals'] = array_slice($elevageModel->listAnimals($owner), 0, 8);
            $boutiqueModel = new BoutiqueModel($db);
            $data['boutique_kpis'] = $boutiqueModel->kpis(null);
            $data['boutique_products'] = array_slice($boutiqueModel->listProducts(), 0, 8);
            $forumModel = new ForumModel($db);
            $data['forum_kpis'] = $forumModel->kpis(null);
            $data['forum_recent'] = $forumModel->recentHighlights(2);
            $data['forum_topics'] = array_slice($forumModel->listTopics(), 0, 8);
            $data['articles'] = ag_localize_articles(array_slice((new ArticleModel($db))->all(true), 0, 6));
        } elseif ($page === 'accueil') {
            $data['annonces_publiees'] = [];
            $data['articles_publies'] = [];
            $data['boutique_count'] = 0;
            $data['boutique_teasers'] = [];
            $data['forum_count'] = 0;
            $data['forum_teasers'] = [];
            try {
                $db = database();
                $stmt = $db->query(
                    "SELECT r.id, r.titre, r.type, r.quantite, COALESCE(r.unite, 'kg') AS unite,
                            r.localisation, r.description, r.statut, r.publie_le, u.username AS auteur
                     FROM residu_annonces r
                     JOIN users u ON u.id = r.user_id
                     WHERE r.statut = 'Publiée' AND COALESCE(r.masquee, 0) = 0
                     ORDER BY COALESCE(r.publie_le, '1970-01-01') DESC, r.id DESC
                     LIMIT 6"
                );
                $data['annonces_publiees'] = $stmt ? $stmt->fetchAll() : [];
                $data['articles_publies'] = ag_localize_articles(array_slice((new ArticleModel($db))->all(true), 0, 6));

                // Aperçu anonymisé de la Boutique agricole (sans prix ni contacts : suspense avant connexion)
                $cntStmt = $db->query(
                    "SELECT COUNT(*)
                     FROM boutique_produits p
                     INNER JOIN users u ON u.id = p.user_id
                     WHERE p.statut = 'Disponible' AND (p.quantite IS NULL OR p.quantite > 0) AND COALESCE(u.is_banned, 0) = 0"
                );
                $data['boutique_count'] = $cntStmt ? (int) $cntStmt->fetchColumn() : 0;

                $btqStmt = $db->query(
                    "SELECT p.type, p.localisation, p.quantite, p.unite
                     FROM boutique_produits p
                     INNER JOIN users u ON u.id = p.user_id
                     WHERE p.statut = 'Disponible' AND (p.quantite IS NULL OR p.quantite > 0) AND COALESCE(u.is_banned, 0) = 0
                     ORDER BY p.created_at DESC, p.id DESC
                     LIMIT 3"
                );
                $data['boutique_teasers'] = $btqStmt ? $btqStmt->fetchAll() : [];

                // Aperçu anonymisé du Forum d'entraide agricole
                $forumModel = new ForumModel($db);
                $data['forum_count'] = (int) ($forumModel->kpis(null)['total_topics'] ?? 0);
                $data['forum_teasers'] = $forumModel->recentHighlights(3);
            } catch (Throwable) {
                // La page d'accueil publique reste accessible avec des états vides si la base n'est pas prête.
            }
        }

        return $data;
    }
}
