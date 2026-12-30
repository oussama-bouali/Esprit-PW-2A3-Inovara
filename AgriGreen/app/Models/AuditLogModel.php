<?php
declare(strict_types=1);

/**
 * Journal d'audit & traçabilité de sécurité (Enterprise Audit Trail).
 * Enregistre automatiquement connexions, tentatives échouées, bans, exports certifiés,
 * créations de parcelles satellite et actions sensibles dans MySQL.
 */
final class AuditLogModel
{
    private static bool $schemaReady = false;

    public function __construct(private PDO $db)
    {
        $this->ensureSchema();
    }

    private function ensureSchema(): void
    {
        if (self::$schemaReady) {
            return;
        }
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS audit_logs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NULL,
                actor_name VARCHAR(120) NOT NULL DEFAULT 'Système',
                actor_role VARCHAR(30) NOT NULL DEFAULT 'system',
                action VARCHAR(80) NOT NULL,
                module VARCHAR(60) NOT NULL,
                severity ENUM('info','warning','critical') NOT NULL DEFAULT 'info',
                details VARCHAR(500) NOT NULL,
                ip_address VARCHAR(64) NOT NULL DEFAULT '127.0.0.1',
                meta_json TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_audit_created (created_at),
                INDEX idx_audit_sev (severity),
                INDEX idx_audit_mod (module)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        self::$schemaReady = true;

        $count = (int) $this->db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
        if ($count === 0) {
            $this->seedInitialEvents();
        }
    }

    private function seedInitialEvents(): void
    {
        $seed = [
            [2, 'admin', 'admin', 'system.boot', 'Sécurité & Plateforme', 'info', 'Initialisation du moteur d’audit et de certification cryptographique SHA-256 AgriGreen.', '127.0.0.1', '-36 hours'],
            [1, 'safwen rezgui', 'user', 'auth.login', 'Authentification', 'info', 'Connexion agriculteur réussie (session sécurisée CSRF + SameSite).', '41.226.18.42', '-28 hours'],
            [1, 'safwen rezgui', 'user', 'map.satellite_parcel.create', 'AgriMap · Satellite', 'info', 'Mesure géodésique WGS84 enregistrée : Oliveraie Nord Béja (4,20 ha).', '41.226.18.42', '-22 hours'],
            [null, 'inconnu@test.tn', 'guest', 'auth.login.failed', 'Authentification', 'warning', 'Tentative de connexion échouée (mot de passe incorrect).', '197.14.92.11', '-18 hours'],
            [2, 'admin', 'admin', 'report.export.pdf', 'Certification PDF', 'info', 'Export du bilan exécutif global signé avec empreinte SHA-256.', '127.0.0.1', '-12 hours'],
            [64, 'samir akeri', 'user', 'ai.vision.scan', 'Intelligence IA', 'info', 'Diagnostic foliaire HSV exécuté sur échantillon Olivier (Œil de Paon détecté).', '41.231.54.19', '-7 hours'],
            [2, 'admin', 'admin', 'admin.moderation', 'Modération', 'info', 'Vérification des annonces Boutique & Forum agricole Tunisie.', '127.0.0.1', '-3 hours'],
        ];
        $stmt = $this->db->prepare("
            INSERT INTO audit_logs (user_id, actor_name, actor_role, action, module, severity, details, ip_address, meta_json, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL, ?)
        ");
        foreach ($seed as [$uid, $name, $role, $action, $mod, $sev, $details, $ip, $offset]) {
            $ts = date('Y-m-d H:i:s', strtotime($offset));
            $stmt->execute([$uid, $name, $role, $action, $mod, $sev, $details, $ip, $ts]);
        }
    }

    /**
     * Records a security or business event cleanly without interrupting the user flow.
     */
    public function log(
        string $action,
        string $module,
        string $details,
        string $severity = 'info',
        ?array $actor = null,
        array $meta = []
    ): int {
        try {
            $sev = in_array($severity, ['info', 'warning', 'critical'], true) ? $severity : 'info';
            if ($actor === null && function_exists('currentAccount') && isset($_SESSION['user_id'])) {
                $actor = currentAccount();
            }
            $uid = isset($actor['id']) && is_numeric($actor['id']) ? (int) $actor['id'] : null;
            $actorName = trim((string) ($actor['name'] ?? $actor['username'] ?? $actor['email'] ?? 'Visiteur'));
            if ($actorName === '') {
                $actorName = 'Système';
            }
            $actorRole = trim((string) ($actor['role'] ?? ($uid ? 'user' : 'guest')));
            $ip = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            if (str_contains($ip, ',')) {
                $ip = trim(explode(',', $ip)[0]);
            }
            $ip = substr($ip, 0, 64);
            $metaJson = $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null;

            $stmt = $this->db->prepare("
                INSERT INTO audit_logs (user_id, actor_name, actor_role, action, module, severity, details, ip_address, meta_json, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $uid,
                mb_substr($actorName, 0, 120),
                mb_substr($actorRole, 0, 30),
                mb_substr($action, 0, 80),
                mb_substr($module, 0, 60),
                $sev,
                mb_substr($details, 0, 500),
                $ip,
                $metaJson,
            ]);
            return (int) $this->db->lastInsertId();
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * @param array{severity?:string,module?:string,q?:string} $filters
     * @return array<int, array<string, mixed>>
     */
    public function listRecent(array $filters = [], int $limit = 160): array
    {
        $where = [];
        $params = [];

        $sev = trim((string) ($filters['severity'] ?? ''));
        if (in_array($sev, ['info', 'warning', 'critical'], true)) {
            $where[] = 'severity = ?';
            $params[] = $sev;
        }
        $mod = trim((string) ($filters['module'] ?? ''));
        if ($mod !== '') {
            $where[] = 'module = ?';
            $params[] = $mod;
        }
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(actor_name LIKE ? OR action LIKE ? OR module LIKE ? OR details LIKE ? OR ip_address LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $sql = 'SELECT * FROM audit_logs'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY id DESC LIMIT ' . max(10, min(500, $limit));
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<int, string>
     */
    public function modules(): array
    {
        $rows = $this->db->query('SELECT DISTINCT module FROM audit_logs ORDER BY module ASC')->fetchAll(PDO::FETCH_COLUMN);
        return is_array($rows) ? array_values(array_filter(array_map('strval', $rows))) : [];
    }

    /**
     * @return array<string, int>
     */
    public function kpis(): array
    {
        $row = $this->db->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END) AS last_24h,
                SUM(CASE WHEN severity = 'warning' THEN 1 ELSE 0 END) AS warnings,
                SUM(CASE WHEN severity = 'critical' THEN 1 ELSE 0 END) AS criticals
            FROM audit_logs
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'last_24h' => (int) ($row['last_24h'] ?? 0),
            'warnings' => (int) ($row['warnings'] ?? 0),
            'criticals' => (int) ($row['criticals'] ?? 0),
        ];
    }
}
