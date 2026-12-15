<?php
declare(strict_types=1);

final class AdminPlatformModel
{
    public function __construct(private PDO $db) {}

    public function log(int $userId, string $action, string $description): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt = $this->db->prepare('INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $action, $description, is_string($ip) ? substr($ip, 0, 45) : null]);
    }

    public function notify(?int $userId, string $title, string $message, ?string $link = null): void
    {
        $stmt = $this->db->prepare(
            "INSERT INTO notifications (user_id, titre, title, message, link, type, is_read)
             VALUES (?, ?, ?, ?, ?, 'platform', 0)"
        );
        $stmt->execute([$userId, $title, $title, $message, $link]);
    }

    public function users(): array
    {
        return $this->db->query(
            'SELECT u.id, u.username AS name, u.email, u.role, u.is_active, u.created_at,
                    COUNT(DISTINCT e.id) AS equipment_count,
                    COUNT(DISTINCT m.id) AS maintenance_count
             FROM users u
             LEFT JOIN equipements e ON e.user_id=u.id
             LEFT JOIN maintenances m ON m.equipement_id=e.id
             GROUP BY u.id, u.username, u.email, u.role, u.is_active, u.created_at
             ORDER BY u.created_at DESC'
        )->fetchAll();
    }

    public function equipmentStats(): array
    {
        $total = (int) $this->db->query('SELECT COUNT(*) FROM equipements')->fetchColumn();
        $users = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
        $admins = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
        $operational = (int) $this->db->query("SELECT COUNT(*) FROM equipements WHERE etat='Opérationnel'")->fetchColumn();
        $maintenanceCost = (float) $this->db->query('SELECT COALESCE(SUM(cout),0) FROM maintenances')->fetchColumn();
        $maintenanceTotal = (int) $this->db->query('SELECT COUNT(*) FROM maintenances')->fetchColumn();
        $rows = $this->db->query('SELECT e.* FROM equipements e')->fetchAll();
        $scores = array_map(static fn(array $row): int => (int) EquipmentHealthScore::evaluate($row)['health_score'], $rows);
        $average = $scores ? array_sum($scores) / count($scores) : 0.0;
        return [
            'total' => $total,
            'users' => $users,
            'admins' => $admins,
            'operational' => $operational,
            'maintenance_total' => $maintenanceTotal,
            'maintenance_cost' => $maintenanceCost,
            'average_score' => $average,
            'excellent' => count(array_filter($scores, static fn(int $score): bool => $score >= 80)),
            'good' => count(array_filter($scores, static fn(int $score): bool => $score >= 60 && $score < 80)),
            'average_condition' => count(array_filter($scores, static fn(int $score): bool => $score >= 40 && $score < 60)),
            'critical' => count(array_filter($scores, static fn(int $score): bool => $score < 40)),
        ];
    }

    public function equipment(): array
    {
        $rows = $this->db->query(
            'SELECT e.*, u.username AS owner_name, u.email AS owner_email,
                    COALESCE(m.maintenance_count,0) AS maintenance_count,
                    COALESCE(m.maintenance_cost,0) AS maintenance_cost
             FROM equipements e
             JOIN users u ON u.id=e.user_id
             LEFT JOIN (
               SELECT equipement_id, COUNT(*) AS maintenance_count, SUM(cout) AS maintenance_cost
               FROM maintenances GROUP BY equipement_id
             ) m ON m.equipement_id=e.id
             ORDER BY e.id DESC'
        )->fetchAll();
        return array_map(static fn(array $row): array => $row + EquipmentHealthScore::evaluate($row), $rows);
    }

