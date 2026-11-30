<?php
declare(strict_types=1);

final class ParcelleModel
{
    public function __construct(private PDO $db) {}

    public function list(string $table, int $owner, bool $archived): array
    {
        $condition = $archived ? 'IS NOT NULL' : 'IS NULL';
        $sql = $table === 'parcelles'
            ? "SELECT * FROM parcelles WHERE proprietaire_id = ? AND archived_at $condition ORDER BY nom, id"
            : "SELECT c.*, p.nom AS parcelle FROM cultures c JOIN parcelles p ON p.id = c.parcelle_id
               WHERE p.proprietaire_id = ? AND c.archived_at $condition ORDER BY c.nom, c.id";
        return $this->query($sql, [$owner])->fetchAll();
    }

    public function change(string $table, string $action, int $id, int $owner, array $data): void
    {
        if (!in_array($table, ['parcelles', 'cultures'], true)) {
            throw new DomainException('Entité non autorisée.');
        }
        $this->db->beginTransaction();
        try {
            // Serialise writes for the same farm, including changes to its cultures.
            $this->query('SELECT id FROM users WHERE id = ? FOR UPDATE', [$owner]);
            $parcels = array_column($this->list('parcelles', $owner, false), null, 'id');
            $active = array_column($this->list($table, $owner, false), null, 'id');
            $archived = array_column($this->list($table, $owner, true), null, 'id');
            $record = ($active + $archived)[$id] ?? null;
            if ($action !== 'create' && !$record) {
                throw new DomainException('Cet élément est indisponible.');
            }
            if (in_array($action, ['update', 'archive'], true) && !isset($active[$id])
                || in_array($action, ['restore', 'delete'], true) && !isset($archived[$id])) {
                throw new DomainException('Cette action ne correspond pas à l’état de cet élément.');
            }
            if ($table === 'parcelles') {
                $cultures = array_filter($this->list('cultures', $owner, false),
                    static fn(array $culture): bool => (int) $culture['parcelle_id'] === $id);
                if ($action === 'archive' && $cultures) {
                    throw new DomainException('Archivez les cultures actives de cette parcelle avant de continuer.');
                }
                if ($action === 'delete' && $this->query('SELECT id FROM cultures WHERE parcelle_id = ?', [$id])->fetch()) {
                    throw new DomainException('Supprimez ou déplacez les cultures associées avant de supprimer cette parcelle.');
                }
                if ($action === 'update') {
                    $occupied = array_sum(array_map(static fn(array $crop): float => (float)$crop['superficie'], $cultures));
                    if ($occupied > (float)$data['superficie'] + 0.00001) {
                        throw new DomainException('La superficie de la parcelle doit couvrir la somme des cultures actives.');
                    }
                }
            } elseif (in_array($action, ['create', 'update', 'restore'], true)) {
                $values = $action === 'restore' ? $record : $data;
                $parcel = $parcels[$values['parcelle_id']] ?? null;
                if (!$parcel) {
                    throw new DomainException('Choisissez une parcelle active de votre exploitation.');
                }
                $otherCrops = array_filter($this->list('cultures', $owner, false),
                    static fn(array $crop): bool => (int)$crop['parcelle_id'] === (int)$values['parcelle_id']
                        && ($action !== 'update' || (int)$crop['id'] !== $id));
                $occupied = array_sum(array_map(static fn(array $crop): float => (float)$crop['superficie'], $otherCrops));
                if (!AreaRules::fits($parcel['superficie'], $occupied, $values['superficie'])) {
                    throw new DomainException('La superficie cumulée des cultures actives dépasse celle de la parcelle.');
                }
            }
            $this->write($table, $action, $id, $owner, $data);
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function write(string $table, string $action, int $id, int $owner, array $data): void
    {
        if ($action === 'create' || $action === 'update') {
            $columns = $table === 'parcelles' ? ['nom', 'superficie', 'localisation'] : ['nom', 'superficie', 'parcelle_id', 'plantation'];
            if ($action === 'create' && $table === 'parcelles') {
                $columns[] = 'proprietaire_id';
                $data['proprietaire_id'] = $owner;
            }
            $values = array_map(static fn(string $column) => $data[$column], $columns);
            if ($action === 'create') {
                $names = implode(', ', $columns);
                $params = implode(', ', array_fill(0, count($columns), '?'));
                $this->query("INSERT INTO $table ($names) VALUES ($params)", $values);
            } else {
                $assignments = implode(' = ?, ', $columns) . ' = ?';
                $this->query("UPDATE $table SET $assignments WHERE id = ?", [...$values, $id]);
            }
            return;
        }
        if ($action === 'delete') {
            $this->query("DELETE FROM $table WHERE id = ?", [$id]);
            return;
        }
        $date = $action === 'archive' ? 'CURRENT_TIMESTAMP' : 'NULL';
        $this->query("UPDATE $table SET archived_at = $date WHERE id = ?", [$id]);
    }

    private function query(string $sql, array $params): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
