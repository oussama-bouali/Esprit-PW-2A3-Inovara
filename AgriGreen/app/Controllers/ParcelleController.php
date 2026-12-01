<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/ParcelleModel.php';
require_once __DIR__ . '/../Models/ParcellePresentation.php';
require_once __DIR__ . '/../Validation/ParcelleImage.php';

class ParcelleController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $model = new ParcelleModel(database());
        $owner = (int) $_SESSION['user_id'];
        if ($page === 'fiche-media') {
            $this->sendImage($model, $owner);
        }

        $_SESSION['module_a_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page, 'title' => $title, 'error' => '', 'form' => [],
            'token' => $_SESSION['module_a_csrf'], 'flash' => $_SESSION['module_a_flash'] ?? '',
        ];
        unset($_SESSION['module_a_flash']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->process($context, $model, $owner);
        }

        $archived = $page === 'archives';
        $context['parcelles'] = $model->list('parcelles', $owner, $archived, true);
        $context['cultures'] = $model->list('cultures', $owner, $archived, true);
        require __DIR__ . '/../Views/front/pages/module-a.php';
    }

    private function process(array &$context, ParcelleModel $model, int $owner): void
    {
        $page = $context['page'];
        $action = $this->field('action');
        $table = $page === 'cultures' || ($page === 'archives' && $this->field('type') === 'cultures')
            ? 'cultures' : 'parcelles';
        $fields = ['nom','superficie','localisation','parcelle_id','plantation','sol','statut','description',
            'recolte','variete','notes','illustration'];
        $context['form'] = array_map(fn(string $field): string => $this->field($field), array_combine($fields, $fields));
        $context['action'] = $action;
        if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
            && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
            http_response_code(413);
            $context['error'] = 'Le téléchargement dépasse la taille autorisée par le serveur.';
            return;
        }
        if (!hash_equals($context['token'], $this->field('csrf'))) {
            http_response_code(403);
            $context['error'] = 'Le formulaire a expiré. Rechargez la page.';
            return;
        }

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
            $editing = in_array($action, ['create', 'update'], true);
            $data = $editing ? ParcelleInput::validate($table, $context['form']) : [];
            $presentation = null;
            $images = [];
            if ($editing && $this->field('presentation') === '1') {
                $presentation = ParcellePresentation::input($table, $context['form']);
                $slots = $table === 'parcelles'
                    ? ['photo' => 'Photo de la parcelle', 'carte' => 'Carte de la parcelle']
                    : ['photo' => 'Photo de la culture'];
                foreach ($slots as $slot => $label) {
                    $image = ParcelleImage::read($_FILES[$slot] ?? null, $label);
                    if ($image !== null || $this->field('retirer_' . $slot) === '1') {
                        $images[$slot] = $image;
                    }
                }
            }

            $id = filter_var($this->field('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $id = $model->change($table, $action, $id ?: 0, $owner, $data, $presentation, $images);
            $_SESSION['module_a_flash'] = match ($action) {
                'archive' => 'Élément archivé.',
                'restore' => 'Élément restauré.',
                'delete' => 'Élément supprimé.',
                default => 'Modification enregistrée.',
            };
            $destination = route($page === 'ajouter-parcelle' ? 'parcelles' : $page);
            if ($editing && $presentation !== null) {
                $destination .= '&id=' . $id;
            }
            header('Location: ' . $destination, true, 303);
            exit;
        } catch (DomainException $error) {
            http_response_code(422);
            $context['error'] = $error->getMessage();
        }
    }

    private function sendImage(ParcelleModel $model, int $owner): never
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $kind = $_GET['type'] ?? null;
        $image = $id && is_string($kind) ? $model->image($kind, $id, $owner) : null;
        if (!$image || !in_array($image['mime'], ParcelleImage::TYPES, true)) {
            http_response_code(404);
            exit;
        }
        session_write_close();
        header('Content-Type: ' . $image['mime']);
        header('Content-Length: ' . strlen($image['bytes']));
        header('Cache-Control: private, no-store');
        echo $image['bytes'];
        exit;
    }

    private function field(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) && !str_contains($value, chr(0)) ? trim($value) : '';
    }
}
