<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/AnnonceResidu.php';
require_once __DIR__ . '/../Models/DemandeResidu.php';
require_once __DIR__ . '/../Models/ResidusRepository.php';
require_once __DIR__ . '/../Models/ResidusAdvanced.php';
require_once __DIR__ . '/../Models/ResidusAffiche.php';
require_once __DIR__ . '/../Validation/ResidusInput.php';

final class ResiduController extends BaseController
{
    /** Types proposés dans l'atelier 3D (l'agriculteur peut aussi saisir le sien). */
    private const STUDIO_TYPES = ['Paille', 'Foin', 'Grignon d’olive', 'Marc de raisin', 'Résidus de taille', 'Déchets végétaux', 'Compost', 'Fumier'];

    public function render(string $zone, string $file, string $title, string $page): void
    {
        $admin = $zone === 'back';
        $actor = (int) $_SESSION['user_id'];
        $_SESSION['residus_csrf'] ??= bin2hex(random_bytes(32));
        $csrf = $_SESSION['residus_csrf'];
        $repository = new ResidusRepository(database());

        // API JSON pour l'atelier 3D des résidus (page=residus&format=json).
        if (!$admin && $page === 'residus' && (($_GET['format'] ?? '') === 'json')) {
            $this->studio($repository, $actor, $csrf);
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            ModuleExportService::handleExportIfRequested(database(), 'residus', $admin ? null : $actor, $admin);
        }
        $context = ['page' => $page, 'title' => $title, 'data' => [], 'error' => '',
            'notice' => $_SESSION['residus_notice'] ?? ''];
        unset($_SESSION['residus_notice']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf'] ?? null;
            if (!is_string($token) || !hash_equals($csrf, $token)) {
                stopPage(403, 'Formulaire expiré. Rechargez la page.');
            }
            try {
                $this->write($repository, $admin, $actor);
                $_SESSION['residus_notice'] = 'Modification enregistrée.';
                if (!$admin && ($_POST['action'] ?? '') === 'create' && ($_POST['affiche'] ?? '') === '1') {
                    header('Location: ' . route('residus-affiche') . '&id=' . (int) database()->lastInsertId(), true, 303);
                    return;
                }
                redirectPage($page);
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
            }
        }

        $format = $_GET['format'] ?? '';
        $details = null;
        $associated = [];
        $sent = $received = $mine = [];
        $filters = $stats = [];
        $catalogue = ['rows' => [], 'count' => 0, 'page' => 1, 'pages' => 1];
        $from = $to = '';
        try {
            if ($page === 'admin-residus-statistiques') {
                [$from, $to] = ResidusInput::dates();
                $stats = $repository->statistics($from, $to);
                if ($format === 'json') $this->json($stats);
            } elseif (isset($_GET['id'])) {
                $id = InputValidator::integer(ResidusInput::get('id'), 'Annonce');
                $details = $repository->detail($id, $actor, $admin);
                if (!$details) stopPage(404, 'Annonce introuvable.');
                if ($admin) $associated = $repository->demands($actor, $id);
            } else {
                $filters = ResidusInput::filters($admin);
                $catalogue = $repository->catalogue($filters, $admin);
                if ($format === 'fragment') {
                    header('Content-Type: text/html; charset=utf-8');
                    require __DIR__ . '/../Views/residus/catalogue.php';
                    return;
                }
            }
        } catch (DomainException $error) {
            http_response_code(422);
            if ($format === 'json') $this->json(['error' => $error->getMessage()]);
            if ($format === 'fragment') {
                header('Content-Type: text/plain; charset=utf-8');
                echo $error->getMessage();
                return;
            }
            $context['error'] = $error->getMessage();
        }
        if (!$admin && !isset($_GET['id'])) {
            $mine = $repository->mine($actor);
            foreach ($repository->demands($actor) as $row) {
                if ((int) $row['demandeur_id'] === $actor) {
                    $sent[] = $row;
                } else {
                    $received[] = $row;
                }
            }
        }
        require __DIR__ . '/../Views/' . ($admin ? 'back' : 'front') . '/layout.php';
    }

