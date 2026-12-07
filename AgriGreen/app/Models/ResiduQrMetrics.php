<?php
declare(strict_types=1);

final class ResiduQrMetrics
{
    public function __construct(private PDO $db) {}

    public function visit(int $id, string $visitor): void
    {
        $query = $this->db->prepare('INSERT INTO residu_qr_visites (annonce_id,visiteur,jour)
            VALUES (?,?,CURRENT_DATE) ON DUPLICATE KEY UPDATE id=id');
        $query->execute([$id,$visitor]);
    }

    public function poster(int $id, string $format): void
    {
        $query = $this->db->prepare('INSERT INTO residu_qr_affiches (annonce_id,format) VALUES (?,?)');
        $query->execute([$id,$format]);
    }

    public function summary(string $from, string $to, ?int $id, string $type): array
    {
        $where = [];
        $args = [];
        if ($id !== null) { $where[] = 'a.id=?'; $args[] = $id; }
        if ($type !== '') { $where[] = 'a.type=?'; $args[] = $type; }
        $listingWhere = $where ? implode(' AND ', $where) : '1=1';
        $codes = (int) $this->rows("SELECT COUNT(*) AS total FROM residu_annonces a
            WHERE $listingWhere AND a.masquee=0 AND a.statut IN ('Publiée','Fermée')", $args)[0]['total'];
        $period = static function (string $field) use ($from,$to,$listingWhere,$args): array {
            $where = $listingWhere;
            $values = $args;
            if ($from !== '') { $where .= " AND $field>=?"; $values[]=$from; }
            if ($to !== '') { $where .= " AND $field<=?"; $values[]=$to; }
            return [$where,$values];
        };
        [$filter,$values] = $period('v.jour');
        $base = " FROM residu_qr_visites v INNER JOIN residu_annonces a ON a.id=v.annonce_id";
        $totals = $this->rows("SELECT COUNT(*) AS visites, COUNT(d.qr_visite_id) AS converties,
            COALESCE(SUM(d.total),0) AS demandes, COALESCE(SUM(d.acceptees),0) AS acceptees $base
            LEFT JOIN (SELECT qr_visite_id, COUNT(*) AS total,
                COUNT(CASE WHEN statut='Acceptée' THEN 1 END) AS acceptees
                FROM residu_demandes WHERE qr_visite_id IS NOT NULL GROUP BY qr_visite_id) d ON d.qr_visite_id=v.id
            WHERE $filter", $values)[0];
        $totals['taux'] = (int) $totals['visites'] ? round(100 * $totals['converties'] / $totals['visites'], 1) : null;
        $series = [];
        foreach (['jours'=>'v.jour','mois'=>"DATE_FORMAT(v.jour,'%Y-%m')",'types'=>'a.type',
            'annonces'=>"CONCAT('#',a.id,' ',a.titre)"] as $key=>$label) {
            $order = $key === 'annonces' ? 'total DESC, label LIMIT 10' : 'label';
            $series[$key] = $this->rows("SELECT $label AS label,COUNT(*) AS total $base
                WHERE $filter GROUP BY label ORDER BY $order", $values);
        }
        [$posterFilter,$posterValues] = $period('DATE(p.cree_le)');
        $series['affiches'] = $this->rows("SELECT p.format AS label,COUNT(*) AS total FROM residu_qr_affiches p
            INNER JOIN residu_annonces a ON a.id=p.annonce_id WHERE $posterFilter GROUP BY p.format ORDER BY p.format", $posterValues);
        return compact('codes','totals','series');
    }

    private function rows(string $sql, array $params): array
    {
        $query=$this->db->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }
}
