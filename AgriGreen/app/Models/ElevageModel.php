<?php
declare(strict_types=1);

/**
 * Modèle Élevage & Santé Animale (FO & BO) :
 * - Gestion complète du cheptel & des troupeaux (liés aux agriculteurs et aux parcelles de pâturage/abri)
 * - Carnet sanitaire & suivis vétérinaires (vaccinations, soins, rappels automatiques sur la cloche)
 * - Journal de production animale (Lait, Œufs, Miel, Laine, Naissances avec mise à jour transactionnelle de l'effectif)
 * - KPI, statistiques par espèce/état sanitaire et données consolidées pour export Excel (.xlsx)
 */
final class ElevageModel
{
    public const ESPECES = [
        'Ovins (Moutons / Brebis)',
        'Bovins (Vaches / Veaux)',
        'Caprins (Chèvres)',
        'Volailles',
        'Apiculture (Ruches)',
        'Équidés',
        'Autre',
    ];

    public const SEXES = [
        'Mixte (Lot)',
        'Femelle',
        'Mâle',
    ];

    public const DESTINATIONS = [
        'Lait',
        'Viande',
        'Reproduction',
        'Œufs',
        'Miel',
        'Mixte',
    ];

    public const ETATS_SANTE = [
        'Sain',
        'Sous surveillance',
        'En traitement',
        'Gestation',
        'Quarantaine',
    ];

    public const TYPES_INTERVENTION = [
        'Vaccination',
        'Vermifugation / Antiparasitaire',
        'Traitement médical',
        'Contrôle vétérinaire',
        'Suivi gestation / Mise bas',
        'Parage / Tonte',
    ];

    public const TYPES_PRODUCTION = [
        'Lait',
        'Œufs',
        'Miel',
        'Laine',
        'Naissances',
    ];

    public const UNIT_BY_PRODUCTION = [
        'Lait' => 'L',
        'Œufs' => 'œuf(s)',
        'Miel' => 'kg',
        'Laine' => 'kg',
        'Naissances' => 'tête(s)',
    ];

    public static function unitForProduction(string $type): string
    {
        return self::UNIT_BY_PRODUCTION[$type] ?? 'unité(s)';
    }

    public function __construct(private PDO $db) {}