    /**
     * API JSON de l'atelier 3D : GET = données + besoin + CSRF ; POST = mêmes règles que la page 2D.
     */
    private function studio(ResidusRepository $repository, int $actor, string $csrf): void
    {
        $send = static function (array $payload, int $status = 200): never {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode($payload, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
            exit;
        };

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $token = $_POST['csrf'] ?? null;
            if (!is_string($token) || !hash_equals($csrf, $token)) {
                $send(['ok' => false, 'error' => 'Formulaire expiré. Rechargez le panneau.'], 403);
            }
            $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
            $notices = [
                'create' => 'Annonce publiée.',
                'update' => 'Annonce mise à jour.',
                'close' => 'Annonce fermée.',
                'delete' => 'Annonce supprimée.',
                'request' => 'Demande envoyée au propriétaire.',
                'edit-request' => 'Demande modifiée.',
                'cancel' => 'Demande annulée.',
                'accept' => 'Demande acceptée.',
                'reject' => 'Demande refusée.',
            ];
            try {
                $this->write($repository, false, $actor);
                $send(['ok' => true, 'notice' => $notices[$action] ?? 'Modification enregistrée.']);
            } catch (DomainException $error) {
                $send(['ok' => false, 'error' => $error->getMessage()], 422);
            } catch (PDOException $error) {
                error_log('ResiduController studio: PDOException [' . $error->getCode() . ']');
                $send(['ok' => false, 'error' => 'Opération impossible : vérifiez les éléments liés ou la base de données.'], 409);
            }
        }

        $besoin = null;
        try {
            if (ResidusInput::get('besoin') === '1') {
                $type = InputValidator::text(ResidusInput::get('type'), 'Type de résidu', 80);
                if (!preg_match('/\p{L}/u', $type)) {
                    throw new DomainException('Le type doit contenir au moins une lettre.');
                }
                $location = InputValidator::text(ResidusInput::get('localisation'), 'Localisation', 150);
                if (!preg_match('/\p{L}/u', $location)) {
                    throw new DomainException('La localisation doit contenir au moins une lettre.');
                }
                $amount = InputValidator::decimal(ResidusInput::get('quantite'), 'Quantité', false, 10);
                $unit = InputValidator::choice(ResidusInput::get('unite'), AnnonceResidu::UNITS, 'Unité');
                $besoin = (new ResidusAdvanced(database()))->recommendations($actor, $type, $location, $amount, $unit);
            }
        } catch (DomainException $error) {
            $send(['ok' => false, 'error' => $error->getMessage()], 422);
        }

        $send(['ok' => true, 'csrf' => $csrf, 'today' => date('Y-m-d'), 'besoin' => $besoin] + $this->studioData($repository, $actor));
    }

