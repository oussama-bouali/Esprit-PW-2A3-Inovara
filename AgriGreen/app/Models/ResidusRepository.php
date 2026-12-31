<?php
declare(strict_types=1);

final class ResidusRepository
{
    public const PAGE_SIZE = 5;

    public function __construct(private PDO $db) {}

    public function catalogue(array $filters, bool $admin): array
    {
        $conditions = $admin ? ['1=1'] : ["a.statut='Publiée' AND a.masquee=0"];
        $params = [];
        foreach (['titre', 'type', 'localisation'] as $field) {
            if ($filters[$field] !== '') {
                $conditions[] = "a.$field LIKE ? ESCAPE '!'";
                $params[] = '%' . strtr($filters[$field], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            }
        }
        if ($admin && $filters['statut'] !== '') {
            $conditions[] = match ($filters['statut']) {
                'masquee' => "(a.masquee=1 OR a.statut='Suspendue')",
                'fermee' => "a.statut='Fermée'",
                default => "a.statut='Publiée' AND a.masquee=0",
            };
        }
        if ($filters['min'] !== '' || $filters['max'] !== '') {
            $unit = $filters['unite'];
            $weight = in_array($unit, ['kg', 't'], true);
            $conditions[] = $weight ? "a.unite IN ('kg','t')" : "a.unite IN ('L','m³')";
            $amount = "a.quantite * CASE WHEN a.unite IN ('t','m³') THEN 1000 ELSE 1 END";
            $factor = in_array($unit, ['t', 'm³'], true) ? 1000 : 1;
            foreach (['min' => '>=', 'max' => '<='] as $key => $operator) {
                if ($filters[$key] !== '') {
                    $conditions[] = "$amount $operator CAST(? AS DECIMAL(12,2)) * $factor";
                    $params[] = $filters[$key];
                }
            }
        }
        $where = implode(' AND ', $conditions);
        $count = (int) $this->query("SELECT COUNT(*) FROM residu_annonces a WHERE $where", $params)->fetchColumn();
        $pages = max(1, (int) ceil($count / self::PAGE_SIZE));
        $page = min($pages, $filters['p']);
        $offset = ($page - 1) * self::PAGE_SIZE;
        $direction = $filters['tri'] === 'ancien' ? 'ASC' : 'DESC';
        $limit = self::PAGE_SIZE;
        $rows = $this->query("SELECT a.*, u.username AS auteur, GREATEST(0, a.quantite - COALESCE(
            (SELECT SUM(d.quantite) FROM residu_demandes d WHERE d.annonce_id=a.id AND d.statut='Acceptée'),0)) AS disponible
            FROM residu_annonces a INNER JOIN users u ON u.id=a.user_id WHERE $where
            ORDER BY a.publie_le IS NULL, a.publie_le $direction, a.id $direction LIMIT $limit OFFSET $offset", $params)->fetchAll();
        if ($admin && $rows) {
            $ids = array_column($rows, 'id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $counts = $this->query("SELECT annonce_id,COUNT(*) FROM residu_demandes
                WHERE annonce_id IN ($placeholders) GROUP BY annonce_id", $ids)->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($rows as &$row) {
                $row['demandes'] = $counts[$row['id']] ?? 0;
            }
            unset($row);
        }
        return compact('rows', 'count', 'pages', 'page');
    }

