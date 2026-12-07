<?php
declare(strict_types=1);

final class ResidusAdvanced
{
    private const STOCK = "GREATEST(a.quantite - COALESCE(d.attribue, 0), 0)";
    private const ACCEPTED = "LEFT JOIN (SELECT annonce_id, SUM(quantite) AS attribue
        FROM residu_demandes WHERE statut='Acceptée' GROUP BY annonce_id) d ON d.annonce_id=a.id";

    public function __construct(private PDO $db) {}

    public function impact(string $from, string $to, string $type): array
    {
        $where = ["a.statut='Publiée'", 'a.masquee=0', "a.unite IN ('kg','t')"];
        $params = [];
        foreach (['a.publie_le >= ?' => $from, 'DATE(a.publie_le) <= ?' => $to, 'a.type = ?' => $type] as $condition => $value) {
            if ($value !== '') {
                $where[] = $condition;
                $params[] = $value;
            }
        }
        $factor = "CASE WHEN a.unite='t' THEN 1000 ELSE 1 END";
        $source = " FROM residu_annonces a " . self::ACCEPTED . ' WHERE ' . implode(' AND ', $where);
        $metrics = "COALESCE(SUM(a.quantite * ($factor)),0) AS publie,
            COALESCE(SUM(COALESCE(d.attribue,0) * ($factor)),0) AS attribue,
            COALESCE(SUM(" . self::STOCK . " * ($factor)),0) AS disponible";
        $totals = $this->query("SELECT $metrics" . $source, $params)[0];
        $totals['taux'] = (float) $totals['publie'] > 0 ? round(100 * (float) $totals['attribue'] / (float) $totals['publie'], 2) : null;
        $types = $this->query("SELECT a.type AS label, $metrics" . $source . " GROUP BY a.type ORDER BY publie DESC, label", $params);
        $months = $this->query("SELECT DATE_FORMAT(a.publie_le,'%Y-%m') AS label, $metrics" . $source .
            " AND a.publie_le IS NOT NULL GROUP BY label ORDER BY label", $params);
        return compact('totals', 'types', 'months');
    }

    public function recommendations(int $actor, string $type, string $location, string $amount, string $unit): array
    {
        $family = in_array($unit, ['kg', 't'], true) ? "'kg','t'" : "'L','m³'";
        $factor = in_array($unit, ['t', 'm³'], true) ? 1000 : 1;
        $stock = self::STOCK;
        return $this->query("SELECT ranked.*, (40 * type_ok + 30 * lieu_ok + 30 * quantite_ok) AS score
            FROM (SELECT a.id, a.titre, a.type, a.localisation, a.unite, $stock AS disponible,
                (TRIM(a.type) = ?) AS type_ok, (TRIM(a.localisation) = ?) AS lieu_ok,
                (a.unite IN ($family)) AS unite_ok,
                (a.unite IN ($family) AND $stock * CASE WHEN a.unite IN ('t','m³') THEN 1000 ELSE 1 END
                    >= CAST(? AS DECIMAL(12,2)) * $factor) AS quantite_ok
                FROM residu_annonces a " . self::ACCEPTED . "
                WHERE a.statut='Publiée' AND a.masquee=0 AND a.user_id<>? AND $stock > 0
            ) ranked ORDER BY score DESC, id DESC LIMIT 24", [$type, $location, $amount, $actor]);
    }

    private function query(string $sql, array $params): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }
}
