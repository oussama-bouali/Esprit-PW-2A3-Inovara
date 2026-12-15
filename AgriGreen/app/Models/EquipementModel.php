<?php
declare(strict_types=1);

final class EquipementModel
{
    public function __construct(private PDO $db) {}

    public function owners(): array
    {
        return $this->db->query("SELECT id,username,email FROM users WHERE role='user' ORDER BY username")
            ->fetchAll();
    }

    public function forUser(int $userId, array $filters = []): array
    {
        [$conditions, $values] = $this->filterConditions($filters);
        $conditions[] = 'e.user_id=?';
        $statement = $this->db->prepare(
            'SELECT e.* FROM equipements e WHERE ' . implode(' AND ', $conditions) . ' ORDER BY e.id DESC'
        );
        $statement->execute(array_merge($values, [$userId]));
        return $statement->fetchAll();
    }

    public function equipmentFilterOptions(?int $userId = null): array
    {
        $scope = $userId === null ? '' : ' WHERE user_id=?';
        $types = $this->db->prepare('SELECT DISTINCT type FROM equipements' . $scope . ' ORDER BY type');
        $states = $this->db->prepare('SELECT DISTINCT etat FROM equipements' . $scope . ' ORDER BY etat');
        $params = $userId === null ? [] : [$userId];
        $types->execute($params);
        $states->execute($params);
        return [
            'types' => array_values(array_filter($types->fetchAll(PDO::FETCH_COLUMN), 'is_string')),
            'states' => array_values(array_filter($states->fetchAll(PDO::FETCH_COLUMN), 'is_string')),
        ];
    }

    private function filterConditions(array $filters): array
    {
        $conditions = [];
        $values = [];
        $query = trim((string) ($filters['q'] ?? ''));
        if ($query !== '') {
            $conditions[] = '(e.nom LIKE ? OR e.type LIKE ? OR e.etat LIKE ? OR CAST(e.id AS CHAR) LIKE ?)';
            $pattern = '%' . $query . '%';
            array_push($values, $pattern, $pattern, $pattern, $pattern);
        }
        foreach (['type' => 'type', 'etat' => 'etat'] as $filter => $column) {
            if (($filters[$filter] ?? '') !== '') {
                $conditions[] = 'e.' . $column . '=?';
                $values[] = $filters[$filter];
            }
        }
        if (($filters['date_from'] ?? '') !== '') {
            $conditions[] = 'e.date_acquisition>=?';
            $values[] = $filters['date_from'];
        }
        if (($filters['date_to'] ?? '') !== '') {
            $conditions[] = 'e.date_acquisition<=?';
            $values[] = $filters['date_to'];
        }
        return [$conditions, $values];
    }

