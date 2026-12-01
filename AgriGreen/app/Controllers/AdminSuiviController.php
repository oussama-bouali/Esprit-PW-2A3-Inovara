<?php
declare(strict_types=1);
/** BO : tableaux de suivi des CRUD FO, sans élargir les permissions des agriculteurs. */
final class AdminSuiviController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $context = ['page'=>$page,'title'=>$title,'data'=>['modules'=>(new AdminSuiviModel(database()))->all()]];
        require __DIR__ . '/../Views/back/layout.php';
    }
}
