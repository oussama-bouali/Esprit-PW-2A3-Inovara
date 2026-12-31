<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/routes.php';
$page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'accueil';
if (!isset($routes[$page])) { http_response_code(404); $page = '404'; }
[$zone, $file, $title, $controllerClass] = $routes[$page];
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
$chartSource = $page === 'admin-residus-statistiques' ? ' https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js' : '';
header("Content-Security-Policy: script-src 'self'$chartSource; object-src 'none'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
header('Referrer-Policy: strict-origin-when-cross-origin');
try {
    beginSession();
    $public = in_array($page, ['accueil', '404', 'connexion', 'inscription', 'conseils', 'conseil', 'langue', 'verifier-rapport'], true);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    // Une affiche QR se lit sans compte ; répondre à l'annonce exige une connexion.
    $public = $public || ($page === 'residus-scan' && $method === 'GET');
    $allowed = match (true) {
        $page === 'deconnexion' => ['POST'],
        $page === 'avatar' || $page === 'boutique-media' || $page === 'elevage-media' => ['GET'],
        in_array($page, ['residus', 'residus-scan', 'admin-annonces'], true) => ['GET', 'POST'],
        $controllerClass === 'SettingsController' || $controllerClass === 'BoutiqueController' || $controllerClass === 'ElevageController' || $controllerClass === 'ForumController' || $controllerClass === 'SupportController' || $controllerClass === 'AiAssistantController' || $controllerClass === 'CarteController' || $controllerClass === 'IntelligenceController' || $controllerClass === 'AdminParcelleController' || $controllerClass === 'AdminIrrigationController' || $controllerClass === 'AdminEquipementController' || $controllerClass === 'AdminBudgetController' || $controllerClass === 'UserBudgetController' || $controllerClass === 'NotificationController' || $controllerClass === 'IrrigationController' => ['GET', 'POST'],
        ($controllerClass === 'AdminController' && in_array($page, ['admin-articles','admin-categories'], true)) || $controllerClass === 'AccountController' || $controllerClass === 'TeamModuleController' || is_subclass_of($controllerClass, 'TeamModuleController') || ($controllerClass === 'ParcelleController' && !in_array($page, ['statistiques', 'fiche-media'], true)) => ['GET', 'POST'],
        default => ['GET'],
    };
    if (!in_array($method, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        stopPage(405, 'Méthode indisponible.');
    }
    if (!$public) {
        $account = currentAccount();
        if (!$account) {
            // Session expirée pendant la réponse : revenir à l'annonce scannée après la connexion.
            if ($page === 'residus-scan' && is_string($_GET['id'] ?? null) && ctype_digit($_GET['id'])) {
                $_SESSION['residu_scan_retour'] = (int) $_GET['id'];
            }
            redirectPage('connexion');
        }
        if (empty($_SESSION['lang']) && !empty($account['preferred_lang'])) {
            setAppLanguage((string) $account['preferred_lang']);
        }
        if ($page !== 'deconnexion' && $page !== 'avatar' && $page !== 'boutique-media' && $page !== 'elevage-media' && $page !== 'notifications' && $page !== 'support') {
            $roles = $zone === 'back' ? ['admin'] : ['agriculteur', 'user'];
            if (!in_array($account['role'], $roles, true)) {
                if ($method === 'GET' && !isset($_GET['format'])
                    && str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'text/html')
                    && in_array($page, ['residus','residus-recommandations','residus-scan','admin-annonces','admin-residus-statistiques','admin-residus-impact'], true)) {
                    redirectPage($account['role'] === 'admin' ? 'admin-annonces' : 'residus');
                }
                stopPage(403, 'Votre rôle ne permet pas d’ouvrir cette page.');
            }
        }
    }
    $isBinaryOrData = in_array($page, ['avatar', 'boutique-media', 'elevage-media', 'fiche-media', 'notifications', 'support', 'ai-assistant', 'langue'], true)
        || !empty($_GET['export'])
        || (($_GET['format'] ?? '') === 'json');
    if (currentLang() === 'en' && !$isBinaryOrData) {
        ob_start('ag_translate_output_buffer');
    }
    (new $controllerClass())->render($zone, $file, $title, $page);
} catch (RuntimeException $error) {
    error_log('AgriGreen: ' . get_class($error) . ' [' . $error->getCode() . '] ' . $error->getMessage());
    stopPage(503, 'Service indisponible. Vérifiez la connexion à la base et les migrations.');
}
