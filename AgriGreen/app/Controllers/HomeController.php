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
            $tasks = (new EquipmentTaskModel($db))->tasksFor($owner, false);
            $data['equipment_task_count'] = count(array_filter(
                $tasks,
                static fn(array $task): bool => in_array($task['status'], ['À faire', 'En cours'], true)
            ));
        } elseif ($page === 'accueil') {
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
            $data['annonces_publiees'] = $stmt->fetchAll();
            $data['articles_publies'] = array_slice((new ArticleModel($db))->all(true), 0, 6);

            $data['boutique_count'] = (int) $db->query(
                "SELECT COUNT(*)
                 FROM boutique_produits p
                 INNER JOIN users u ON u.id = p.user_id
                 WHERE p.statut = 'Disponible' AND (p.quantite IS NULL OR p.quantite > 0) AND COALESCE(u.is_banned, 0) = 0"
            )->fetchColumn();

            $data['boutique_teasers'] = $db->query(
                "SELECT p.type, p.localisation, p.quantite, p.unite
                 FROM boutique_produits p
                 INNER JOIN users u ON u.id = p.user_id
                 WHERE p.statut = 'Disponible' AND (p.quantite IS NULL OR p.quantite > 0) AND COALESCE(u.is_banned, 0) = 0
                 ORDER BY p.created_at DESC, p.id DESC
                 LIMIT 3"
            )->fetchAll();
        }

        return $data;
    }
}
