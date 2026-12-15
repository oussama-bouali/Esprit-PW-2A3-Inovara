<?php
declare(strict_types=1);

final class AdminEquipementController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $model = new EquipementModel(database());
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            ModuleExportService::handleExportIfRequested(database(), 'equipements', null, true);
        }
        $_SESSION['admin_equipement_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page,
            'title' => $title,
            'error' => '',
            'notice' => $_SESSION['admin_equipement_notice'] ?? '',
            'csrf' => $_SESSION['admin_equipement_csrf'],
            'data' => [],
        ];
        unset($_SESSION['admin_equipement_notice']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $token = $_POST['csrf'] ?? null;
            if (!is_string($token) || !hash_equals($context['csrf'], $token)) {
                stopPage(403, 'Formulaire expiré.');
            }
            try {
                $entity = InputValidator::choice(InputValidator::post('entity'), ['equipement','maintenance'], 'Entité');
                $action = InputValidator::choice(InputValidator::post('action'), ['create','update','delete'], 'Action');
                $id = $action === 'create' ? 0 : InputValidator::integer(InputValidator::post('id'), 'Identifiant');

                if ($entity === 'equipement') {
                    $values = $action === 'delete' ? [] : EquipementRules::equipement([
                        'nom' => InputValidator::post('nom'),
                        'type' => InputValidator::post('type'),
                        'etat' => InputValidator::post('etat'),
                        'date_acquisition' => InputValidator::post('date_acquisition'),
                    ]);
                    if ($action !== 'delete') {
                        $values['user_id'] = InputValidator::integer(InputValidator::post('user_id'), 'Propriétaire');
                    }
                } else {
                    $values = $action === 'delete' ? [] : EquipementRules::maintenance([
                        'equipement_id' => InputValidator::post('equipement_id'),
                        'date_maintenance' => InputValidator::post('date_maintenance'),
                        'description' => InputValidator::post('description'),
                        'cout' => InputValidator::post('cout'),
                    ]);
                }
                $model->adminSave($entity, $action, $id, $values);
                $_SESSION['admin_equipement_notice'] = 'Opération enregistrée.';
                redirectPage($page);
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
            } catch (PDOException $error) {
                error_log('AdminEquipement: PDOException ['.$error->getCode().']');
                http_response_code(409);
                $context['error'] = 'Modification impossible : données liées ou contraintes de base de données.';
            }
        }

        $filterOptions = $model->equipmentFilterOptions();
        $filters = ['q' => '', 'type' => '', 'etat' => '', 'date_from' => '', 'date_to' => ''];
        try {
            $filters = EquipementRules::filters($_GET, $filterOptions);
        } catch (DomainException $error) {
            http_response_code(422);
            $context['error'] = $error->getMessage();
        }
        $equipmentRecords = $model->allForAdmin($filters);
        $context['data'] = [
            'equipements' => $equipmentRecords,
            'maintenances' => $model->allMaintenancesForAdmin(),
            'owners' => $model->owners(),
            'equipment_filters' => $filters,
            'equipment_filter_options' => $filterOptions,
            'equipment_result_count' => count($equipmentRecords),
        ];
        require __DIR__.'/../Views/back/layout.php';
    }
}
