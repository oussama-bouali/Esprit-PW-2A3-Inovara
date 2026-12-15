<?php
declare(strict_types=1);

final class EquipmentTaskController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        $userId = (int) $account['id'];
        $isAdmin = $account['role'] === 'admin';
        $model = new EquipmentTaskModel(database());
        $_SESSION['equipment_task_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page,
            'title' => $title,
            'error' => '',
            'notice' => $_SESSION['equipment_task_notice'] ?? '',
            'csrf' => $_SESSION['equipment_task_csrf'],
            'data' => [],
        ];
        unset($_SESSION['equipment_task_notice']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $sentToken = $_POST['csrf'] ?? null;
            if (!is_string($sentToken) || !hash_equals($context['csrf'], $sentToken)) {
                stopPage(403, 'Formulaire expiré. Rechargez la page.');
            }
            try {
                $action = InputValidator::choice(
                    InputValidator::post('action'),
                    ['create', 'update', 'delete', 'status'],
                    'Action'
                );
                $id = $action === 'create'
                    ? 0
                    : InputValidator::integer(InputValidator::post('id'), 'Tâche');

                if ($action === 'delete') {
                    $model->delete($userId, $isAdmin, $id);
                } elseif ($action === 'status') {
                    $status = InputValidator::choice(
                        InputValidator::post('status'),
                        EquipmentTaskModel::STATUSES,
                        'Statut'
                    );
                    $model->changeStatus($userId, $isAdmin, $id, $status);
                } else {
                    $values = [
                        'equipment_id' => InputValidator::integer(InputValidator::post('equipment_id'), 'Équipement'),
                        'assigned_to' => InputValidator::integer(InputValidator::post('assigned_to'), 'Membre assigné'),
                        'title' => InputValidator::text(InputValidator::post('title'), 'Titre', 120),
                        'description' => InputValidator::text(InputValidator::post('description'), 'Description', 1000, false),
                        'due_date' => trim(InputValidator::post('due_date')) === ''
                            ? null
                            : InputValidator::date(InputValidator::post('due_date'), 'Échéance'),
                    ];
                    if ($action === 'create') {
                        $model->create($userId, $isAdmin, $values);
                    } else {
                        $values['status'] = InputValidator::choice(
                            InputValidator::post('status'),
                            EquipmentTaskModel::STATUSES,
                            'Statut'
                        );
                        $model->update($userId, $isAdmin, $id, $values);
                    }
                }

                $_SESSION['equipment_task_notice'] = 'La tâche a été enregistrée.';
                redirectPage($page);
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
            } catch (PDOException $error) {
                error_log('EquipmentTaskController: PDOException [' . $error->getCode() . ']');
                http_response_code(409);
                $context['error'] = 'Impossible d’enregistrer la tâche. Vérifiez les données liées et les migrations.';
            }
        }

        $equipmentOptions = $model->equipmentOptions($userId, $isAdmin);
        $assigneeOptions = $model->assigneeOptions();
        $context['data'] = [
            'tasks' => $model->tasksFor($userId, $isAdmin),
            'equipment' => $equipmentOptions,
            'assignees' => $assigneeOptions,
            'is_admin' => $isAdmin,
            'can_create' => $equipmentOptions !== [] && $assigneeOptions !== [],
        ];
        $layout = $zone === 'back' ? '/../Views/back/layout.php' : '/../Views/front/layout.php';
        require __DIR__ . $layout;
    }
}
