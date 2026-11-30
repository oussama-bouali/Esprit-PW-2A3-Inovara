<?php
declare(strict_types=1);
require_once __DIR__ . '/Validation/InputValidator.php';
require_once __DIR__ . '/Models/DemoData.php';
require_once __DIR__ . '/Controllers/BaseController.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/Models/UserModel.php';
require_once __DIR__ . '/Models/TeamModuleView.php';
require_once __DIR__ . '/Models/ArticleModel.php';
require_once __DIR__ . '/Models/AdminModuleModel.php';
require_once __DIR__ . '/Controllers/TeamModuleController.php';
foreach (['User','Account','Home','Parcelle','Irrigation','Residu','Conseil','Equipement','Depense','Admin'] as $name) {
    require_once __DIR__ . '/Controllers/' . $name . 'Controller.php';
}
function e(?string $text): string { return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8'); }
function route(string $page): string { return 'index.php?page=' . rawurlencode($page); }
