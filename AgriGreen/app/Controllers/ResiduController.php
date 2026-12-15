<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/AnnonceResidu.php';
require_once __DIR__ . '/../Models/DemandeResidu.php';
require_once __DIR__ . '/../Models/ResidusRepository.php';
require_once __DIR__ . '/../Validation/ResidusInput.php';

final class ResiduController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $admin = $zone === 'back';
        $actor = (int) $_SESSION['user_id'];
        $_SESSION['residus_csrf'] ??= bin2hex(random_bytes(32));
        $csrf = $_SESSION['residus_csrf'];
        $repository = new ResidusRepository(database());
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
