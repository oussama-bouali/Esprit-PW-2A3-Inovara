<?php
declare(strict_types=1);

final class AdminPlatformController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $account = currentAccount();
        if (!$account || $account['role'] !== 'admin') stopPage(403, 'Accès administrateur requis.');
        $_SESSION['platform_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page,
            'title' => $title,
            'error' => '',
            'notice' => $_SESSION['platform_notice'] ?? '',
            'csrf' => $_SESSION['platform_csrf'],
            'data' => [],
        ];
        unset($_SESSION['platform_notice']);
        $model = new AdminPlatformModel(database());

        if ($page === 'admin-rapports' && ($_GET['export'] ?? '') === 'csv') {
            $export = (string)($_GET['type'] ?? 'equipements');
            $rows = match ($export) {
                'maintenances' => $model->maintenances(),
                'utilisateurs' => $model->users(),
                default => $model->equipment(),
            };
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="agrigreen-' . $export . '-' . date('Y-m-d') . '.csv"');
            $out = fopen('php://output', 'w');
            fprintf($out, "\xEF\xBB\xBF");
            if ($rows) fputcsv($out, array_keys($rows[0]), ';');
            foreach ($rows as $row) fputcsv($out, array_values($row), ';');
            fclose($out);
            exit;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $token = $_POST['csrf'] ?? '';
            if (!is_string($token) || !hash_equals($_SESSION['platform_csrf'], $token)) stopPage(403, 'Formulaire expiré.');
            try {
                $action = InputValidator::choice((string)($_POST['action'] ?? ''), ['create','update','delete'], 'Action');
                if ($page === 'admin-equipements') {
                    $id = $action === 'create' ? 0 : InputValidator::integer((string)($_POST['id'] ?? ''), 'Identifiant');
                    $values = $action === 'delete' ? [] : [
                        'user_id' => InputValidator::integer((string)($_POST['user_id'] ?? ''), 'Utilisateur'),
                        'nom' => InputValidator::text((string)($_POST['nom'] ?? ''), 'Nom', 100),
                        'type' => InputValidator::text((string)($_POST['type'] ?? ''), 'Type', 80),
                        'etat' => InputValidator::choice((string)($_POST['etat'] ?? ''), ['Opérationnel','Maintenance prévue','Hors service'], 'État'),
                        'date_acquisition' => InputValidator::date((string)($_POST['date_acquisition'] ?? ''), 'Date d’acquisition'),
                    ];
                    $model->saveEquipment((int)$account['id'], $action, $id, $values);
                } elseif ($page === 'admin-maintenance') {
                    $id = $action === 'create' ? 0 : InputValidator::integer((string)($_POST['id'] ?? ''), 'Identifiant');
                    $values = $action === 'delete' ? [] : [
                        'equipement_id' => InputValidator::integer((string)($_POST['equipement_id'] ?? ''), 'Équipement'),
                        'date_maintenance' => InputValidator::date((string)($_POST['date_maintenance'] ?? ''), 'Date'),
                        'description' => InputValidator::text((string)($_POST['description'] ?? ''), 'Description', 250),
                        'cout' => InputValidator::decimal((string)($_POST['cout'] ?? ''), 'Coût', true, 12),
                        'status' => InputValidator::choice((string)($_POST['status'] ?? ''), ['Prévue','Effectué','Annulée'], 'Statut'),
                    ];
                    $model->saveMaintenance((int)$account['id'], $action, $id, $values);
                } elseif ($page === 'admin-notifications') {
                    $title = InputValidator::text((string)($_POST['titre'] ?? ''), 'Titre', 150);
                    $message = InputValidator::text((string)($_POST['message'] ?? ''), 'Message', 500);
                    $rawUser = trim((string)($_POST['user_id'] ?? ''));
                    $userId = $rawUser === '' ? null : InputValidator::integer($rawUser, 'Utilisateur');
                    $model->notify($userId, $title, $message);
                    $model->log((int)$account['id'], 'notification.created', 'Notification créée : ' . $title);
                } else {
                    throw new DomainException('Action indisponible sur cette page.');
                }
                $_SESSION['platform_notice'] = 'Modification enregistrée.';
                redirectPage($page);
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
            } catch (PDOException $error) {
                error_log('AdminPlatform PDOException [' . $error->getCode() . ']');
                http_response_code(409);
                $context['error'] = 'Opération impossible : données liées ou valeur invalide.';
            }
        }

        $context['data']['stats'] = $model->equipmentStats();
        $context['data']['equipment'] = $model->equipment();
        $context['data']['users'] = $model->users();
        $context['data']['maintenances'] = $model->maintenances();
        $context['data']['notifications'] = $model->notifications();
        $context['data']['logs'] = $model->activityLogs();
        $context['data']['charts'] = $model->categoryData();
        require __DIR__ . '/../Views/back/layout.php';
    }
}
