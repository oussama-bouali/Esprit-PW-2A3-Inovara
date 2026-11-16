<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/routes.php';
$page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'accueil';
if (!isset($routes[$page])) { http_response_code(404); $page = '404'; }
[$zone,$file,$title,$controllerClass] = $routes[$page];
$controller = new $controllerClass();
$controller->render($zone,$file,$title,$page);
