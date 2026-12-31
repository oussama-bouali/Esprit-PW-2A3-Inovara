<?php
declare(strict_types=1);

/**
 * Suivi des affiches QR : une ligne par annonce et par agriculteur ayant ouvert l'annonce depuis une affiche.
 * La table est créée à la première utilisation ; les tables existantes ne sont pas modifiées.
 */
final class ResidusAffiche
{
    public const INTERESTED = 'Intéressé';
    public const DECLINED = 'Refusée';

    /** Âge maximal du fichier d'adresse publique, rafraîchi en continu par Demarrer-Mobile.cmd. */
    private const URL_TTL = 90;

    public function __construct(private PDO $db)
    {
        $this->db->exec('CREATE TABLE IF NOT EXISTS residu_affiche_visites (
            annonce_id INT NOT NULL,
            user_id INT NOT NULL,
            decision VARCHAR(20) NULL,
            vue_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (annonce_id, user_id),
            CONSTRAINT fk_affiche_annonce FOREIGN KEY (annonce_id) REFERENCES residu_annonces(id) ON DELETE CASCADE,
            CONSTRAINT fk_affiche_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    }

    public function visit(int $listing, int $user): void
    {
        $this->run('INSERT IGNORE INTO residu_affiche_visites (annonce_id,user_id) VALUES (?,?)', [$listing, $user]);
    }

    public function decide(int $listing, int $user, string $decision): void
    {
        $this->run('INSERT INTO residu_affiche_visites (annonce_id,user_id,decision) VALUES (?,?,?)
            ON DUPLICATE KEY UPDATE decision=VALUES(decision)', [$listing, $user, $decision]);
    }

    public function decision(int $listing, int $user): ?string
    {
        $value = $this->run('SELECT decision FROM residu_affiche_visites WHERE annonce_id=? AND user_id=?',
            [$listing, $user])->fetchColumn();
        return is_string($value) ? $value : null;
    }

    /** Bilan de chaque annonce de l'agriculteur : stock, demandes et résultats de l'affiche. */
    public function listings(int $owner): array
    {
        return $this->run("SELECT a.id, a.titre, a.type, a.quantite, a.unite, a.statut, a.masquee,
                COALESCE(d.attribue,0) AS attribue, GREATEST(0, a.quantite - COALESCE(d.attribue,0)) AS disponible,
                COALESCE(d.total,0) AS demandes, COALESCE(v.vues,0) AS vues, COALESCE(v.refus,0) AS refus
            FROM residu_annonces a
            LEFT JOIN (SELECT annonce_id, COUNT(*) AS total,
                    SUM(CASE WHEN statut='Acceptée' THEN quantite ELSE 0 END) AS attribue
                FROM residu_demandes GROUP BY annonce_id) d ON d.annonce_id=a.id
            LEFT JOIN (SELECT annonce_id, COUNT(*) AS vues, COUNT(CASE WHEN decision=? THEN 1 END) AS refus
                FROM residu_affiche_visites GROUP BY annonce_id) v ON v.annonce_id=a.id
            WHERE a.user_id=? ORDER BY a.id DESC", [self::DECLINED, $owner])->fetchAll();
    }

    /** Quantités publiées, attribuées et disponibles ; tonnes converties en kg et m³ en litres. */
    public static function totals(array $listings): array
    {
        $totals = [];
        foreach ($listings as $row) {
            $unit = in_array($row['unite'], ['kg', 't'], true) ? 'kg' : 'L';
            $factor = in_array($row['unite'], ['t', 'm³'], true) ? 1000 : 1;
            $totals[$unit] ??= ['publie' => 0.0, 'attribue' => 0.0, 'disponible' => 0.0];
            $totals[$unit]['publie'] += $factor * (float) $row['quantite'];
            $totals[$unit]['attribue'] += $factor * (float) $row['attribue'];
            $totals[$unit]['disponible'] += $factor * (float) $row['disponible'];
        }
        return $totals;
    }

    /**
     * Adresse que le téléphone doit ouvrir, sans « / » final. Null si le site n'est joignable que depuis ce PC.
     * Ordre : variable AGRIGREEN_PUBLIC_URL, tunnel de Demarrer-Mobile.cmd, puis domaine de la requête.
     */
    public static function publicBase(): ?string
    {
        $candidates = [getenv('AGRIGREEN_PUBLIC_URL') ?: ''];
        $file = dirname(__DIR__, 3) . '/.agrigreen-local/public-url.txt';
        if (is_file($file) && time() - (int) filemtime($file) <= self::URL_TTL) {
            $candidates[] = trim((string) file_get_contents($file));
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (!preg_match('/^(localhost|127\.|\[::1\])/i', $host)) {
            $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $folder = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
            $candidates[] = ($https ? 'https://' : 'http://') . $host . $folder;
        }
        foreach ($candidates as $url) {
            if (preg_match('~\Ahttps?://[a-z0-9.\-]+(?::\d{1,5})?(?:/[\w.\-/%]*)?\z~i', $url)) {
                return rtrim($url, '/');
            }
        }
        return null;
    }

    private function run(string $sql, array $params): PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query;
    }
}
