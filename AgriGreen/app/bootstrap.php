<?php
declare(strict_types=1);
require_once __DIR__ . '/Support/mbstring-polyfill.php';
require_once __DIR__ . '/Validation/InputValidator.php';
require_once __DIR__ . '/Validation/ArticleImage.php';
require_once __DIR__ . '/Validation/ParcelleInput.php';
require_once __DIR__ . '/Validation/AreaRules.php';
require_once __DIR__ . '/Validation/IrrigationRules.php';
require_once __DIR__ . '/Validation/BudgetRules.php';
require_once __DIR__ . '/Validation/EquipementRules.php';
require_once __DIR__ . '/Services/EquipmentHealthScore.php';
require_once __DIR__ . '/Services/FarmIntelligenceService.php';
require_once __DIR__ . '/Services/FarmTimeMachineService.php';
require_once __DIR__ . '/Models/DemoData.php';
require_once __DIR__ . '/Controllers/BaseController.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/Models/UserModel.php';
require_once __DIR__ . '/Models/TeamModuleView.php';
require_once __DIR__ . '/Models/ArticleModel.php';
require_once __DIR__ . '/Models/AdminModuleModel.php';
require_once __DIR__ . '/Models/AdminParcelleModel.php';
require_once __DIR__ . '/Models/AdminSuiviModel.php';
require_once __DIR__ . '/Models/IrrigationModel.php';
require_once __DIR__ . '/Models/BudgetModel.php';
require_once __DIR__ . '/Models/NotificationModel.php';
require_once __DIR__ . '/Models/IrrigationExcelExporter.php';
require_once __DIR__ . '/Models/AgriDocumentExporter.php';
require_once __DIR__ . '/Models/AgriExcelExporter.php';
require_once __DIR__ . '/Models/ModuleExportService.php';
require_once __DIR__ . '/Models/EquipementModel.php';
require_once __DIR__ . '/Models/BoutiqueModel.php';
require_once __DIR__ . '/Models/ElevageModel.php';
require_once __DIR__ . '/Models/ForumModel.php';
require_once __DIR__ . '/Models/SupportModel.php';
require_once __DIR__ . '/Models/AgriPlaceModel.php';
require_once __DIR__ . '/Models/AuditLogModel.php';
require_once __DIR__ . '/Models/ReportCertificateModel.php';
require_once __DIR__ . '/Controllers/TeamModuleController.php';
foreach (['User','Account','Settings','Home','Parcelle','Irrigation','Residu','ResidusAdvanced','Conseil','Equipement','Depense','Boutique','Elevage','Forum','Support','AiAssistant','Carte','Intelligence','Audit','Admin','AdminParcelle','AdminIrrigation','AdminEquipement','AdminSuivi','AdminBudget','UserBudget','Notification'] as $name) {
    require_once __DIR__ . '/Controllers/' . $name . 'Controller.php';
}
function e(?string $text): string { return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8'); }
function route(string $page): string { return 'index.php?page=' . rawurlencode($page); }
function asset(string $path): string {
    $clean = ltrim($path, '/');
    $abs = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
    $ver = is_file($abs) ? (int) filemtime($abs) : 1;
    return $clean . '?v=' . $ver;
}