    public function maintenancesForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT m.*,e.nom AS equipement_nom,e.type AS equipement_type
             FROM maintenances m
             JOIN equipements e ON e.id=m.equipement_id
             WHERE e.user_id=? ORDER BY m.date_maintenance DESC,m.id DESC'
        );
        $statement->execute([$userId]);
        return $statement->fetchAll();
    }

    private function ownerExists(int $userId): void
    {
        $statement = $this->db->prepare('SELECT id FROM users WHERE id=?');
        $statement->execute([$userId]);
        if (!$statement->fetchColumn()) {
            throw new DomainException('Le propriétaire sélectionné n’existe pas.');
        }
    }

    public function belongsTo(int $equipementId, int $userId): bool
    {
        $statement = $this->db->prepare('SELECT id FROM equipements WHERE id=? AND user_id=?');
        $statement->execute([$equipementId, $userId]);
        return (bool)$statement->fetchColumn();
    }

    public function saveForUser(int $userId, string $action, int $id, array $values = []): void
    {
        if (!in_array($action, ['create','update','delete'], true)) {
            throw new DomainException('Action inconnue.');
        }
        $this->ownerExists($userId);
        if ($action === 'create') {
            $statement = $this->db->prepare(
                'INSERT INTO equipements(user_id,nom,type,etat,date_acquisition) VALUES (?,?,?,?,?)'
            );
            $statement->execute([$userId,$values['nom'],$values['type'],$values['etat'],$values['date_acquisition']]);
            return;
        }
        if (!$this->belongsTo($id, $userId)) {
            throw new DomainException('Équipement introuvable ou non autorisé.');
        }
        if ($action === 'update') {
            $statement = $this->db->prepare(
                'UPDATE equipements SET nom=?,type=?,etat=?,date_acquisition=? WHERE id=? AND user_id=?'
            );
            $statement->execute([
                $values['nom'],$values['type'],$values['etat'],$values['date_acquisition'],$id,$userId,
            ]);
            return;
        }
        $count = $this->db->prepare('SELECT COUNT(*) FROM maintenances WHERE equipement_id=?');
        $count->execute([$id]);
        if ((int)$count->fetchColumn() > 0) {
            throw new DomainException('Cet équipement possède des maintenances : suppression bloquée.');
        }
        $statement = $this->db->prepare('DELETE FROM equipements WHERE id=? AND user_id=?');
        $statement->execute([$id,$userId]);
    }

    public function saveMaintenanceForUser(int $userId, string $action, int $id, array $values = []): void
    {
        if (!in_array($action, ['create','update','delete'], true)) {
            throw new DomainException('Action inconnue.');
        }
        if ($action !== 'delete') {
            if (!$this->belongsTo((int)$values['equipement_id'], $userId)) {
                throw new DomainException('Équipement introuvable ou non autorisé.');
            }
        }
        if ($action === 'create') {
            $statement = $this->db->prepare(
                'INSERT INTO maintenances(equipement_id,date_maintenance,description,cout) VALUES (?,?,?,?)'
            );
            $statement->execute([
                $values['equipement_id'],$values['date_maintenance'],$values['description'],$values['cout'],
            ]);
            return;
        }
        $check = $this->db->prepare(
            'SELECT m.id FROM maintenances m JOIN equipements e ON e.id=m.equipement_id
             WHERE m.id=? AND e.user_id=?'
        );
        $check->execute([$id,$userId]);
        if (!$check->fetchColumn()) {
            throw new DomainException('Maintenance introuvable ou non autorisée.');
        }
        if ($action === 'update') {
            $statement = $this->db->prepare(
                'UPDATE maintenances SET equipement_id=?,date_maintenance=?,description=?,cout=? WHERE id=?'
            );
            $statement->execute([
                $values['equipement_id'],$values['date_maintenance'],$values['description'],$values['cout'],$id,
            ]);
            return;
        }
        $statement = $this->db->prepare('DELETE FROM maintenances WHERE id=?');
        $statement->execute([$id]);
    }

    public function allForAdmin(array $filters = []): array
    {
        [$conditions, $values] = $this->filterConditions($filters);
        $where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
        $statement = $this->db->prepare(
            'SELECT e.*,u.username AS proprietaire,u.email AS email_proprietaire,
             (SELECT COUNT(*) FROM maintenances m WHERE m.equipement_id=e.id) AS nb_maintenances
             FROM equipements e JOIN users u ON u.id=e.user_id' . $where . '
             ORDER BY e.id DESC'
        );
        $statement->execute($values);
        return $statement->fetchAll();
    }

    public function allMaintenancesForAdmin(): array
    {
        return $this->db->query(
            'SELECT m.*,e.nom AS equipement_nom,e.type AS equipement_type,
             u.id AS proprietaire_id,u.username AS proprietaire
             FROM maintenances m
             JOIN equipements e ON e.id=m.equipement_id
             JOIN users u ON u.id=e.user_id
             ORDER BY m.date_maintenance DESC,m.id DESC'
        )->fetchAll();
    }

    public function adminSave(string $entity, string $action, int $id, array $values): void
    {
        if ($entity === 'equipement') {
            if ($action === 'create') {
                $this->ownerExists((int)$values['user_id']);
                $statement = $this->db->prepare(
                    'INSERT INTO equipements(user_id,nom,type,etat,date_acquisition) VALUES (?,?,?,?,?)'
                );
                $statement->execute([
                    $values['user_id'],$values['nom'],$values['type'],$values['etat'],$values['date_acquisition'],
                ]);
                return;
            }
            $exists = $this->db->prepare('SELECT id FROM equipements WHERE id=?');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) throw new DomainException('Équipement introuvable.');
            if ($action === 'update') {
                $this->ownerExists((int)$values['user_id']);
                $statement = $this->db->prepare(
                    'UPDATE equipements SET user_id=?,nom=?,type=?,etat=?,date_acquisition=? WHERE id=?'
                );
                $statement->execute([
                    $values['user_id'],$values['nom'],$values['type'],$values['etat'],$values['date_acquisition'],$id,
                ]);
                return;
            }
            if ($action === 'delete') {
                $count = $this->db->prepare('SELECT COUNT(*) FROM maintenances WHERE equipement_id=?');
                $count->execute([$id]);
                if ((int)$count->fetchColumn() > 0) {
                    throw new DomainException('Cet équipement possède des maintenances : suppression bloquée.');
                }
                $statement = $this->db->prepare('DELETE FROM equipements WHERE id=?');
                $statement->execute([$id]);
                return;
            }
        }
        if ($entity === 'maintenance') {
            $equipement = $this->db->prepare('SELECT id FROM equipements WHERE id=?');
            $equipement->execute([(int)$values['equipement_id']]);
            if (!$equipement->fetchColumn()) throw new DomainException('Équipement inexistant.');
            if ($action === 'create') {
                $statement = $this->db->prepare(
                    'INSERT INTO maintenances(equipement_id,date_maintenance,description,cout) VALUES (?,?,?,?)'
                );
                $statement->execute([
                    $values['equipement_id'],$values['date_maintenance'],$values['description'],$values['cout'],
                ]);
                return;
            }
            $exists = $this->db->prepare('SELECT id FROM maintenances WHERE id=?');
            $exists->execute([$id]);
            if (!$exists->fetchColumn()) throw new DomainException('Maintenance introuvable.');
            if ($action === 'update') {
                $statement = $this->db->prepare(
                    'UPDATE maintenances SET equipement_id=?,date_maintenance=?,description=?,cout=? WHERE id=?'
                );
                $statement->execute([
                    $values['equipement_id'],$values['date_maintenance'],$values['description'],$values['cout'],$id,
                ]);
                return;
            }
            if ($action === 'delete') {
                $statement = $this->db->prepare('DELETE FROM maintenances WHERE id=?');
                $statement->execute([$id]);
                return;
            }
        }
        throw new DomainException('Action ou entité inconnue.');
    }
}
