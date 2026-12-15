<?php
declare(strict_types=1);

final class EquipmentTaskModel
{
    public const STATUSES = ['À faire', 'En cours', 'Terminée', 'Annulée'];

    public function __construct(private PDO $db) {}

    public function tasksFor(int $userId, bool $isAdmin): array
    {
        $sql = 'SELECT t.id, t.equipment_id, t.created_by, t.assigned_to, t.title, t.description,
                       t.due_date, t.status, t.created_at, t.updated_at,
                       e.nom AS equipment_name, e.user_id AS owner_id,
                       assigned.username AS assignee_name, creator.username AS creator_name
                FROM equipment_tasks t
                INNER JOIN equipements e ON e.id = t.equipment_id
                INNER JOIN users assigned ON assigned.id = t.assigned_to
                LEFT JOIN users creator ON creator.id = t.created_by';
        if (!$isAdmin) {
            $sql .= ' WHERE e.user_id = ? OR t.assigned_to = ?';
        }
        $sql .= ' ORDER BY (t.due_date IS NULL), t.due_date, t.created_at DESC, t.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($isAdmin ? [] : [$userId, $userId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $owner = (int) $row['owner_id'] === $userId;
            $assignee = (int) $row['assigned_to'] === $userId;
            $row['can_manage'] = $isAdmin || $owner;
            $row['can_update_status'] = $isAdmin || $owner || $assignee;
        }
        unset($row);
        return $rows;
    }

    public function equipmentOptions(int $userId, bool $isAdmin): array
    {
        $sql = 'SELECT e.id, e.nom, e.user_id, u.username AS owner_name
                FROM equipements e INNER JOIN users u ON u.id = e.user_id';
        if (!$isAdmin) {
            $sql .= ' WHERE e.user_id = ?';
        }
        $sql .= ' ORDER BY u.username, e.nom, e.id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($isAdmin ? [] : [$userId]);
        return $stmt->fetchAll();
    }

    public function assigneeOptions(): array
    {
        return $this->db->query(
            "SELECT id, username FROM users
             WHERE role <> 'admin' AND is_active = 1 AND COALESCE(is_banned, 0) = 0
             ORDER BY username, id"
        )->fetchAll();
    }

    public function dashboardSummary(): array
    {
        $today = date('Y-m-d');
        $weekEnd = date('Y-m-d', strtotime('+7 days'));
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status IN ('À faire', 'En cours') THEN 1 ELSE 0 END) AS open_count,
                    SUM(CASE WHEN status IN ('À faire', 'En cours') AND due_date < ? THEN 1 ELSE 0 END) AS overdue_count,
                    SUM(CASE WHEN status IN ('À faire', 'En cours') AND due_date BETWEEN ? AND ? THEN 1 ELSE 0 END) AS due_soon_count
             FROM equipment_tasks"
        );
        $stmt->execute([$today, $today, $weekEnd]);
        $row = $stmt->fetch() ?: [];
        return [
            'total' => (int) ($row['total'] ?? 0),
            'open' => (int) ($row['open_count'] ?? 0),
            'overdue' => (int) ($row['overdue_count'] ?? 0),
            'due_soon' => (int) ($row['due_soon_count'] ?? 0),
        ];
    }

    public function upcomingTasks(int $limit = 6): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.id, t.title, t.due_date, t.status, e.nom AS equipment_name, u.username AS assignee_name
             FROM equipment_tasks t
             INNER JOIN equipements e ON e.id = t.equipment_id
             INNER JOIN users u ON u.id = t.assigned_to
             WHERE t.status IN ('À faire', 'En cours')
             ORDER BY (t.due_date IS NULL), t.due_date, t.id DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function create(int $actorId, bool $isAdmin, array $values): int
    {
        return $this->transaction(function () use ($actorId, $isAdmin, $values): int {
            $equipment = $this->equipment((int) $values['equipment_id']);
            $this->assertEquipmentManager($equipment, $actorId, $isAdmin);
            $this->assertAssignee((int) $values['assigned_to']);

            $stmt = $this->db->prepare(
                'INSERT INTO equipment_tasks
                    (equipment_id, created_by, assigned_to, title, description, due_date, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $values['equipment_id'],
                $actorId,
                (int) $values['assigned_to'],
                $values['title'],
                $values['description'],
                $values['due_date'],
                'À faire',
            ]);
            $id = (int) $this->db->lastInsertId();
            $this->log($actorId, 'equipment_task.created', 'Tâche créée : ' . $values['title']);
            $this->notifyAssignee((int) $values['assigned_to'], $id, $values['title']);
            return $id;
        });
    }

    public function update(int $actorId, bool $isAdmin, int $id, array $values): void
    {
        $this->transaction(function () use ($actorId, $isAdmin, $id, $values): void {
            $task = $this->task($id);
            $this->assertEquipmentManager(['user_id' => $task['owner_id']], $actorId, $isAdmin);
            $equipment = $this->equipment((int) $values['equipment_id']);
            $this->assertEquipmentManager($equipment, $actorId, $isAdmin);
            $this->assertAssignee((int) $values['assigned_to']);
            $this->assertStatus($values['status']);

            $stmt = $this->db->prepare(
                'UPDATE equipment_tasks
                 SET equipment_id = ?, assigned_to = ?, title = ?, description = ?, due_date = ?, status = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                (int) $values['equipment_id'],
                (int) $values['assigned_to'],
                $values['title'],
                $values['description'],
                $values['due_date'],
                $values['status'],
                $id,
            ]);
            $this->log($actorId, 'equipment_task.updated', 'Tâche modifiée : ' . $values['title']);
            if ((int) $task['assigned_to'] !== (int) $values['assigned_to']) {
                $this->notifyAssignee((int) $values['assigned_to'], $id, $values['title']);
            }
        });
    }

    public function changeStatus(int $actorId, bool $isAdmin, int $id, string $status): void
    {
        $this->assertStatus($status);
        $this->transaction(function () use ($actorId, $isAdmin, $id, $status): void {
            $task = $this->task($id);
            $isOwner = (int) $task['owner_id'] === $actorId;
            $isAssignee = (int) $task['assigned_to'] === $actorId;
            if (!$isAdmin && !$isOwner && !$isAssignee) {
                throw new DomainException('Vous ne pouvez pas modifier cette tâche.');
            }
            $stmt = $this->db->prepare('UPDATE equipment_tasks SET status = ? WHERE id = ?');
            $stmt->execute([$status, $id]);
            $this->log($actorId, 'equipment_task.status_changed', 'Statut de la tâche #' . $id . ' : ' . $status);
        });
    }

    public function delete(int $actorId, bool $isAdmin, int $id): void
    {
        $this->transaction(function () use ($actorId, $isAdmin, $id): void {
            $task = $this->task($id);
            $this->assertEquipmentManager(['user_id' => $task['owner_id']], $actorId, $isAdmin);
            $stmt = $this->db->prepare('DELETE FROM equipment_tasks WHERE id = ?');
            $stmt->execute([$id]);
            $this->log($actorId, 'equipment_task.deleted', 'Tâche supprimée : ' . $task['title']);
        });
    }

    private function equipment(int $id): array
    {
        $stmt = $this->db->prepare('SELECT id, user_id FROM equipements WHERE id = ?');
        $stmt->execute([$id]);
        $equipment = $stmt->fetch();
        if (!$equipment) {
            throw new DomainException('Équipement introuvable.');
        }
        return $equipment;
    }

    private function task(int $id): array
    {
        $lock = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
        $stmt = $this->db->prepare(
            'SELECT t.id, t.title, t.assigned_to, e.user_id AS owner_id
             FROM equipment_tasks t INNER JOIN equipements e ON e.id = t.equipment_id
             WHERE t.id = ?' . $lock
        );
        $stmt->execute([$id]);
        $task = $stmt->fetch();
        if (!$task) {
            throw new DomainException('Tâche introuvable.');
        }
        return $task;
    }

    private function assertEquipmentManager(array $equipment, int $actorId, bool $isAdmin): void
    {
        if (!$isAdmin && (int) $equipment['user_id'] !== $actorId) {
            throw new DomainException('Vous ne pouvez gérer que les tâches de vos équipements.');
        }
    }

    private function assertAssignee(int $userId): void
    {
        $stmt = $this->db->prepare(
            "SELECT id FROM users
             WHERE id = ? AND role <> 'admin' AND is_active = 1 AND COALESCE(is_banned, 0) = 0"
        );
        $stmt->execute([$userId]);
        if (!$stmt->fetchColumn()) {
            throw new DomainException('Choisissez un membre actif de l’exploitation.');
        }
    }

    private function assertStatus(string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            throw new DomainException('Statut de tâche invalide.');
        }
    }

    private function notifyAssignee(int $userId, int $taskId, string $title): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO notifications (user_id, titre, title, message, link, type, is_read)
             VALUES (?, ?, ?, ?, ?, ?, 0)'
        );
        $stmt->execute([
            $userId,
            'Nouvelle tâche d’équipement',
            'Nouvelle tâche d’équipement',
            'Une tâche vous a été attribuée : ' . $title,
            'index.php?page=taches-equipement&task=' . $taskId,
            'equipment_task',
        ]);
    }

    private function log(int $actorId, string $action, string $description): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)'
        );
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $stmt->execute([$actorId, $action, $description, is_string($ip) ? substr($ip, 0, 45) : null]);
    }

    private function transaction(callable $callback): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $callback();
            $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
