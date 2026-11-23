<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/routes.php';
$page = isset($_GET['page']) && is_string($_GET['page']) ? $_GET['page'] : 'accueil';
if (in_array($page,['login','register','logout'],true)) {
    if ($page==='logout') { AuthController::requireLogin(); if ($_SERVER['REQUEST_METHOD']!=='POST' || !AuthController::verifyCsrf()) { http_response_code(400); exit('Requête invalide.'); } (new AuthController())->logout(); }
    if (AuthController::check() && in_array($page,['login','register'],true)) { header('Location: '.(AuthController::role()==='admin'?'index.php?page=admin':'index.php?page=agriculteur')); exit; }
    $errors=[];
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $auth = new AuthController();
        $errors = $page==='login' ? $auth->login($_POST) : $auth->register($_POST);
    }
    $csrf=AuthController::csrf(); $title=$page==='login'?'Connexion':'Créer un compte';
    require __DIR__.'/app/Views/auth/'.$page.'.php'; exit;
}
if (!isset($routes[$page])) { http_response_code(404); $page='404'; }
[$zone,$file,$title,$controllerClass,$access] = $routes[$page];
if ($access==='admin') AuthController::requireRole('admin');
elseif ($access==='agriculteur') AuthController::requireRole('agriculteur','admin');
if ($page==='admin-users') { (new UserController())->handle(); exit; }
$controller = new $controllerClass();
$controller->render($zone,$file,$title,$page);
