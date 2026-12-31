<?php
declare(strict_types=1);

/**
 * Données du "Farm Time Machine" (replay d'une saison jour par jour sur AgriMap).
 * - Géolocalise les parcelles (GPS saisi dans la description ou gouvernorat reconnu)
 * - Regroupe cultures, plans d'irrigation, arrosages réels et résidus (carbone évité IPCC)
 * - Ne fait aucune écriture : prépare uniquement le payload de la simulation côté carte
 */
final class FarmTimeMachineService
{
    public const SEASON_DAYS = 90;
    public const CO2_PER_KG_RESIDUE = 0.68;
    private const CO2_PER_OLIVE_TREE = 22.0;

    public function __construct(private PDO $db) {}

    public function build(int $userId, bool $isAdmin = false, ?string $todayIso = null): array
    {
        $end = $todayIso !== null
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $todayIso)
            : new DateTimeImmutable('today');
        if (!$end) {
            $end = new DateTimeImmutable('today');
        }
        $start = $end->modify('-' . (self::SEASON_DAYS - 1) . ' days');

        $payload = [
            'season_days' => self::SEASON_DAYS,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'today' => $end->format('Y-m-d'),
            'seed' => self::seed($userId, $isAdmin),
            'scope' => $isAdmin ? 'all' : 'own',
            'parcels' => [],
            'residues' => [
                'total_kg' => 0.0,
                'co2_saved_kg' => 0.0,
                'compost_tons' => 0.0,
                'trees_equivalent' => 0,
                'items' => [],
            ],
            'summary' => [
                'parcels' => 0,
                'crops' => 0,
                'plans' => 0,
                'arrosages' => 0,
                'area_ha' => 0.0,
            ],
        ];

        try {
            $parcels = $this->fetchParcels($userId, $isAdmin);
            if ($parcels === []) {
                return $payload;
            }

            $ids = array_map(static fn(array $p): int => (int) $p['id'], $parcels);
            $cropsByParcel = $this->fetchCropsByParcel($ids);
            $plansByParcel = $this->fetchPlansByParcel($ids, $userId, $isAdmin);
            $arrosagesByPlan = $this->fetchArrosagesByPlan($ids, $userId, $isAdmin, $start->format('Y-m-d'), $end->format('Y-m-d'));
            $residues = $this->fetchResidues($userId, $isAdmin);

            $outParcels = [];
            $cropCount = 0;
            $planCount = 0;
            $arrosageCount = 0;
            $totalArea = 0.0;

            foreach ($parcels as $row) {
                $parcelId = (int) $row['id'];
                $localisation = trim((string) ($row['localisation'] ?? ''));
                $description = trim((string) ($row['description'] ?? ''));
                $coords = self::parseCoordinates($description . ' ' . $localisation);
                $gov = self::detectGovernorate($localisation . ' ' . $description);

                $parcelPlans = [];
                foreach ($plansByParcel[$parcelId] ?? [] as $plan) {
                    $planId = (int) $plan['id'];
                    $arrosages = $arrosagesByPlan[$planId] ?? [];
                    $arrosageCount += count($arrosages);
                    $parcelPlans[] = [
                        'id' => $planId,
                        'nom' => (string) ($plan['nom'] ?? ''),
                        'methode' => (string) ($plan['methode'] ?? ''),
                        'frequence' => (int) ($plan['frequence'] ?? 0),
                        'statut' => (string) ($plan['statut'] ?? ''),
                        'arrosages' => $arrosages,
                    ];
                }
                $planCount += count($parcelPlans);

                $parcelCrops = $cropsByParcel[$parcelId] ?? [];
                $cropCount += count($parcelCrops);

                $areaHa = max(0.05, (float) ($row['superficie'] ?? 0));
                $totalArea += $areaHa;

                $outParcels[] = [
                    'id' => $parcelId,
                    'nom' => (string) ($row['nom'] ?? ''),
                    'owner' => (string) ($row['proprietaire'] ?? ''),
                    'superficie' => round($areaHa, 2),
                    'localisation' => $localisation,
                    'sol' => (string) ($row['sol'] ?? ''),
                    'statut' => (string) ($row['statut'] ?? 'production'),
                    'description' => $description,
                    'lat' => $coords['lat'] ?? null,
                    'lng' => $coords['lng'] ?? null,
                    'gov' => $gov,
                    'crops' => $parcelCrops,
                    'plans' => $parcelPlans,
                ];
            }

            $payload['parcels'] = $outParcels;
            $payload['residues'] = $residues;
            $payload['summary'] = [
                'parcels' => count($outParcels),
                'crops' => $cropCount,
                'plans' => $planCount,
                'arrosages' => $arrosageCount,
                'area_ha' => round($totalArea, 2),
            ];
        } catch (Throwable) {
            // Base non migrée ou table absente : la carte reste fonctionnelle, le film s'ouvre sur l'état vide.
            return [
                'season_days' => self::SEASON_DAYS,
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
                'today' => $end->format('Y-m-d'),
                'seed' => self::seed($userId, $isAdmin),
                'scope' => $isAdmin ? 'all' : 'own',
                'parcels' => [],
                'residues' => [
                    'total_kg' => 0.0,
                    'co2_saved_kg' => 0.0,
                    'compost_tons' => 0.0,
                    'trees_equivalent' => 0,
                    'items' => [],
                ],
                'summary' => ['parcels' => 0, 'crops' => 0, 'plans' => 0, 'arrosages' => 0, 'area_ha' => 0.0],
            ];
        }

