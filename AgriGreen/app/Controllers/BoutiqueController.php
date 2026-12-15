<?php
declare(strict_types=1);

require_once __DIR__ . '/../Validation/ParcelleImage.php';

/**
 * Contrôleur Boutique Agricole (FO ?page=boutique, média ?page=boutique-media, BO ?page=admin-boutique).
 */
final class BoutiqueController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $db = database();
        $model = new BoutiqueModel($db);

        if ($page === 'boutique-media') {
            $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $image = $id ? $model->photo($id) : null;
            if (!$image || !in_array($image['mime'], ParcelleImage::TYPES, true)) {
                http_response_code(404);
                exit;
            }
            session_write_close();
            header('Content-Type: ' . $image['mime']);
            header('Content-Length: ' . strlen($image['bytes']));
            header('Cache-Control: private, no-cache');
            echo $image['bytes'];
            exit;
        }

        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        $userId = (int) $account['id'];
        $isAdmin = $zone === 'back';

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            ModuleExportService::handleExportIfRequested($db, 'boutique', $isAdmin ? null : $userId, $isAdmin);
        }

        $_SESSION['boutique_csrf'] ??= bin2hex(random_bytes(32));
        $context = [
            'page' => $page,
            'title' => $title,
            'csrf' => $_SESSION['boutique_csrf'],
            'error' => '',
            'notice' => $_SESSION['boutique_notice'] ?? '',
            'data' => [],
        ];
        unset($_SESSION['boutique_notice']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$_POST && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
                && str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
                http_response_code(413);
                $context['error'] = 'La photo téléversée dépasse la taille autorisée par le serveur.';
            } else {
                $sent = $_POST['csrf'] ?? null;
                if (!is_string($sent) || !hash_equals($context['csrf'], $sent)) {
                    stopPage(403, 'Formulaire expiré. Rechargez la page.');
                }
                try {
                    if ($isAdmin) {
                        $this->handleAdminPost($db, $model, $userId);
                    } else {
                        $this->handleFarmerPost($model, $userId);
                    }
                    redirectPage($page);
                } catch (DomainException $error) {
                    http_response_code(422);
                    $context['error'] = $error->getMessage();
                } catch (PDOException $error) {
                    $code = (int) ($error->errorInfo[1] ?? 0);
                    if (in_array($code, [1153, 2006], true)) {
                        http_response_code(422);
                        $context['error'] = 'La photo dépasse la taille maximale acceptée par MySQL. Choisissez une image plus légère.';
                    } else {
                        error_log('BoutiqueController: PDOException [' . $error->getCode() . ']');
                        http_response_code(422);
                        $context['error'] = 'Opération impossible. Vérifiez votre saisie puis réessayez.';
                    }
                }
            }
        }

        $filters = $this->readFilters();
        $products = $model->listProducts($filters, $isAdmin);

        if ($isAdmin) {
            $users = new UserController($db);
            $context['data'] = [
                'products' => $products,
                'orders' => $model->allOrdersForAdmin(),
                'kpis' => $model->kpis(null),
                'banned_users' => $users->bannedUsers(),
                'filters' => $filters,
                'types' => BoutiqueModel::TYPES,
                'account' => $account,
            ];
            require __DIR__ . '/../Views/back/layout.php';
            return;
        }

        $orders = $model->ordersForUser($userId);
        $prefillAnimal = null;
        $prefillId = filter_input(INPUT_GET, 'prefill_animal', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        if ($prefillId > 0) {
            $prefillAnimal = (new ElevageModel($db))->findAnimal($prefillId, $userId);
        }
        $context['data'] = [
            'products' => $products,
            'my_products' => $model->myProducts($userId),
            'orders_sent' => $orders['sent'],
            'orders_received' => $orders['received'],
            'kpis' => $model->kpis(null),
            'my_kpis' => $model->kpis($userId),
            'filters' => $filters,
            'types' => BoutiqueModel::TYPES,
            'user_id' => $userId,
            'prefill_animal' => $prefillAnimal,
        ];
        require __DIR__ . '/../Views/front/layout.php';
    }

    private function handleFarmerPost(BoutiqueModel $model, int $userId): void
    {
        $action = InputValidator::choice(
            InputValidator::post('action'),
            ['create', 'update', 'delete', 'buy', 'cancel_order', 'accept_order', 'reject_order'],
            'Action'
        );

        if ($action === 'create') {
            if (InputValidator::post('accept_rules') !== '1') {
                throw new DomainException('Vous devez accepter le règlement agricole de la Boutique avant de publier.');
            }
            $data = $this->validateProductInput(false);
            $image = ParcelleImage::read($_FILES['photo'] ?? null, 'Photo du produit');
            $model->createProduct($userId, $data, $image);
            $_SESSION['boutique_notice'] = 'Votre annonce a été publiée dans la Boutique AgriGreen.';
            return;
        }

        if ($action === 'update') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Annonce');
            $data = $this->validateProductInput(true);
            $image = ParcelleImage::read($_FILES['photo'] ?? null, 'Photo du produit');
            $remove = InputValidator::post('remove_photo') === '1';
            $model->updateProduct($userId, $id, $data, $image, $remove);
            if ($image !== null || $remove) {
                $_SESSION['btq_media_v'] = ((int) ($_SESSION['btq_media_v'] ?? 1)) + 1;
            }
            $_SESSION['boutique_notice'] = 'Annonce mise à jour.';
            return;
        }

        if ($action === 'delete') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Annonce');
            $model->deleteProduct($id, $userId);
            $_SESSION['boutique_notice'] = 'Annonce supprimée.';
            return;
        }

        if ($action === 'buy') {
            $productId = InputValidator::integer(InputValidator::post('produit_id'), 'Produit');
            $qty = InputValidator::integer(InputValidator::post('quantite'), 'Quantité', 1, 10000);
            $phone = InputValidator::text(InputValidator::post('telephone'), 'Numéro de téléphone', 60, true);
            if (!preg_match('/^[0-9+\s\-\(\)]{8,30}$/', $phone) || preg_match_all('/\d/', $phone) < 8) {
                throw new DomainException('Numéro de téléphone invalide (au moins 8 chiffres requis).');
            }
            $msg = InputValidator::text(InputValidator::post('message'), 'Message', 250, false);
            $model->createOrder($userId, $productId, $qty, $phone, $msg);
            $_SESSION['boutique_notice'] = 'Votre commande / demande d’achat a été envoyée au vendeur.';
            return;
        }

        $orderId = InputValidator::integer(InputValidator::post('order_id'), 'Commande');
        $map = ['cancel_order' => 'cancel', 'accept_order' => 'accept', 'reject_order' => 'reject'];
        $res = $model->updateOrderStatus($userId, $orderId, $map[$action]);
        if ($action === 'accept_order') {
            $_SESSION['boutique_notice'] = !empty($res['sold_out'])
                ? 'Commande acceptée. Stock épuisé : l’annonce est passée en « Vendu » et retirée du marché.'
                : 'Commande acceptée. Le stock restant de votre annonce a été mis à jour (' . (int) ($res['remaining'] ?? 0) . ').';
        } else {
            $_SESSION['boutique_notice'] = $action === 'reject_order' ? 'Commande refusée.' : 'Commande annulée.';
        }
    }

    private function handleAdminPost(PDO $db, BoutiqueModel $model, int $adminId): void
    {
        $action = InputValidator::choice(
            InputValidator::post('action'),
            ['admin_delete', 'admin_ban', 'admin_delete_and_ban', 'admin_unban'],
            'Action'
        );
        $users = new UserController($db);

        if ($action === 'admin_delete') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Annonce');
            $model->deleteProduct($id, null);
            $_SESSION['boutique_notice'] = 'Annonce supprimée par la modération.';
            return;
        }

        if ($action === 'admin_ban') {
            $targetUserId = InputValidator::integer(InputValidator::post('user_id'), 'Utilisateur');
            $reason = InputValidator::text(InputValidator::post('ban_reason'), 'Motif', 250, false);
            $users->banUser($adminId, $targetUserId, $reason);
            $_SESSION['boutique_notice'] = 'Utilisateur banni et session révoquée immédiatement.';
            return;
        }

        if ($action === 'admin_delete_and_ban') {
            $id = InputValidator::integer(InputValidator::post('id'), 'Annonce');
            $reason = InputValidator::text(InputValidator::post('ban_reason'), 'Motif', 250, false);
            $deleted = $model->deleteProduct($id, null);
            if ($deleted && !empty($deleted['user_id'])) {
                $users->banUser($adminId, (int) $deleted['user_id'], $reason);
            }
            $_SESSION['boutique_notice'] = 'Annonce supprimée et vendeur banni avec succès.';
            return;
        }

        $targetUserId = InputValidator::integer(InputValidator::post('user_id'), 'Utilisateur');
        $users->unbanUser($targetUserId);
        $_SESSION['boutique_notice'] = 'Le compte utilisateur a été débanni.';
    }

    private function validateProductInput(bool $isUpdate): array
    {
        $nom = InputValidator::text(InputValidator::post('nom'), 'Nom du produit', 120, true);
        if (mb_strlen($nom, 'UTF-8') < 3) {
            throw new DomainException('Nom du produit : au moins 3 caractères requis.');
        }
        $type = InputValidator::choice(InputValidator::post('type'), BoutiqueModel::TYPES, 'Type');
        $prix = InputValidator::decimal(InputValidator::post('prix'), 'Prix (DT)', true, 9, 999999999.99);
        $rawQty = trim(InputValidator::post('quantite'));
        $quantite = null;
        if ($rawQty !== '') {
            $quantite = InputValidator::integer($rawQty, 'Quantité disponible', $isUpdate ? 0 : 1, 1000000);
        }
        $localisation = InputValidator::text(InputValidator::post('localisation'), 'Localisation', 120, true);
        $contact = InputValidator::text(InputValidator::post('contact'), 'Numéro de téléphone', 60, true);
        if (!preg_match('/^[0-9+\s\-\(\)]{8,30}$/', $contact) || preg_match_all('/\d/', $contact) < 8) {
            throw new DomainException('Numéro de téléphone invalide (au moins 8 chiffres requis).');
        }
        $description = InputValidator::text(InputValidator::post('description'), 'Description', 1500, false);
        $statut = $isUpdate
            ? InputValidator::choice(InputValidator::post('statut'), BoutiqueModel::STATUTS, 'Statut')
            : 'Disponible';

        return [
            'nom' => $nom,
            'type' => $type,
            'prix' => $prix,
            'quantite' => $quantite,
            'localisation' => $localisation,
            'contact' => $contact,
            'description' => $description,
            'statut' => $statut,
        ];
    }

    private function readFilters(): array
    {
        $str = static fn(string $k, int $max = 100): string => is_string($_GET[$k] ?? null)
            ? trim(mb_substr($_GET[$k], 0, $max, 'UTF-8'))
            : '';

        $prixMin = $str('prix_min', 20);
        $prixMax = $str('prix_max', 20);
        if ($prixMin !== '' && (!is_numeric($prixMin) || (float) $prixMin < 0)) {
            $prixMin = '';
        }
        if ($prixMax !== '' && (!is_numeric($prixMax) || (float) $prixMax < 0)) {
            $prixMax = '';
        }
        $sort = $str('sort', 20);
        if (!in_array($sort, ['newest', 'price_asc', 'price_desc'], true)) {
            $sort = 'newest';
        }
        $type = $str('type', 60);
        if ($type !== '' && !in_array($type, BoutiqueModel::TYPES, true)) {
            $type = '';
        }
        $statut = $str('statut', 30);
        if ($statut !== '' && !in_array($statut, BoutiqueModel::STATUTS, true)) {
            $statut = '';
        }

        return [
            'q' => $str('q', 100),
            'type' => $type,
            'localisation' => $str('localisation', 80),
            'prix_min' => $prixMin,
            'prix_max' => $prixMax,
            'statut' => $statut,
            'sort' => $sort,
        ];
    }
}