    /**
     * Données de l'agriculteur pour l'atelier 3D : annonces, marché, demandes et indicateurs.
     */
    private function studioData(ResidusRepository $repository, int $actor): array
    {
        $mine = $repository->mine($actor);
        $sent = $received = [];
        foreach ($repository->demands($actor) as $row) {
            if ((int) $row['demandeur_id'] === $actor) {
                $sent[] = $row;
            } else {
                $received[] = $row;
            }
        }
        $attributedByListing = [];
        $attributed = $declared = $stock = $types = [];
        $statuses = ['Publiée' => 0, 'Fermée' => 0, 'Suspendue' => 0, 'Masquée' => 0];
        foreach ($received as $row) {
            if ($row['statut'] !== DemandeResidu::ACCEPTED) continue;
            $listingId = (int) $row['annonce_id'];
            $attributedByListing[$listingId] = ($attributedByListing[$listingId] ?? 0.0) + (float) $row['quantite'];
            $unit = (string) ($row['unite'] ?? 'kg');
            $attributed[$unit] = ($attributed[$unit] ?? 0.0) + (float) $row['quantite'];
        }
        foreach ($mine as &$row) {
            $unit = (string) $row['unite'];
            $qty = (float) $row['quantite'];
            $used = $attributedByListing[(int) $row['id']] ?? 0.0;
            $row['attribue'] = round($used, 2);
            $row['disponible'] = round(max(0.0, $qty - $used), 2);
            $declared[$unit] = ($declared[$unit] ?? 0.0) + $qty;
            $stock[$unit] = ($stock[$unit] ?? 0.0) + max(0.0, $qty - $used);
            $typeLabel = trim((string) $row['type']) !== '' ? (string) $row['type'] : 'Autre';
            $types[$typeLabel] = ($types[$typeLabel] ?? 0) + 1;
            $masked = (int) ($row['masquee'] ?? 0) === 1 && $row['statut'] !== AnnonceResidu::CLOSED;
            $badge = $masked ? 'Masquée' : (string) $row['statut'];
            $statuses[$badge] = ($statuses[$badge] ?? 0) + 1;
        }
        unset($row);
        arsort($types);
        $byType = [];
        foreach ($types as $label => $count) {
            $byType[] = ['type' => (string) $label, 'count' => (int) $count];
        }
        $countStatus = static fn(array $rows, string $status): int => count(array_filter(
            $rows,
            static fn(array $row): bool => $row['statut'] === $status
        ));
        $accepted = $countStatus($received, DemandeResidu::ACCEPTED);
        $rejected = $countStatus($received, DemandeResidu::REJECTED);
        $decided = $accepted + $rejected;
        $market = $repository->market($actor);
        return [
            'types' => self::STUDIO_TYPES,
            'units' => AnnonceResidu::UNITS,
            'statuses' => [
                'listing' => [AnnonceResidu::PUBLISHED, AnnonceResidu::CLOSED, AnnonceResidu::SUSPENDED],
                'demand' => [DemandeResidu::PENDING, DemandeResidu::ACCEPTED, DemandeResidu::REJECTED, DemandeResidu::CANCELLED],
            ],
            'mine' => $mine,
            'market' => $market,
            'sent' => $sent,
            'received' => $received,
            'kpis' => [
                'mine_count' => count($mine),
                'market_count' => count($market),
                'sent_count' => count($sent),
                'received_count' => count($received),
                'pending_received' => $countStatus($received, DemandeResidu::PENDING),
                'pending_sent' => $countStatus($sent, DemandeResidu::PENDING),
                'accepted' => $accepted,
                'rejected' => $rejected,
                'refused' => $rejected,
                'cancelled' => $countStatus($sent, DemandeResidu::CANCELLED),
                'rate' => $decided > 0 ? round(100 * $accepted / $decided, 1) : null,
                'declared' => self::unitList($declared),
                'attributed' => self::unitList($attributed),
                'stock' => self::unitList($stock),
                'by_type' => $byType,
                'by_status' => $statuses,
            ],
        ];
    }

    /** Transforme des totaux par unité en liste ordonnée pour l'affichage. */
    private static function unitList(array $amounts): array
    {
        $out = [];
        foreach (AnnonceResidu::UNITS as $unit) {
            if (!isset($amounts[$unit])) continue;
            $out[] = ['unite' => $unit, 'quantite' => round((float) $amounts[$unit], 2)];
        }
        return $out;
    }

    private function write(ResidusRepository $repository, bool $admin, int $actor): void
    {
        $action = InputValidator::post('action');
        if ($admin) {
            $action = InputValidator::choice($action, ['hide', 'show'], 'Modération');
            $repository->moderate(InputValidator::integer(InputValidator::post('id'), 'Annonce'), $action === 'hide');
            return;
        }
        if ($action === 'create') {
            $repository->publish($actor, ResidusInput::listing());
            return;
        }
        $id = InputValidator::integer(InputValidator::post('id'), 'Identifiant');
        if (in_array($action, ['update', 'close', 'delete'], true)) {
            $repository->changeListing($actor, $id, $action, $action === 'update' ? ResidusInput::listing() : null);
            return;
        }
        $action = InputValidator::choice($action, ['request', 'edit-request', 'cancel', 'accept', 'reject'], 'Action');
        $demand = in_array($action, ['request', 'edit-request'], true) ? ResidusInput::demand() : null;
        $repository->changeDemand($actor, $id, $action, $demand);
    }

    private function json(array $data): never
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
