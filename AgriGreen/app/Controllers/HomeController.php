<?php
declare(strict_types=1);

class HomeController extends BaseController
{
    protected function data(string $page): array
    {
        $data = parent::data($page);

        if ($page === 'agriculteur') {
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
            $data['elevage_kpis'] = (new ElevageModel($db))->kpis($owner);
            $forumModel = new ForumModel($db);
            $data['forum_kpis'] = $forumModel->kpis(null);
            $data['forum_recent'] = $forumModel->recentHighlights(2);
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
                $data['articles_publies'] = array_slice((new ArticleModel($db))->all(true), 0, 6);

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

        $viewMode = isset($_GET['view']) && $_GET['view'] === 'classic' ? 'classic' : '3d';
        $account = currentAccount();
        $isAdmin = $account !== null && (($account['role'] ?? '') === 'admin');
        if ($isAdmin) {
            $viewMode = 'classic';
        }
        $data['view_mode'] = $viewMode;
        if (in_array($page, ['accueil', 'agriculteur'], true) && $viewMode === '3d') {
            try {
                $data['farm3d'] = (new Farm3DModel(database()))->buildPayload($account, $page, currentLang());
            } catch (Throwable) {
                $data['view_mode'] = 'classic';
            }
        }

        return $data;
    }
}
