<?php
declare(strict_types=1);

class HomeController extends BaseController
{
    protected function data(string $page): array
    {
        $data = parent::data($page);
        if ($page === 'agriculteur') {
            $farm = new ParcelleModel(database());
            foreach (['parcelles', 'cultures'] as $table) {
                $data[$table] = $farm->list($table, (int) $_SESSION['user_id'], false);
            }
        }
        return $data;
    }
}
