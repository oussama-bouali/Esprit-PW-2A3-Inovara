<?php
declare(strict_types=1);
require_once __DIR__ . '/../Models/ParcelleModel.php';

class ParcelleController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $owner = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $context = ['page' => $page, 'title' => $title, 'data' => [], 'error' => '', 'form' => []];
        $file = 'module-a';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $validMethod = in_array($method, ['GET', 'POST'], true);
        if (!$validMethod) {
            header('Allow: GET, POST');
            http_response_code(405);
            $context['blocked'] = 'Méthode indisponible.';
        } elseif (!$owner) {
            http_response_code(401);
            $context['blocked'] = 'Connectez-vous avec un compte agriculteur pour ouvrir cet espace.';
        } else {
            try {
                $dsn = getenv('AGRIGREEN_DSN');
                if (!$dsn) {
                    throw new RuntimeException('Configuration manquante.');
                }
                $db = new PDO($dsn, getenv('AGRIGREEN_DB_USER') ?: '', getenv('AGRIGREEN_DB_PASSWORD') ?: '', [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
                $account = $db->prepare('SELECT role FROM users WHERE id = ?');
                $account->execute([$owner]);
                if (!in_array($account->fetchColumn(), ['user', 'agriculteur'], true)) {
                    http_response_code(403);
                    $context['blocked'] = 'Cet espace est réservé aux agriculteurs.';
                } else {
                    $this->module($context, new ParcelleModel($db), $owner, $method);
                }
            } catch (RuntimeException $error) {
                error_log('AgriGreen: échec du chargement du module A (' . get_class($error) . ').');
                http_response_code(503);
                $context['blocked'] = 'Le module est indisponible. Vérifiez la configuration MySQL et les migrations.';
            }
        }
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
        $name = $input['nom'];
        $area = str_replace(',', '.', $input['superficie']);
        if ($name === '' || strlen($name) > 100 || !preg_match('/\A\d{1,6}(\.\d{1,2})?\z/', $area) || (float) $area < 0.01) {
            throw new DomainException('Indiquez un nom de 100 octets maximum et une superficie positive avec deux décimales au maximum.');
        }
        if ($table === 'parcelles') {
            $location = $input['localisation'];
            if ($location === '' || strlen($location) > 150) {
                throw new DomainException('Indiquez une localisation de 150 octets maximum.');
            }
            return ['nom' => $name, 'superficie' => $area, 'localisation' => $location];
        }
        $parcel = filter_var($input['parcelle_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $input['plantation']);
        if (!$parcel || !$date || $date->format('Y-m-d') !== $input['plantation'] || (int) $date->format('Y') < 1000) {
            throw new DomainException('Choisissez une parcelle et une date de plantation valide.');
        }
        return ['nom' => $name, 'superficie' => $area, 'parcelle_id' => $parcel, 'plantation' => $input['plantation']];
    }
}