    public function listAnimals(?int $ownerId = null, array $filters = []): array
    {
        $where = [];
        $params = [];

        if ($ownerId !== null) {
            $where[] = 'a.user_id = ?';
            $params[] = $ownerId;
        } elseif (!empty($filters['user_id']) && (int) $filters['user_id'] > 0) {
            $where[] = 'a.user_id = ?';
            $params[] = (int) $filters['user_id'];
        }

        if (($filters['espece'] ?? '') !== '' && in_array($filters['espece'], self::ESPECES, true)) {
            $where[] = 'a.espece = ?';
            $params[] = $filters['espece'];
        }
        if (($filters['etat_sante'] ?? '') !== '' && in_array($filters['etat_sante'], self::ETATS_SANTE, true)) {
            $where[] = 'a.etat_sante = ?';
            $params[] = $filters['etat_sante'];
        }
        if (!empty($filters['parcelle_id']) && (int) $filters['parcelle_id'] > 0) {
            $where[] = 'a.parcelle_id = ?';
            $params[] = (int) $filters['parcelle_id'];
        }
        if (($filters['q'] ?? '') !== '') {
            $like = '%' . $filters['q'] . '%';
            $where[] = '(a.nom LIKE ? OR a.code_identification LIKE ? OR a.race LIKE ? OR COALESCE(p.nom, "") LIKE ? OR u.username LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql = 'SELECT a.id, a.user_id, a.parcelle_id, a.code_identification, a.nom, a.espece, a.race,
                       a.effectif, a.sexe, a.date_naissance, a.poids_moyen_kg, a.destination, a.etat_sante,
                       a.ration_jour_kg, a.notes, a.created_at, (a.photo_type IS NOT NULL) AS has_photo,
                       u.username AS proprietaire, u.email AS proprietaire_email,
                       p.nom AS parcelle_nom, p.localisation AS parcelle_localisation,
                       (SELECT COUNT(*) FROM suivis_veterinaires sv WHERE sv.animal_id = a.id) AS nb_soins,
                       (SELECT MIN(sv.prochain_rappel) FROM suivis_veterinaires sv WHERE sv.animal_id = a.id AND sv.prochain_rappel IS NOT NULL AND sv.prochain_rappel >= CURDATE()) AS prochain_rappel,
                       (SELECT COUNT(*) FROM suivis_veterinaires sv WHERE sv.animal_id = a.id AND sv.prochain_rappel IS NOT NULL AND sv.prochain_rappel <= CURDATE()) AS rappels_echus,
                       (SELECT COUNT(*) FROM productions_animales pa WHERE pa.animal_id = a.id) AS nb_productions
                FROM animaux a
                INNER JOIN users u ON u.id = a.user_id
                LEFT JOIN parcelles p ON p.id = a.parcelle_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY a.created_at DESC, a.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findAnimal(int $id, ?int $ownerId = null): ?array
    {
        $sql = 'SELECT a.id, a.user_id, a.parcelle_id, a.code_identification, a.nom, a.espece, a.race,
                       a.effectif, a.sexe, a.date_naissance, a.poids_moyen_kg, a.destination, a.etat_sante,
                       a.ration_jour_kg, a.notes, a.created_at, (a.photo_type IS NOT NULL) AS has_photo,
                       u.username AS proprietaire,
                       p.nom AS parcelle_nom, p.localisation AS parcelle_localisation
                FROM animaux a
                INNER JOIN users u ON u.id = a.user_id
                LEFT JOIN parcelles p ON p.id = a.parcelle_id
                WHERE a.id = ?' . ($ownerId !== null ? ' AND a.user_id = ?' : '');
        $stmt = $this->db->prepare($sql);
        $stmt->execute($ownerId !== null ? [$id, $ownerId] : [$id]);
        return $stmt->fetch() ?: null;
    }

    public function photo(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT photo_type AS mime, photo AS bytes FROM animaux WHERE id = ? AND photo_type IS NOT NULL');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function parcellesForOwner(?int $ownerId): array
    {
        if ($ownerId !== null) {
            $stmt = $this->db->prepare(
                'SELECT id, nom, localisation, superficie FROM parcelles WHERE proprietaire_id = ? AND archived_at IS NULL ORDER BY nom ASC'
            );
            $stmt->execute([$ownerId]);
            return $stmt->fetchAll();
        }
        return $this->db->query(
            'SELECT p.id, p.nom, p.localisation, p.superficie, p.proprietaire_id, u.username AS proprietaire
             FROM parcelles p INNER JOIN users u ON u.id = p.proprietaire_id
             WHERE p.archived_at IS NULL ORDER BY u.username ASC, p.nom ASC'
        )->fetchAll();
    }

    private function checkImageSize(?array $image): void
    {
        if ($image === null) {
            return;
        }
        $maxPacket = 0;
        try {
            $row = $this->db->query("SHOW VARIABLES LIKE 'max_allowed_packet'")->fetch();
            $maxPacket = isset($row['Value']) ? (int) $row['Value'] : 0;
        } catch (Throwable) {
            $maxPacket = 0;
        }
        $safeLimit = $maxPacket > 131072 ? ($maxPacket - 65536) : $maxPacket;
        if ($safeLimit > 0 && strlen($image['bytes']) > $safeLimit) {
            $kb = (int) floor($safeLimit / 1024);
            throw new DomainException('La photo dépasse la taille acceptée par MySQL (' . $kb . ' Ko max).');
        }
    }

    private function verifyParcelOwnership(?int $parcelleId, int $userId): ?int
    {
        if ($parcelleId === null || $parcelleId <= 0) {
            return null;
        }
        $stmt = $this->db->prepare('SELECT proprietaire_id, archived_at FROM parcelles WHERE id = ?');
        $stmt->execute([$parcelleId]);
        $row = $stmt->fetch();
        if (!$row || $row['archived_at'] !== null) {
            throw new DomainException('Parcelle de pâturage introuvable ou archivée.');
        }
        if ((int) $row['proprietaire_id'] !== $userId) {
            throw new DomainException('Cette parcelle appartient à un autre agriculteur.');
        }
        return $parcelleId;
    }

    public function createAnimal(int $userId, array $data, ?array $image): int
    {
        $this->checkImageSize($image);
        $parcelleId = $this->verifyParcelOwnership($data['parcelle_id'] ?? null, $userId);
        $stmt = $this->db->prepare(
            'INSERT INTO animaux (
                user_id, parcelle_id, code_identification, nom, espece, race, effectif, sexe,
                date_naissance, poids_moyen_kg, destination, etat_sante, ration_jour_kg, notes, photo_type, photo
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $parcelleId, $parcelleId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(3, $data['code_identification']);
        $stmt->bindValue(4, $data['nom']);
        $stmt->bindValue(5, $data['espece']);
        $stmt->bindValue(6, $data['race']);
        $stmt->bindValue(7, (int) $data['effectif'], PDO::PARAM_INT);
        $stmt->bindValue(8, $data['sexe']);
        $stmt->bindValue(9, $data['date_naissance'], $data['date_naissance'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(10, $data['poids_moyen_kg'], $data['poids_moyen_kg'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(11, $data['destination']);
        $stmt->bindValue(12, $data['etat_sante']);
        $stmt->bindValue(13, $data['ration_jour_kg'], $data['ration_jour_kg'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(14, $data['notes']);
        $stmt->bindValue(15, $image['mime'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(16, $image['bytes'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
        $stmt->execute();
        return (int) $this->db->lastInsertId();
    }

    public function updateAnimal(int $id, ?int $ownerId, array $data, ?array $image, bool $removePhoto): void
    {
        $existing = $this->findAnimal($id, $ownerId);
        if (!$existing) {
            throw new DomainException('Fiche animale introuvable ou non autorisée.');
        }
        $targetUserId = (int) $existing['user_id'];
        $this->checkImageSize($image);
        $parcelleId = $this->verifyParcelOwnership($data['parcelle_id'] ?? null, $targetUserId);

        if ($image !== null || $removePhoto) {
            $stmt = $this->db->prepare(
                'UPDATE animaux
                 SET parcelle_id = ?, code_identification = ?, nom = ?, espece = ?, race = ?, effectif = ?, sexe = ?,
                     date_naissance = ?, poids_moyen_kg = ?, destination = ?, etat_sante = ?, ration_jour_kg = ?, notes = ?,
                     photo_type = ?, photo = ?
                 WHERE id = ?'
            );
            $stmt->bindValue(1, $parcelleId, $parcelleId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(2, $data['code_identification']);
            $stmt->bindValue(3, $data['nom']);
            $stmt->bindValue(4, $data['espece']);
            $stmt->bindValue(5, $data['race']);
            $stmt->bindValue(6, (int) $data['effectif'], PDO::PARAM_INT);
            $stmt->bindValue(7, $data['sexe']);
            $stmt->bindValue(8, $data['date_naissance'], $data['date_naissance'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(9, $data['poids_moyen_kg'], $data['poids_moyen_kg'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(10, $data['destination']);
            $stmt->bindValue(11, $data['etat_sante']);
            $stmt->bindValue(12, $data['ration_jour_kg'], $data['ration_jour_kg'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(13, $data['notes']);
            $stmt->bindValue(14, $image['mime'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(15, $image['bytes'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
            $stmt->bindValue(16, $id, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $this->db->prepare(
                'UPDATE animaux
                 SET parcelle_id = ?, code_identification = ?, nom = ?, espece = ?, race = ?, effectif = ?, sexe = ?,
                     date_naissance = ?, poids_moyen_kg = ?, destination = ?, etat_sante = ?, ration_jour_kg = ?, notes = ?
                 WHERE id = ?'
            );
            $stmt->bindValue(1, $parcelleId, $parcelleId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(2, $data['code_identification']);
            $stmt->bindValue(3, $data['nom']);
            $stmt->bindValue(4, $data['espece']);
            $stmt->bindValue(5, $data['race']);
            $stmt->bindValue(6, (int) $data['effectif'], PDO::PARAM_INT);
            $stmt->bindValue(7, $data['sexe']);
            $stmt->bindValue(8, $data['date_naissance'], $data['date_naissance'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(9, $data['poids_moyen_kg'], $data['poids_moyen_kg'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(10, $data['destination']);
            $stmt->bindValue(11, $data['etat_sante']);
            $stmt->bindValue(12, $data['ration_jour_kg'], $data['ration_jour_kg'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(13, $data['notes']);
            $stmt->bindValue(14, $id, PDO::PARAM_INT);
            $stmt->execute();
        }
    }

    public function deleteAnimal(int $id, ?int $ownerId = null): void
    {
        $existing = $this->findAnimal($id, $ownerId);
        if (!$existing) {
            throw new DomainException('Fiche animale introuvable ou non autorisée.');
        }
        $this->db->prepare('DELETE FROM animaux WHERE id = ?')->execute([$id]);
    }

    // ── Carnet Sanitaire & Suivis Vétérinaires (Entité jointe #1) ──

    public function listVetRecords(?int $ownerId = null): array
    {
        $where = $ownerId !== null ? ' WHERE a.user_id = ?' : '';
        $stmt = $this->db->prepare(
            "SELECT sv.id, sv.animal_id, sv.type_intervention, sv.date_intervention, sv.prochain_rappel,
                    sv.veterinaire, sv.cout, sv.observations, sv.created_at,
                    a.nom AS animal_nom, a.espece AS animal_espece, a.code_identification,
                    u.username AS proprietaire
             FROM suivis_veterinaires sv
             INNER JOIN animaux a ON a.id = sv.animal_id
             INNER JOIN users u ON u.id = a.user_id
             $where
             ORDER BY sv.date_intervention DESC, sv.id DESC"
        );
        $stmt->execute($ownerId !== null ? [$ownerId] : []);
        return $stmt->fetchAll();
    }

    public function createVetRecord(?int $ownerId, array $data): int
    {
        $animal = $this->findAnimal((int) $data['animal_id'], $ownerId);
        if (!$animal) {
            throw new DomainException('Animal / troupeau introuvable.');
        }
        $stmt = $this->db->prepare(
            'INSERT INTO suivis_veterinaires (animal_id, type_intervention, date_intervention, prochain_rappel, veterinaire, cout, observations)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bindValue(1, (int) $data['animal_id'], PDO::PARAM_INT);
        $stmt->bindValue(2, $data['type_intervention']);
        $stmt->bindValue(3, $data['date_intervention']);
        $stmt->bindValue(4, $data['prochain_rappel'], $data['prochain_rappel'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(5, $data['veterinaire']);
        $stmt->bindValue(6, $data['cout']);
        $stmt->bindValue(7, $data['observations']);
        $stmt->execute();
        $vetId = (int) $this->db->lastInsertId();

        // Mise à jour facultative de l'état de santé du troupeau si demandée
        if (!empty($data['nouvel_etat_sante']) && in_array($data['nouvel_etat_sante'], self::ETATS_SANTE, true)) {
            $this->db->prepare('UPDATE animaux SET etat_sante = ? WHERE id = ?')
                ->execute([$data['nouvel_etat_sante'], (int) $data['animal_id']]);
        }

        return $vetId;
    }

    public function updateVetRecord(int $id, ?int $ownerId, array $data): void
    {
        $check = $this->db->prepare(
            'SELECT sv.id, a.user_id FROM suivis_veterinaires sv INNER JOIN animaux a ON a.id = sv.animal_id WHERE sv.id = ?'
        );
        $check->execute([$id]);
        $row = $check->fetch();
        if (!$row || ($ownerId !== null && (int) $row['user_id'] !== $ownerId)) {
            throw new DomainException('Intervention vétérinaire introuvable ou non autorisée.');
        }
        $animal = $this->findAnimal((int) $data['animal_id'], $ownerId);
        if (!$animal) {
            throw new DomainException('Animal / troupeau cible invalide.');
        }
        $stmt = $this->db->prepare(
            'UPDATE suivis_veterinaires
             SET animal_id = ?, type_intervention = ?, date_intervention = ?, prochain_rappel = ?, veterinaire = ?, cout = ?, observations = ?, rappel_lu = 0
             WHERE id = ?'
        );
        $stmt->bindValue(1, (int) $data['animal_id'], PDO::PARAM_INT);
        $stmt->bindValue(2, $data['type_intervention']);
        $stmt->bindValue(3, $data['date_intervention']);
        $stmt->bindValue(4, $data['prochain_rappel'], $data['prochain_rappel'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(5, $data['veterinaire']);
        $stmt->bindValue(6, $data['cout']);
        $stmt->bindValue(7, $data['observations']);
        $stmt->bindValue(8, $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function deleteVetRecord(int $id, ?int $ownerId = null): void
    {
        $check = $this->db->prepare(
            'SELECT sv.id, a.user_id FROM suivis_veterinaires sv INNER JOIN animaux a ON a.id = sv.animal_id WHERE sv.id = ?'
        );
        $check->execute([$id]);
        $row = $check->fetch();
        if (!$row || ($ownerId !== null && (int) $row['user_id'] !== $ownerId)) {
            throw new DomainException('Intervention vétérinaire introuvable ou non autorisée.');
        }
        $this->db->prepare('DELETE FROM suivis_veterinaires WHERE id = ?')->execute([$id]);
    }

    // ── Journal de Production Animale (Entité jointe #2) ──

    public function listProductions(?int $ownerId = null): array
    {
        $where = $ownerId !== null ? ' WHERE a.user_id = ?' : '';
        $stmt = $this->db->prepare(
            "SELECT pa.id, pa.animal_id, pa.type_production, pa.quantite, pa.unite, pa.date_production, pa.qualite_notes,
                    a.nom AS animal_nom, a.espece AS animal_espece,
                    u.username AS proprietaire
             FROM productions_animales pa
             INNER JOIN animaux a ON a.id = pa.animal_id
             INNER JOIN users u ON u.id = a.user_id
             $where
             ORDER BY pa.date_production DESC, pa.id DESC"
        );
        $stmt->execute($ownerId !== null ? [$ownerId] : []);
        return $stmt->fetchAll();
    }

    public function createProduction(?int $ownerId, array $data, bool $syncBirthHeadcount = true): int
    {
        $animal = $this->findAnimal((int) $data['animal_id'], $ownerId);
        if (!$animal) {
            throw new DomainException('Animal / troupeau introuvable.');
        }
        $unite = self::unitForProduction((string) $data['type_production']);
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO productions_animales (animal_id, type_production, quantite, unite, date_production, qualite_notes)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                (int) $data['animal_id'],
                $data['type_production'],
                $data['quantite'],
                $unite,
                $data['date_production'],
                $data['qualite_notes'],
            ]);
            $prodId = (int) $this->db->lastInsertId();

            // Règle métier : si Naissances et synchronisation activée, incrémenter automatiquement l'effectif du troupeau
            if ($data['type_production'] === 'Naissances' && $syncBirthHeadcount) {
                $born = max(0, (int) round((float) $data['quantite']));
                if ($born > 0) {
                    $this->db->prepare('UPDATE animaux SET effectif = effectif + ? WHERE id = ?')
                        ->execute([$born, (int) $data['animal_id']]);
                }
            }
            $this->db->commit();
            return $prodId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteProduction(int $id, ?int $ownerId = null): void
    {
        $check = $this->db->prepare(
            'SELECT pa.id, a.user_id FROM productions_animales pa INNER JOIN animaux a ON a.id = pa.animal_id WHERE pa.id = ?'
        );
        $check->execute([$id]);
        $row = $check->fetch();
        if (!$row || ($ownerId !== null && (int) $row['user_id'] !== $ownerId)) {
            throw new DomainException('Enregistrement de production introuvable ou non autorisé.');
        }
        $this->db->prepare('DELETE FROM productions_animales WHERE id = ?')->execute([$id]);
    }

    // ── Rappels sanitaires (Bannière prioritaire + Cloche de notifications) ──

    public function upcomingAndOverdueReminders(?int $ownerId, int $daysAhead = 7): array
    {
        $where = $ownerId !== null ? 'AND a.user_id = ?' : '';
        $stmt = $this->db->prepare(
            "SELECT sv.id, sv.animal_id, sv.type_intervention, sv.date_intervention, sv.prochain_rappel,
                    sv.veterinaire, sv.rappel_lu,
                    DATEDIFF(sv.prochain_rappel, CURDATE()) AS jours_restants,
                    a.nom AS animal_nom, a.espece AS animal_espece, a.effectif,
                    u.username AS proprietaire
             FROM suivis_veterinaires sv
             INNER JOIN animaux a ON a.id = sv.animal_id
             INNER JOIN users u ON u.id = a.user_id
             WHERE sv.prochain_rappel IS NOT NULL
               AND sv.prochain_rappel <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
               $where
             ORDER BY sv.prochain_rappel ASC, sv.id DESC"
        );
        $params = [$daysAhead];
        if ($ownerId !== null) {
            $params[] = $ownerId;
        }
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function vetNotifications(int $userId, bool $isEn = false): array
    {
        $rows = $this->upcomingAndOverdueReminders($userId, 3);
        $items = [];
        $unread = 0;
        foreach ($rows as $row) {
            $isRead = (int) ($row['rappel_lu'] ?? 0);
            if ($isRead === 0) {
                $unread++;
            }
            $days = (int) ($row['jours_restants'] ?? 0);
            $whenFr = $days < 0
                ? ('en retard de ' . abs($days) . ' j')
                : ($days === 0 ? "prévu aujourd'hui" : ('dans ' . $days . ' j'));
            $whenEn = $days < 0
                ? (abs($days) . ' day(s) overdue')
                : ($days === 0 ? 'due today' : ('due in ' . $days . ' day(s)'));
            $items[] = [
                'id' => 'elv-vet-' . (int) $row['id'],
                'source' => 'elevage_vet',
                'type' => 'elevage_vet',
                'title' => ($isEn ? 'Veterinary reminder: ' : 'Rappel vétérinaire : ') . $row['animal_nom'],
                'message' => $isEn
                    ? ($row['type_intervention'] . ' · ' . $whenEn . ' (' . $row['prochain_rappel'] . ')')
                    : ($row['type_intervention'] . ' · ' . $whenFr . ' (' . $row['prochain_rappel'] . ')'),
                'is_read' => $isRead,
                'url' => route('elevage') . '#alertes-veterinaires',
                'created_at' => $row['prochain_rappel'] . ' 08:00:00',
            ];
        }
        return ['items' => $items, 'unread' => $unread];
    }

    public function markVetReminderRead(int $userId, int $vetId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE suivis_veterinaires sv
             INNER JOIN animaux a ON a.id = sv.animal_id
             SET sv.rappel_lu = 1
             WHERE sv.id = ? AND a.user_id = ?'
        );
        $stmt->execute([$vetId, $userId]);
        return $stmt->rowCount() > 0;
    }

    public function markAllVetRemindersRead(int $userId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE suivis_veterinaires sv
             INNER JOIN animaux a ON a.id = sv.animal_id
             SET sv.rappel_lu = 1
             WHERE a.user_id = ? AND sv.rappel_lu = 0'
        );
        $stmt->execute([$userId]);
    }

    // ── KPIs & Statistiques ──

    public function kpis(?int $ownerId = null): array
    {
        $whereA = $ownerId !== null ? ' WHERE a.user_id = ?' : '';
        $params = $ownerId !== null ? [$ownerId] : [];

        $stmtA = $this->db->prepare(
            "SELECT COUNT(*) AS total_lots,
                    COALESCE(SUM(a.effectif), 0) AS total_heads,
                    COALESCE(SUM(CASE WHEN a.etat_sante = 'Sain' THEN a.effectif ELSE 0 END), 0) AS healthy_heads,
                    COALESCE(SUM(CASE WHEN a.etat_sante IN ('Sous surveillance', 'En traitement', 'Quarantaine') THEN a.effectif ELSE 0 END), 0) AS attention_heads,
                    COALESCE(SUM(COALESCE(a.ration_jour_kg, 0)), 0) AS daily_feed_kg
             FROM animaux a $whereA"
        );
        $stmtA->execute($params);
        $a = $stmtA->fetch() ?: [];

        $stmtV = $this->db->prepare(
            "SELECT COUNT(*) AS total_vet,
                    COALESCE(SUM(sv.cout), 0) AS total_vet_cost,
                    COALESCE(SUM(CASE WHEN sv.prochain_rappel IS NOT NULL AND sv.prochain_rappel <= CURDATE() THEN 1 ELSE 0 END), 0) AS overdue_vet
             FROM suivis_veterinaires sv
             INNER JOIN animaux a ON a.id = sv.animal_id
             $whereA"
        );
        $stmtV->execute($params);
        $v = $stmtV->fetch() ?: [];

        $stmtP = $this->db->prepare(
            "SELECT COUNT(*) AS total_prod_logs,
                    COALESCE(SUM(CASE WHEN pa.type_production = 'Lait' THEN pa.quantite ELSE 0 END), 0) AS milk_liters,
                    COALESCE(SUM(CASE WHEN pa.type_production = 'Œufs' THEN pa.quantite ELSE 0 END), 0) AS eggs_count,
                    COALESCE(SUM(CASE WHEN pa.type_production = 'Miel' THEN pa.quantite ELSE 0 END), 0) AS honey_kg,
                    COALESCE(SUM(CASE WHEN pa.type_production = 'Laine' THEN pa.quantite ELSE 0 END), 0) AS wool_kg,
                    COALESCE(SUM(CASE WHEN pa.type_production = 'Naissances' THEN pa.quantite ELSE 0 END), 0) AS births_count
             FROM productions_animales pa
             INNER JOIN animaux a ON a.id = pa.animal_id
             $whereA"
        );
        $stmtP->execute($params);
        $p = $stmtP->fetch() ?: [];

        $stmtSp = $this->db->prepare(
            "SELECT a.espece, COUNT(*) AS nb_lots, COALESCE(SUM(a.effectif), 0) AS nb_tetes,
                    COALESCE(SUM(COALESCE(a.ration_jour_kg, 0)), 0) AS ration_kg
             FROM animaux a $whereA
             GROUP BY a.espece
             ORDER BY nb_tetes DESC, nb_lots DESC"
        );
        $stmtSp->execute($params);

        $stmtHealth = $this->db->prepare(
            "SELECT a.etat_sante, COUNT(*) AS nb_lots, COALESCE(SUM(a.effectif), 0) AS nb_tetes
             FROM animaux a $whereA
             GROUP BY a.etat_sante
             ORDER BY nb_tetes DESC"
        );
        $stmtHealth->execute($params);

        $totalHeads = (int) ($a['total_heads'] ?? 0);
        $healthyHeads = (int) ($a['healthy_heads'] ?? 0);

        return [
            'total_lots' => (int) ($a['total_lots'] ?? 0),
            'total_heads' => $totalHeads,
            'healthy_heads' => $healthyHeads,
            'healthy_rate' => $totalHeads > 0 ? round(($healthyHeads / $totalHeads) * 100, 1) : 100.0,
            'attention_heads' => (int) ($a['attention_heads'] ?? 0),
            'daily_feed_kg' => (float) ($a['daily_feed_kg'] ?? 0),
            'total_vet' => (int) ($v['total_vet'] ?? 0),
            'total_vet_cost' => (float) ($v['total_vet_cost'] ?? 0),
            'overdue_vet' => (int) ($v['overdue_vet'] ?? 0),
            'total_prod_logs' => (int) ($p['total_prod_logs'] ?? 0),
            'milk_liters' => (float) ($p['milk_liters'] ?? 0),
            'eggs_count' => (int) round((float) ($p['eggs_count'] ?? 0)),
            'honey_kg' => (float) ($p['honey_kg'] ?? 0),
            'wool_kg' => (float) ($p['wool_kg'] ?? 0),
            'births_count' => (int) round((float) ($p['births_count'] ?? 0)),
            'by_species' => $stmtSp->fetchAll(),
            'by_health' => $stmtHealth->fetchAll(),
        ];
    }
}
