<?php
declare(strict_types=1);
// Configuration sécurisée de session : doit précéder session_start().
ini_set('session.use_strict_mode','1');
ini_set('session.cookie_httponly','1');
ini_set('session.cookie_samesite','Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure','1');
session_start();
if (isset($_SESSION['last_activity']) && time()-(int)$_SESSION['last_activity']>1800) { $_SESSION=[]; session_destroy(); session_start(); }
$_SESSION['last_activity']=time();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self' https: data:; style-src 'self' 'unsafe-inline' https:; script-src 'self' 'unsafe-inline' https:");
require_once __DIR__ . '/Config/database.php';
require_once __DIR__ . '/Models/DemoData.php';
require_once __DIR__ . '/Models/UserModel.php';
require_once __DIR__ . '/Controllers/BaseController.php';
require_once __DIR__ . '/Controllers/AuthController.php';
require_once __DIR__ . '/Controllers/UserController.php';
foreach (['Home','Parcelle','Irrigation','Residu','Conseil','Equipement','Depense','Admin'] as $name) require_once __DIR__ . '/Controllers/' . $name . 'Controller.php';
function e(?string $text): string { return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8'); }
function route(string $page): string { return 'index.php?page=' . rawurlencode($page); }
