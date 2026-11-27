<?php
declare(strict_types=1);
require_once __DIR__ . '/../Models/ParcelleModel.php';

class ParcelleController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $context = ['page' => $page, 'title' => $title, 'data' => [], 'error' => '', 'form' => []];
        $file = 'module-a';
        $this->module($context, new ParcelleModel(database()), (int) $_SESSION['user_id'], $_SERVER['REQUEST_METHOD']);
        require __DIR__ . '/../Views/front/layout.php';
    }

    private function module(array &$context, ParcelleModel $model, int $owner, string $method): void
    {
        $page = $context['page'];
        $table = $page === 'cultures' ? 'cultures' : 'parcelles';
        $_SESSION['module_a_csrf'] ??= bin2hex(random_bytes(32));
        $context['token'] = $_SESSION['module_a_csrf'];
        $context['flash'] = $_SESSION['module_a_flash'] ?? '';
        unset($_SESSION['module_a_flash']);
        if ($method === 'POST') {
            $action = $this->field('action');
            if ($page === 'archives' && $this->field('type') === 'cultures') {
                $table = 'cultures';
            }
            $context['form'] = array_map(fn(string $field): string => $this->field($field),
                array_combine(['nom', 'superficie', 'localisation', 'parcelle_id', 'plantation'],
                              ['nom', 'superficie', 'localisation', 'parcelle_id', 'plantation']));
            if (!hash_equals($context['token'], $this->field('csrf'))) {
                http_response_code(403);
                $context['error'] = 'Le formulaire a expiré. Rechargez la page.';
            } else {
                try {
                    $actions = match ($page) {
                        'archives' => ['restore', 'delete'],
                        'ajouter-parcelle' => ['create'],
                        'parcelles' => ['update', 'archive'],
                        'cultures' => ['create', 'update', 'archive'],
                        default => [],
                    };
                    if (!in_array($action, $actions, true)) {
                        throw new DomainException('Action inconnue.');
                    }
                    $data = in_array($action, ['create', 'update'], true) ? $this->validate($table, $context['form']) : [];
                    $id = filter_var($this->field('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    $model->change($table, $action, $id ?: 0, $owner, $data);
                    $_SESSION['module_a_flash'] = 'Modification enregistrée.';
                    header('Location: ' . route($page === 'ajouter-parcelle' ? 'parcelles' : $page), true, 303);
                    exit;
                } catch (DomainException $error) {
                    http_response_code(422);
                    $context['error'] = $error->getMessage();
                }
            }
        }
        $archived = $page === 'archives';
        $context['parcelles'] = $model->list('parcelles', $owner, $archived);
        $context['cultures'] = $model->list('cultures', $owner, $archived);
    }

    private function field(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) && !str_contains($value, chr(0)) ? trim($value) : '';
    }

    private function validate(string $table, array $input): array
    {
        $name = InputValidator::text($input['nom'], 'Nom', 100);
        $area = InputValidator::decimal($input['superficie'], 'Superficie', false, 6, 999999.99);
        if ($table === 'parcelles') {
            return [
                'nom' => $name, 'superficie' => $area,
                'localisation' => InputValidator::text($input['localisation'], 'Localisation', 150),
            ];
        }
        if ($table !== 'cultures') throw new DomainException('Type inconnu.');
        return [
            'nom' => $name, 'superficie' => $area,
            'parcelle_id' => InputValidator::integer($input['parcelle_id'], 'Parcelle'),
            'plantation' => InputValidator::date($input['plantation'], 'Date de plantation'),
        ];
    }

}
