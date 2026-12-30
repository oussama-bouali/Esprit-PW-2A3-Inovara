<?php
declare(strict_types=1);

/**
 * Contrôleur Centre d'Intelligence Agronomique & Laboratoire de Diagnostic Visuel IA.
 */
final class IntelligenceController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $isAdminPage = ($zone === 'back');
        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        if ($isAdminPage && ($account['role'] ?? '') !== 'admin') {
            stopPage(403, 'Votre rôle ne permet pas d’ouvrir cette page.');
        }
        $userId = (int) $account['id'];
        $isAdmin = $isAdminPage || (($account['role'] ?? '') === 'admin');

        $service = new FarmIntelligenceService(database());
        $intel = $service->compute($userId, $isAdminPage);

        $context = [
            'page' => $page,
            'title' => $title,
            'error' => '',
            'notice' => '',
            'data' => [
                'intel' => $intel,
                'is_admin' => $isAdminPage,
                'account' => $account,
            ],
        ];

        $layout = $isAdminPage ? '/../Views/back/layout.php' : '/../Views/front/layout.php';
        require __DIR__ . $layout;
    }
}