    public function mine(int $actor): array
    {
        return $this->query("SELECT a.*, COALESCE(d.total,0) AS demandes FROM residu_annonces a
            LEFT JOIN (SELECT annonce_id,COUNT(*) AS total FROM residu_demandes GROUP BY annonce_id) d
                ON d.annonce_id=a.id
            WHERE a.user_id=? ORDER BY a.id DESC", [$actor])->fetchAll();
    }

    /**
     * Annonces publiques des autres agriculteurs qui ont encore du stock (atelier 3D).
     */
    public function market(int $actor, int $limit = 60): array
    {
        $limit = max(1, min(120, $limit));
        return $this->query("SELECT a.id, a.titre, a.type, a.quantite, a.unite, a.localisation, a.description,
            a.statut, a.publie_le, a.user_id, u.username AS auteur,
            GREATEST(0, a.quantite - COALESCE((SELECT SUM(d.quantite) FROM residu_demandes d
                WHERE d.annonce_id=a.id AND d.statut='Acceptée'),0)) AS disponible
            FROM residu_annonces a INNER JOIN users u ON u.id=a.user_id
            WHERE a.statut='Publiée' AND a.masquee=0 AND a.user_id<>?
              AND a.quantite > COALESCE((SELECT SUM(d.quantite) FROM residu_demandes d
                WHERE d.annonce_id=a.id AND d.statut='Acceptée'),0)
            ORDER BY a.publie_le IS NULL, a.publie_le DESC, a.id DESC LIMIT $limit", [$actor])->fetchAll();
    }

    public function detail(int $id, int $actor, bool $admin): ?array
    {
        $row = $this->query('SELECT a.*, u.username AS auteur FROM residu_annonces a
            INNER JOIN users u ON u.id=a.user_id WHERE a.id=?', [$id])->fetch();
        if (!$row || (!$admin && (int) $row['user_id'] !== $actor && !AnnonceResidu::isPublic($row))) {
            return null;
        }
        $row['attribue'] = $this->query("SELECT COALESCE(SUM(quantite),0) FROM residu_demandes
            WHERE annonce_id=? AND statut='Acceptée'", [$id])->fetchColumn();
        $row['disponible'] = number_format(max(0, $this->cents($row['quantite']) - $this->cents((string) $row['attribue'])) / 100, 2, '.', '');
        return $row;
    }

    public function publicListing(int $id): ?array
    {
        $row = $this->detail($id, 0, true);
        return $row && !(int) $row['masquee']
            && in_array($row['statut'], [AnnonceResidu::PUBLISHED, AnnonceResidu::CLOSED], true) ? $row : null;
    }

    public function demands(int $actor, ?int $listing = null): array
    {
        $where = $listing === null ? '(a.user_id=? OR d.demandeur_id=?)' : 'a.id=?';
        $params = $listing === null ? [$actor, $actor] : [$listing];
        return $this->query("SELECT d.*, a.titre, GREATEST(0, a.quantite - COALESCE(
            (SELECT SUM(accepted.quantite) FROM residu_demandes accepted
            WHERE accepted.annonce_id=a.id AND accepted.statut='Acceptée'),0)) AS stock,
            a.unite, a.statut AS annonce_statut,
            a.masquee, a.user_id AS proprietaire_id, s.username AS expediteur, u.username AS auteur
            FROM residu_demandes d INNER JOIN residu_annonces a ON a.id=d.annonce_id
            INNER JOIN users s ON s.id=d.demandeur_id INNER JOIN users u ON u.id=a.user_id
            WHERE $where ORDER BY d.id DESC", $params)->fetchAll();
    }

    public function publish(int $actor, AnnonceResidu $listing): void
    {
        $this->query("INSERT INTO residu_annonces
            (user_id,titre,type,quantite,unite,localisation,description,quantite_initiale,unite_initiale,statut,publie_le)
            VALUES (?,?,?,?,?,?,?,?,?,'Publiée',CURRENT_TIMESTAMP)",
            [$actor, ...$listing->fields(), $listing->quantite, $listing->unite]);
    }

    public function changeListing(int $actor, int $id, string $action, ?AnnonceResidu $listing): void
    {
        $this->transaction(function () use ($actor, $id, $action, $listing): void {
            $row = $this->lockListing($id);
            if ((int) $row['user_id'] !== $actor) {
                throw new DomainException('Annonce introuvable ou non autorisée.');
            }
            if ($action === 'close') {
                $this->query("UPDATE residu_annonces SET statut='Fermée' WHERE id=?", [$id]);
                return;
            }
            $hasDemands = (bool) $this->query('SELECT 1 FROM residu_demandes WHERE annonce_id=? LIMIT 1', [$id])->fetchColumn();
            if ($action === 'delete') {
                if ($hasDemands) {
                    throw new DomainException('Cette annonce a des demandes. Fermez-la pour conserver son historique.');
                }
                $this->query('DELETE FROM residu_annonces WHERE id=?', [$id]);
                return;
            }
            if (!$listing || $row['statut'] === AnnonceResidu::CLOSED) {
                throw new DomainException('Une annonce fermée ne peut plus être modifiée.');
            }
            if ($hasDemands && $listing->unite !== $row['unite']) {
                throw new DomainException('L’unité ne peut plus être modifiée après réception d’une demande.');
            }
            if ($this->cents($listing->quantite) < $this->cents($this->accepted($id))) {
                throw new DomainException('La quantité ne peut pas être inférieure au total déjà accepté.');
            }
            $this->query('UPDATE residu_annonces SET quantite_initiale=COALESCE(quantite_initiale,quantite),
                unite_initiale=COALESCE(unite_initiale,unite),titre=?,type=?,quantite=?,unite=?,localisation=?,description=? WHERE id=?',
                [...$listing->fields(), $id]);
            $this->closeIfExhausted($id, $listing->quantite);
        });
    }

    public function changeDemand(int $actor, int $id, string $action, ?DemandeResidu $demand): void
    {
        $this->transaction(function () use ($actor, $id, $action, $demand): void {
            $listingId = $action === 'request' ? $id : (int) $this->query(
                'SELECT annonce_id FROM residu_demandes WHERE id=?', [$id])->fetchColumn();
            if (!$listingId) {
                throw new DomainException('Demande introuvable.');
            }
            $listing = $this->lockListing($listingId);
            if ($action === 'request') {
                if ((int) $listing['user_id'] === $actor) {
                    throw new DomainException('Vous ne pouvez pas demander votre propre annonce.');
                }
                $this->checkAvailability($listing, $demand->quantite);
                $this->query('INSERT INTO residu_demandes (annonce_id,demandeur_id,quantite,message,envoyee_le)
                    VALUES (?,?,?,?,CURRENT_TIMESTAMP)', [$listingId, $actor, $demand->quantite, $demand->message]);
                return;
            }
            $row = $this->query('SELECT * FROM residu_demandes WHERE id=? FOR UPDATE', [$id])->fetch();
            if (!$row || $row['statut'] !== DemandeResidu::PENDING) {
                throw new DomainException('Demande introuvable ou déjà traitée.');
            }
            $senderAction = in_array($action, ['edit-request', 'cancel'], true);
            if ($actor !== (int) ($senderAction ? $row['demandeur_id'] : $listing['user_id'])) {
                throw new DomainException('Cette action ne vous est pas autorisée.');
            }
            if ($action === 'edit-request') {
                $this->checkAvailability($listing, $demand->quantite);
                $this->query('UPDATE residu_demandes SET quantite=?,message=? WHERE id=?',
                    [$demand->quantite, $demand->message, $id]);
                return;
            }
            if ($action === 'accept') {
                $this->checkAvailability($listing, $row['quantite']);
            }
            $this->query('UPDATE residu_demandes SET statut=? WHERE id=?', [DemandeResidu::nextStatus($action), $id]);
            if ($action === 'accept') $this->closeIfExhausted($listingId, $listing['quantite']);
        });
    }

    /** Caller holds the listing lock. Pending requests retain their history and can be refused or cancelled. */
    private function closeIfExhausted(int $id, string $quantity): void
    {
        if ($this->cents($quantity) === $this->cents($this->accepted($id))) {
            $this->query("UPDATE residu_annonces SET statut='Fermée' WHERE id=? AND statut='Publiée'", [$id]);
        }
    }

    public function moderate(int $id, bool $hide): void
    {
        $this->transaction(function () use ($id, $hide): void {
            $row = $this->lockListing($id);
            if ($row['statut'] === AnnonceResidu::CLOSED) {
                throw new DomainException('Une annonce fermée ne peut pas être modérée.');
            }
            $status = $hide ? $row['statut'] : AnnonceResidu::PUBLISHED;
            $this->query('UPDATE residu_annonces SET masquee=?,statut=? WHERE id=?', [(int) $hide, $status, $id]);
        });
    }

    public function statistics(string $from, string $to, ?int $owner = null): array
    {
        [$annWhere, $annParams] = $this->period('a.publie_le', $from, $to);
        [$demWhere, $demParams] = $this->period('d.envoyee_le', $from, $to);
        if ($owner !== null) {
            $annWhere .= ' AND a.user_id=?';
            $demWhere .= ' AND a.user_id=?';
            $annParams[] = $demParams[] = $owner;
        }
        $ann = $this->query("SELECT COUNT(*) AS total,
            COUNT(CASE WHEN a.statut='Publiée' AND a.masquee=0 THEN 1 END) AS publiees,
            COUNT(CASE WHEN a.statut='Fermée' THEN 1 END) AS fermees,
            COUNT(CASE WHEN a.statut<>'Fermée' AND (a.masquee=1 OR a.statut='Suspendue') THEN 1 END) AS masquees,
            COUNT(CASE WHEN a.publie_le IS NULL THEN 1 END) AS sans_date
            FROM residu_annonces a WHERE $annWhere", $annParams)->fetch();
        $dem = array_fill_keys([DemandeResidu::PENDING, DemandeResidu::ACCEPTED, DemandeResidu::REJECTED, DemandeResidu::CANCELLED], 0);
        foreach ($this->query("SELECT d.statut, COUNT(*) AS total FROM residu_demandes d
            INNER JOIN residu_annonces a ON a.id=d.annonce_id WHERE $demWhere GROUP BY d.statut", $demParams) as $row) {
            $dem[$row['statut']] = (int) $row['total'];
        }
        $monthly = $this->query("SELECT DATE_FORMAT(a.publie_le,'%Y-%m') AS label, COUNT(*) AS total
            FROM residu_annonces a WHERE $annWhere AND a.publie_le IS NOT NULL GROUP BY label ORDER BY label", $annParams)->fetchAll();
        $types = $this->query("SELECT a.type AS label, COUNT(*) AS total FROM residu_annonces a
            WHERE $annWhere GROUP BY a.type ORDER BY total DESC, label", $annParams)->fetchAll();
        $decided = $dem[DemandeResidu::ACCEPTED] + $dem[DemandeResidu::REJECTED];
        $rate = $decided ? round(100 * $dem[DemandeResidu::ACCEPTED] / $decided, 1) : null;
        return compact('ann', 'dem', 'monthly', 'types', 'rate');
    }

    private function period(string $column, string $from, string $to): array
    {
        $where = ['1=1'];
        $params = [];
        if ($from !== '') {
            $where[] = "$column >= ?";
            $params[] = $from;
        }
        if ($to !== '') {
            $where[] = "$column <= ?";
            $params[] = "$to 23:59:59";
        }
        return [implode(' AND ', $where), $params];
    }

    private function checkAvailability(array $listing, string $amount): void
    {
        if (!AnnonceResidu::isPublic($listing)) {
            throw new DomainException('Cette annonce est fermée ou masquée.');
        }
        $available = $this->cents($listing['quantite']) - $this->cents($this->accepted((int) $listing['id']));
        if ($this->cents($amount) > $available) {
            throw new DomainException('La quantité demandée dépasse la quantité disponible.');
        }
    }

    private function accepted(int $id): string
    {
        return (string) $this->query("SELECT COALESCE(SUM(quantite),0) FROM residu_demandes
            WHERE annonce_id=? AND statut='Acceptée' FOR UPDATE", [$id])->fetchColumn();
    }

    private function cents(string $value): int
    {
        [$integer, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return (int) $integer * 100 + (int) str_pad($fraction, 2, '0');
    }

    private function lockListing(int $id): array
    {
        $row = $this->query('SELECT * FROM residu_annonces WHERE id=? FOR UPDATE', [$id])->fetch();
        return $row ?: throw new DomainException('Annonce introuvable ou non autorisée.');
    }

    private function transaction(callable $operation): void
    {
        $this->db->beginTransaction();
        try {
            $operation();
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function query(string $sql, array $params): PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query;
    }
}
