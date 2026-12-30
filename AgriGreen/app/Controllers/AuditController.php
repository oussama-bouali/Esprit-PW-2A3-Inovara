<?php
declare(strict_types=1);

/**
 * Contrôleur Journal d'Audit & Vérification Cryptographique des Rapports SHA-256.
 * - admin-audit : Console Back Office de traçabilité sécurité + certificats émis + export Excel/PDF/Word
 * - verifier-rapport : Portail public/authentifié de vérification d'authenticité d'un rapport PDF/Word
 */
final class AuditController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $db = database();

        if ($page === 'verifier-rapport') {
            $certModel = new ReportCertificateModel($db);
            $code = strtoupper(trim((string) ($_GET['code'] ?? $_POST['code'] ?? '')));
            $certificate = $code !== '' ? $certModel->findByCode($code) : null;
            $recentSample = $certModel->recent(5);

            $context = [
                'page' => $page,
                'title' => $title,
                'error' => '',
                'notice' => '',
                'data' => [
                    'query_code' => $code,
                    'certificate' => $certificate,
                    'recent_count' => $certModel->countAll(),
                    'sample_code' => $recentSample[0]['code'] ?? '',
                ],
            ];
            require __DIR__ . '/../Views/front/layout.php';
            return;
        }

        // Back Office: admin-audit
        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        if (($account['role'] ?? '') !== 'admin') {
            stopPage(403, 'Votre rôle ne permet pas d’ouvrir cette page.');
        }
        $auditModel = new AuditLogModel($db);
        $certModel = new ReportCertificateModel($db);

        $filters = [
            'severity' => trim((string) ($_GET['severity'] ?? '')),
            'module' => trim((string) ($_GET['module'] ?? '')),
            'q' => trim((string) ($_GET['q'] ?? '')),
        ];

        $logs = $auditModel->listRecent($filters, 180);
        $kpis = $auditModel->kpis();
        $certs = $certModel->recent(20);
        $certTotal = $certModel->countAll();

        $exportFmt = strtolower(trim((string) ($_GET['export'] ?? '')));
        if (in_array($exportFmt, ['xlsx', 'pdf', 'word'], true)) {
            $rows = array_map(static fn(array $r): array => [
                (int) $r['id'],
                (string) $r['created_at'],
                strtoupper((string) $r['severity']),
                (string) $r['module'],
                (string) $r['action'],
                (string) $r['actor_name'] . ' (' . (string) $r['actor_role'] . ')',
                (string) $r['ip_address'],
                (string) $r['details'],
            ], $logs);

            $certRows = array_map(static fn(array $c): array => [
                (string) $c['code'],
                (string) $c['created_at'],
                strtoupper((string) $c['doc_format']),
                (string) $c['title'],
                (string) $c['issuer_name'],
                (int) $c['rows_count'],
                (string) $c['sha256_hash'],
            ], $certs);

            $sheets = [
                [
                    'name' => 'Audit Sécurité',
                    'title' => 'Journal d’Audit & Sécurité — AgriGreen',
                    'subtitle' => 'Traçabilité complète des événements plateforme · Généré le ' . date('d/m/Y à H:i'),
                    'kpis' => [
                        ['Événements totaux', (string) $kpis['total']],
                        ['Activité 24h', (string) $kpis['last_24h']],
                        ['Alertes / Critiques', (string) ($kpis['warnings'] + $kpis['criticals'])],
                        ['Rapports certifiés SHA-256', (string) $certTotal],
                    ],
                    'headers' => ['ID', 'Date & Heure', 'Niveau', 'Module', 'Action', 'Acteur', 'Adresse IP', 'Détails'],
                    'types' => ['id', 'date', 'center', 'text', 'text', 'text', 'center', 'text'],
                    'rows' => $rows,
                ],
                [
                    'name' => 'Certificats SHA-256',
                    'title' => 'Registre des Rapports Certifiés SHA-256',
                    'subtitle' => 'Empreintes cryptographiques vérifiables en ligne sur ?page=verifier-rapport',
                    'headers' => ['Code Certificat', 'Émis le', 'Format', 'Titre du rapport', 'Émetteur', 'Lignes', 'Empreinte SHA-256'],
                    'types' => ['center', 'date', 'center', 'text', 'text', 'int', 'text'],
                    'rows' => $certRows,
                ],
            ];

            $fname = 'AgriGreen_Audit_Securite_' . date('Y-m-d');
            if ($exportFmt === 'pdf') {
                AgriDocumentExporter::sendPdf($sheets, $fname . '.pdf');
            } elseif ($exportFmt === 'word') {
                AgriDocumentExporter::sendWord($sheets, $fname . '.doc');
            } else {
                AgriExcelExporter::sendWorkbook($sheets, $fname . '.xlsx');
            }
        }

        $context = [
            'page' => $page,
            'title' => $title,
            'error' => '',
            'notice' => '',
            'data' => [
                'logs' => $logs,
                'kpis' => $kpis,
                'modules' => $auditModel->modules(),
                'filters' => $filters,
                'certs' => $certs,
                'cert_total' => $certTotal,
                'account' => $account,
            ],
        ];
        require __DIR__ . '/../Views/back/layout.php';
    }
}
