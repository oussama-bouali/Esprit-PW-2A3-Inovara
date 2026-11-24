<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/routes.php';
$page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'accueil';
if (!isset($routes[$page])) { http_response_code(404); $page = '404'; }
[$zone, $file, $title, $controllerClass] = $routes[$page];
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header("Content-Security-Policy: script-src 'self'; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('Referrer-Policy: strict-origin-when-cross-origin');
beginSession();
try {
    $public = in_array($page, ['accueil', '404', 'connexion', 'inscription'], true);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $allowed = match (true) {
        $page === 'deconnexion' || $page === 'depense-delete' => ['POST'],
        in_array($page, ['residus', 'admin-annonces'], true) => ['GET', 'POST'],
        $controllerClass === 'AccountController' || $controllerClass === 'DepenseController' || ($controllerClass === 'ParcelleController' && $page !== 'statistiques') => ['GET', 'POST'],
        default => ['GET'],
    };
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        stopPage(405, 'Méthode indisponible.');
    }
    if (!$public) {
        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        if ($page !== 'deconnexion') {
            $roles = match (true) {
                $zone === 'back' => ['admin'],
                $page === 'depenses' || str_starts_with($page, 'depense-') => ['agriculteur', 'user', 'admin'],
                default => ['agriculteur', 'user'],
            };
            if (!in_array($account['role'], $roles, true)) {
                stopPage(403, 'Votre rôle ne permet pas d’ouvrir cette page.');
            }
        }
    }
    (new $controllerClass())->render($zone, $file, $title, $page);
} catch (RuntimeException $error) {
    error_log('AgriGreen: ' . get_class($error) . ' [' . $error->getCode() . ']');
    stopPage(503, 'Service indisponible. Vérifiez la connexion à la base et les migrations.');
}
