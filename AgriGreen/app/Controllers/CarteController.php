<?php
declare(strict_types=1);

/**
 * Contrôleur Carte des Services Agricoles en Tunisie (AgriMap — Front Office & Back Office).
 * - Annuaire géolocalisé (matériel, vétérinaires, semences/engrais, irrigation solaire, aliments, CRDA, marchés/huileries)
 * - Géolocalisation GPS + choix gouvernorat / clic carte + calcul d'itinéraire routier OSRM
 * - Ajout de points agricoles par les agriculteurs et modération par l'administrateur
 */
final class CarteController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $isAdminPage = ($zone === 'back');
        $account = $isAdminPage ? requireRole('admin') : currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        $userId = (int) $account['id'];
        $isAdmin = ($account['role'] ?? '') === 'admin';

        $db = database();
        $model = new AgriPlaceModel($db);

        $_SESSION['carte_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page,
            'title' => $title,
            'error' => '',
            'notice' => $_SESSION['carte_notice'] ?? '',
            'csrf' => $_SESSION['carte_csrf'],
            'data' => [],
        ];
        unset($_SESSION['carte_notice']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $sent = $_POST['csrf'] ?? null;
            if (!is_string($sent) || !hash_equals($context['csrf'], $sent)) {
                stopPage(403, 'Formulaire expiré. Rechargez la page.');
            }
            try {
                $action = InputValidator::choice(InputValidator::post('action'), ['create_place', 'delete_place'], 'Action');
                if ($action === 'create_place') {
                    $model->create($_POST, $userId, $isAdmin);
                    $_SESSION['carte_notice'] = currentLang() === 'en'
                        ? 'Agricultural service point added to the Tunisia map.'
                        : 'Le point de service agricole a été ajouté sur la carte de Tunisie.';
                } elseif ($action === 'delete_place') {
                    $id = InputValidator::integer(InputValidator::post('id'), 'Lieu');
                    $model->delete($id, $userId, $isAdmin);
                    $_SESSION['carte_notice'] = currentLang() === 'en'
                        ? 'Service point removed from the map.'
                        : 'Le point de service a été supprimé de la carte.';
                }
                redirectPage($page);
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
            }
        }

        $places = $model->listAll();
        $countsByCat = [];
        foreach (array_keys(AgriPlaceModel::CATEGORIES) as $ck) {
            $countsByCat[$ck] = 0;
        }
        foreach ($places as $pl) {
            $ck = (string) ($pl['categorie'] ?? '');
            if (isset($countsByCat[$ck])) {
                $countsByCat[$ck]++;
            }
        }

        $context['data'] = [
            'places' => $places,
            'categories' => AgriPlaceModel::CATEGORIES,
            'governorates' => AgriPlaceModel::GOVERNORATES,
            'counts' => $countsByCat,
            'user_id' => $userId,
            'is_admin' => $isAdmin,
        ];

        $layout = $isAdminPage ? '/../Views/back/layout.php' : '/../Views/front/layout.php';
        require __DIR__ . $layout;
    }
}