        return $payload;
    }

    public static function seed(int $userId, bool $isAdmin): int
    {
        $seed = crc32(($isAdmin ? 'admin' : 'user') . ':' . $userId) & 0x7fffffff;
        return $seed === 0 ? 7919 : $seed;
    }

    /**
     * Extrait une paire latitude/longitude tunisienne depuis un texte libre
     * (ex. description de parcelle satellite : "5 sommets · 36.91250, 10.17800").
     *
     * @return array{lat:float,lng:float}|null
     */
    public static function parseCoordinates(string $text): ?array
    {
        if ($text === '' || !preg_match_all('/(\d{1,2}\.\d{1,6})\s*[,;]\s*(\d{1,3}\.\d{1,6})/', $text, $matches, PREG_SET_ORDER)) {
            return null;
        }
        foreach ($matches as $pair) {
            $lat = (float) $pair[1];
            $lng = (float) $pair[2];
            if ($lat >= 30.0 && $lat <= 38.0 && $lng >= 7.0 && $lng <= 12.0) {
                return ['lat' => $lat, 'lng' => $lng];
            }
        }
        return null;
    }

    /** Détecte un gouvernorat tunisien mentionné dans un texte libre (accents et casse ignorés). */
    public static function detectGovernorate(string $text): ?string
    {
        $haystack = self::fold($text);
        if ($haystack === '') {
            return null;
        }
        $governorates = class_exists('AgriPlaceModel') ? AgriPlaceModel::GOVERNORATES : [
            'Tunis' => [36.8065, 10.1815], 'Ariana' => [36.8665, 10.1647], 'Ben Arous' => [36.7531, 10.2189],
            'Nabeul' => [36.4561, 10.7376], 'Bizerte' => [37.2744, 9.8739], 'Béja' => [36.7256, 9.1817],
            'Jendouba' => [36.5011, 8.7802], 'Zaghouan' => [36.4029, 10.1429], 'Sousse' => [35.8256, 10.6369],
            'Monastir' => [35.7643, 10.8113], 'Kairouan' => [35.6781, 10.0963], 'Kasserine' => [35.1676, 8.8365],
            'Sidi Bouzid' => [35.0382, 9.4849], 'Sfax' => [34.7406, 10.7603], 'Gafsa' => [34.4250, 8.7842],
            'Gabès' => [33.8815, 10.0982], 'Tozeur' => [33.9197, 8.1335], 'Médenine' => [33.3549, 10.5055],
        ];
        foreach (array_keys($governorates) as $name) {
            $needle = self::fold((string) $name);
            if ($needle !== '' && str_contains($haystack, $needle)) {
                return (string) $name;
            }
        }
        return null;
    }

    private static function fold(string $text): string
    {
        $text = mb_strtolower(trim($text), 'UTF-8');
        return strtr($text, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ó' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
            'ç' => 'c',
        ]);
    }

    /** @return list<array<string,mixed>> */
    private function fetchParcels(int $userId, bool $isAdmin): array
    {
        $base = 'SELECT p.id, p.nom, p.superficie, p.localisation, p.proprietaire_id, u.username AS proprietaire,
                        d.sol, d.statut, d.description
                 FROM parcelles p
                 INNER JOIN users u ON u.id = p.proprietaire_id
                 LEFT JOIN parcelle_presentation d ON d.parcelle_id = p.id
                 WHERE p.archived_at IS NULL ';
        try {
            if ($isAdmin) {
                $stmt = $this->db->query($base . 'ORDER BY p.id DESC LIMIT 24');
            } else {
                $stmt = $this->db->prepare($base . 'AND p.proprietaire_id = ? ORDER BY p.nom, p.id LIMIT 24');
                $stmt->execute([$userId]);
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            // Repli si parcelle_presentation n'est pas encore migrée.
            $plain = 'SELECT p.id, p.nom, p.superficie, p.localisation, p.proprietaire_id, u.username AS proprietaire
                      FROM parcelles p INNER JOIN users u ON u.id = p.proprietaire_id
                      WHERE p.archived_at IS NULL ';
            if ($isAdmin) {
                $stmt = $this->db->query($plain . 'ORDER BY p.id DESC LIMIT 24');
            } else {
                $stmt = $this->db->prepare($plain . 'AND p.proprietaire_id = ? ORDER BY p.nom, p.id LIMIT 24');
                $stmt->execute([$userId]);
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
    }

    /** @param list<int> $ids @return array<int,list<array<string,mixed>>> */
    private function fetchCropsByParcel(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        try {
            $stmt = $this->db->prepare(
                "SELECT c.id, c.parcelle_id, c.nom, c.superficie, c.plantation,
                        d.recolte, d.variete, d.statut, d.illustration
                 FROM cultures c
                 LEFT JOIN culture_presentation d ON d.culture_id = c.id
                 WHERE c.archived_at IS NULL AND c.parcelle_id IN ($in)
                 ORDER BY c.plantation, c.id"
            );
            $stmt->execute($ids);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            $stmt = $this->db->prepare(
                "SELECT c.id, c.parcelle_id, c.nom, c.superficie, c.plantation
                 FROM cultures c
                 WHERE c.archived_at IS NULL AND c.parcelle_id IN ($in)
                 ORDER BY c.plantation, c.id"
            );
            $stmt->execute($ids);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['parcelle_id']][] = [
                'id' => (int) $row['id'],
                'nom' => (string) ($row['nom'] ?? ''),
                'superficie' => round(max(0.01, (float) ($row['superficie'] ?? 0)), 2),
                'plantation' => self::isoDate($row['plantation'] ?? null),
                'recolte' => self::isoDate($row['recolte'] ?? null),
                'variete' => (string) ($row['variete'] ?? ''),
                'statut' => (string) ($row['statut'] ?? 'production'),
                'illustration' => (string) ($row['illustration'] ?? ''),
            ];
        }
        return $grouped;
    }

    /** @param list<int> $ids @return array<int,list<array<string,mixed>>> */
    private function fetchPlansByParcel(array $ids, int $userId, bool $isAdmin): array
    {
        if ($ids === []) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT id, parcelle_id, nom, methode, frequence, statut
                FROM irrigation_plans
                WHERE parcelle_id IN ($in)";
        $params = $ids;
        if (!$isAdmin) {
            $sql .= ' AND user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' ORDER BY id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $grouped[(int) $row['parcelle_id']][] = $row;
        }
        return $grouped;
    }

    /**
     * @param list<int> $ids
     * @return array<int,list<array{date:string,quantite_eau:float,duree_minutes:int}>>
     */
    private function fetchArrosagesByPlan(array $ids, int $userId, bool $isAdmin, string $from, string $to): array
    {
        if ($ids === []) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $sql = "SELECT a.plan_id, a.date_arrosage, a.quantite_eau, a.duree_minutes
                FROM arrosages a
                INNER JOIN irrigation_plans i ON i.id = a.plan_id
                WHERE i.parcelle_id IN ($in) AND a.date_arrosage BETWEEN ? AND ?";
        $params = array_merge($ids, [$from, $to]);
        if (!$isAdmin) {
            $sql .= ' AND i.user_id = ?';
            $params[] = $userId;
        }
        $sql .= ' ORDER BY a.date_arrosage, a.id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $grouped[(int) $row['plan_id']][] = [
                'date' => self::isoDate($row['date_arrosage'] ?? null) ?? '',
                'quantite_eau' => round(max(0.0, (float) ($row['quantite_eau'] ?? 0)), 2),
                'duree_minutes' => max(0, (int) ($row['duree_minutes'] ?? 0)),
            ];
        }
        return $grouped;
    }

    /** @return array{total_kg:float,co2_saved_kg:float,compost_tons:float,trees_equivalent:int,items:list<array<string,mixed>>} */
    private function fetchResidues(int $userId, bool $isAdmin): array
    {
        $where = $isAdmin ? '' : 'WHERE user_id = ?';
        $params = $isAdmin ? [] : [$userId];
        try {
            $stmt = $this->db->prepare(
                "SELECT id, titre, type, quantite, COALESCE(unite, 'kg') AS unite,
                        COALESCE(quantite_initiale, quantite) AS kg, publie_le AS published_at
                 FROM residu_annonces $where ORDER BY id DESC"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            $stmt = $this->db->prepare(
                "SELECT id, titre, type, quantite, 'kg' AS unite, quantite AS kg, NULL AS published_at
                 FROM residu_annonces $where ORDER BY id DESC"
            );
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $totalKg = 0.0;
        $items = [];
        foreach ($rows as $row) {
            if (strtolower((string) ($row['unite'] ?? 'kg')) !== 'kg') {
                continue;
            }
            $kg = round(max(0.0, (float) ($row['kg'] ?? 0)), 2);
            if ($kg <= 0.0) {
                continue;
            }
            $totalKg += $kg;
            $items[] = [
                'date' => self::isoDate($row['published_at'] ?? null),
                'kg' => $kg,
                'type' => (string) ($row['type'] ?? ''),
                'titre' => (string) ($row['titre'] ?? ''),
            ];
        }
        $co2 = round($totalKg * self::CO2_PER_KG_RESIDUE, 1);
        return [
            'total_kg' => round($totalKg, 1),
            'co2_saved_kg' => $co2,
            'compost_tons' => round(($totalKg * 0.45) / 1000.0, 2),
            'trees_equivalent' => max(0, (int) round($co2 / self::CO2_PER_OLIVE_TREE)),
            'items' => $items,
        ];
    }

    private static function isoDate(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^(\d{4}-\d{2}-\d{2})/', trim($value), $m)) {
            return null;
        }
        return $m[1];
    }
}
