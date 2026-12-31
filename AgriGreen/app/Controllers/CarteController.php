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
        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        if ($isAdminPage && ($account['role'] ?? '') !== 'admin') {
            stopPage(403, 'Votre rôle ne permet pas d’ouvrir cette page.');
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
            'created_parcel_id' => (int) ($_SESSION['carte_created_parcel_id'] ?? 0),
            'csrf' => $_SESSION['carte_csrf'],
            'data' => [],
        ];
        unset($_SESSION['carte_notice'], $_SESSION['carte_created_parcel_id']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $sent = $_POST['csrf'] ?? null;
            if (!is_string($sent) || !hash_equals($context['csrf'], $sent)) {
                stopPage(403, 'Formulaire expiré. Rechargez la page.');
            }
            try {
                $action = InputValidator::choice(
                    InputValidator::post('action'),
                    ['create_place', 'delete_place', 'create_parcel_from_map'],
                    'Action'
                );
                if ($action === 'create_place') {
                    $newId = $model->create($_POST, $userId, $isAdmin);
                    if (class_exists('AuditLogModel')) {
                        (new AuditLogModel($db))->log(
                            'map.place.create',
                            'AgriMap',
                            'Point agricole ajouté : ' . trim((string) ($_POST['nom'] ?? '')),
                            'info',
                            $account,
                            ['place_id' => $newId]
                        );
                    }
                    $_SESSION['carte_notice'] = currentLang() === 'en'
                        ? 'Agricultural service point added to the Tunisia map.'
                        : 'Le point de service agricole a été ajouté sur la carte de Tunisie.';
                } elseif ($action === 'delete_place') {
                    $id = InputValidator::integer(InputValidator::post('id'), 'Lieu');
                    $model->delete($id, $userId, $isAdmin);
                    if (class_exists('AuditLogModel')) {
                        (new AuditLogModel($db))->log(
                            'map.place.delete',
                            'AgriMap',
                            'Point agricole supprimé #' . $id,
                            'warning',
                            $account,
                            ['place_id' => $id]
                        );
                    }
                    $_SESSION['carte_notice'] = currentLang() === 'en'
                        ? 'Service point removed from the map.'
                        : 'Le point de service a été supprimé de la carte.';
                } elseif ($action === 'create_parcel_from_map') {
                    require_once __DIR__ . '/../Models/ParcelleModel.php';
                    require_once __DIR__ . '/../Models/ParcellePresentation.php';

                    $parcelInput = [
                        'nom' => trim((string) ($_POST['nom'] ?? '')),
                        'superficie' => trim((string) ($_POST['superficie'] ?? '')),
                        'localisation' => trim((string) ($_POST['localisation'] ?? '')),
                        'sol' => trim((string) ($_POST['sol'] ?? 'Argilo-calcaire')),
                        'statut' => 'production',
                        'description' => trim((string) ($_POST['description'] ?? '')),
                    ];
                    $validated = ParcelleInput::validate('parcelles', $parcelInput);
                    $presentation = ParcellePresentation::input('parcelles', $parcelInput, false);
                    $parcelModel = new ParcelleModel($db);
                    $newParcelId = $parcelModel->change('parcelles', 'create', 0, $userId, $validated, $presentation, []);

                    if (class_exists('AuditLogModel')) {
                        (new AuditLogModel($db))->log(
                            'map.satellite_parcel.create',
                            'AgriMap · Satellite',
                            sprintf(
                                'Parcelle géodésique enregistrée : %s (%.2f ha · %s)',
                                $validated['nom'],
                                (float) $validated['superficie'],
                                $validated['localisation']
                            ),
                            'info',
                            $account,
                            ['parcelle_id' => $newParcelId, 'superficie_ha' => (float) $validated['superficie']]
                        );
                    }
                    $_SESSION['carte_created_parcel_id'] = $newParcelId;
                    $_SESSION['carte_notice'] = currentLang() === 'en'
                        ? sprintf('Satellite plot "%s" (%.2f ha) saved directly into your Plots module!', $validated['nom'], (float) $validated['superficie'])
                        : sprintf('Parcelle satellite « %s » (%.2f ha) enregistrée directement dans votre module Parcelles !', $validated['nom'], (float) $validated['superficie']);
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
            'time_machine' => (new FarmTimeMachineService($db))->build($userId, $isAdmin),
        ];

        $layout = $isAdminPage ? '/../Views/back/layout.php' : '/../Views/front/layout.php';
        require __DIR__ . $layout;
    }
}