    public function saveEquipment(int $actor, string $action, int $id, array $values): void
    {
        $this->db->beginTransaction();
        try {
            if ($action === 'delete') {
                $check = $this->db->prepare('SELECT nom FROM equipements WHERE id=?');
                $check->execute([$id]);
                $name = (string) $check->fetchColumn();
                if ($name === '') throw new DomainException('Équipement introuvable.');
                $child = $this->db->prepare('SELECT COUNT(*) FROM maintenances WHERE equipement_id=?');
                $child->execute([$id]);
                if ((int) $child->fetchColumn() > 0) throw new DomainException('Supprimez d’abord les maintenances liées.');
                $this->db->prepare('DELETE FROM equipements WHERE id=?')->execute([$id]);
                $this->log($actor, 'equipment.deleted', 'Équipement supprimé : ' . $name);
            } elseif ($action === 'create') {
                $stmt = $this->db->prepare('INSERT INTO equipements (user_id, nom, type, etat, date_acquisition) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([(int)$values['user_id'], $values['nom'], $values['type'], $values['etat'], $values['date_acquisition']]);
                $this->notify((int)$values['user_id'], 'Équipement ajouté', 'Votre équipement "' . $values['nom'] . '" a été ajouté.');
                $this->log($actor, 'equipment.created', 'Équipement créé : ' . $values['nom']);
            } else {
                $check = $this->db->prepare('SELECT id FROM equipements WHERE id=?');
                $check->execute([$id]);
                if (!$check->fetchColumn()) throw new DomainException('Équipement introuvable.');
                $stmt = $this->db->prepare('UPDATE equipements SET user_id=?, nom=?, type=?, etat=?, date_acquisition=? WHERE id=?');
                $stmt->execute([(int)$values['user_id'], $values['nom'], $values['type'], $values['etat'], $values['date_acquisition'], $id]);
                $this->notify((int)$values['user_id'], 'Équipement modifié', 'Votre équipement "' . $values['nom'] . '" a été modifié.');
                $this->log($actor, 'equipment.updated', 'Équipement modifié : ' . $values['nom']);
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function maintenances(): array
    {
        return $this->db->query(
            'SELECT m.*, e.nom AS equipment_name, e.user_id, u.username AS owner_name
             FROM maintenances m JOIN equipements e ON e.id=m.equipement_id JOIN users u ON u.id=e.user_id
             ORDER BY m.date_maintenance DESC, m.id DESC'
        )->fetchAll();
    }

    public function saveMaintenance(int $actor, string $action, int $id, array $values): void
    {
        if ($action === 'delete') {
            $stmt = $this->db->prepare('DELETE FROM maintenances WHERE id=?');
            $stmt->execute([$id]);
            $this->log($actor, 'maintenance.deleted', 'Maintenance supprimée #' . $id);
            return;
        }
        $equipment = $this->db->prepare('SELECT user_id, nom FROM equipements WHERE id=?');
        $equipment->execute([(int)$values['equipement_id']]);
        $owner = $equipment->fetch();
        if (!$owner) throw new DomainException('Équipement introuvable.');
        if ($action === 'create') {
            $stmt = $this->db->prepare('INSERT INTO maintenances (equipement_id, date_maintenance, description, cout, status) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([(int)$values['equipement_id'], $values['date_maintenance'], $values['description'], $values['cout'], $values['status']]);
            $this->notify((int)$owner['user_id'], 'Maintenance enregistrée', 'Une maintenance a été ajoutée à "' . $owner['nom'] . '".');
            $this->log($actor, 'maintenance.created', 'Maintenance ajoutée pour ' . $owner['nom']);
        } else {
            $stmt = $this->db->prepare('UPDATE maintenances SET equipement_id=?, date_maintenance=?, description=?, cout=?, status=? WHERE id=?');
            $stmt->execute([(int)$values['equipement_id'], $values['date_maintenance'], $values['description'], $values['cout'], $values['status'], $id]);
            $this->log($actor, 'maintenance.updated', 'Maintenance modifiée #' . $id);
        }
    }

    public function notifications(int $limit = 100): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.id, n.user_id, COALESCE(n.titre, n.title) AS titre, n.message, n.link,
                    n.is_read, n.type, n.created_at, u.username AS recipient_name
             FROM notifications n LEFT JOIN users u ON u.id=n.user_id
             ORDER BY n.created_at DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function activityLogs(int $limit = 200): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.*, u.username AS actor_name, u.role AS actor_role
             FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id
             ORDER BY l.created_at DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function categoryData(string $range = 'year'): array
    {
        $categories = $this->db->query('SELECT type AS label, COUNT(*) AS value FROM equipements GROUP BY type ORDER BY value DESC')->fetchAll();
        $conditions = $this->db->query('SELECT etat AS label, COUNT(*) AS value FROM equipements GROUP BY etat ORDER BY value DESC')->fetchAll();
        $costs = $this->db->query(
            "SELECT DATE_FORMAT(date_maintenance,'%Y-%m') AS label, SUM(cout) AS value
             FROM maintenances WHERE date_maintenance >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY DATE_FORMAT(date_maintenance,'%Y-%m') ORDER BY label"
        )->fetchAll();
        $registrations = $this->db->query(
            "SELECT DATE_FORMAT(created_at,'%Y-%m') AS label, COUNT(*) AS value
             FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY label"
        )->fetchAll();
        return ['categories' => $categories, 'conditions' => $conditions, 'costs' => $costs, 'registrations' => $registrations];
    }
}
