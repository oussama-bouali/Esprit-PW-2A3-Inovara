<?php
declare(strict_types=1);

/**
 * Handles both:
 * - JSON API for the farmer floating support widget (`page=support`)
 * - Back Office support inbox (`page=admin-support`)
 */
final class SupportController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        if ($page === 'admin-support') {
            $this->renderAdminInbox($title, $page);
            return;
        }
        $this->handleFarmerApi();
    }

    private function handleFarmerApi(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId < 1) {
            http_response_code(401);
            echo json_encode(['error' => 'Authentification requise.']);
            return;
        }

        try {
            $model = new SupportModel(database());
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
                if (!is_string($token) || !hash_equals((string) ($_SESSION['csrf'] ?? ''), $token)) {
                    http_response_code(403);
                    echo json_encode(['error' => 'Session expirée. Rechargez la page.']);
                    return;
                }
                $action = trim((string) ($_POST['action'] ?? 'send'));
                if ($action === 'send') {
                    $subject = trim((string) ($_POST['subject'] ?? ''));
                    $message = trim((string) ($_POST['message'] ?? ''));
                    if ($message === '') {
                        http_response_code(422);
                        echo json_encode(['error' => 'Veuillez écrire votre question avant d’envoyer.']);
                        return;
                    }
                    $model->sendFromUser($userId, $message, $subject);
                } elseif ($action === 'mark_read') {
                    $model->markAdminRepliesReadByUser($userId);
                } else {
                    http_response_code(422);
                    echo json_encode(['error' => 'Action inconnue.']);
                    return;
                }
            } elseif (isset($_GET['mark_read']) && $_GET['mark_read'] === '1') {
                $model->markAdminRepliesReadByUser($userId);
            }

            echo json_encode([
                'messages' => $model->threadForUser($userId),
                'unread' => $model->unreadCountForUser($userId),
            ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (Throwable $error) {
            error_log('Support API error: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Support temporairement indisponible.']);
        }
    }

    private function renderAdminInbox(string $title, string $page): void
    {
        $model = new SupportModel(database());
        $adminId = (int) ($_SESSION['user_id'] ?? 0);
        $notice = '';
        $error = '';
        $selectedUserId = isset($_GET['user']) ? (int) $_GET['user'] : 0;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $token = (string) ($_POST['csrf'] ?? '');
            if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), $token)) {
                $error = 'Formulaire expiré. Veuillez réessayer.';
            } else {
                $action = (string) ($_POST['action'] ?? '');
                $targetUserId = (int) ($_POST['user_id'] ?? 0);
                if ($action === 'reply' && $targetUserId > 0) {
                    $replyText = trim((string) ($_POST['message'] ?? ''));
                    if ($replyText === '') {
                        $error = 'Veuillez saisir une réponse avant d’envoyer.';
                    } else {
                        $model->sendFromAdmin($targetUserId, $adminId, $replyText);
                        $notice = 'Votre réponse a été envoyée à l’agriculteur et notifiée sur sa cloche.';
                        $selectedUserId = $targetUserId;
                    }
                }
            }
        }

        $threads = $model->listThreadsForAdmin();
        if ($selectedUserId < 1 && !empty($threads)) {
            $selectedUserId = (int) $threads[0]['user_id'];
        }
        $activeThread = null;
        $messages = [];
        if ($selectedUserId > 0) {
            $model->markUserMessagesReadByAdmin($selectedUserId);
            $threads = $model->listThreadsForAdmin();
            foreach ($threads as $t) {
                if ((int) $t['user_id'] === $selectedUserId) {
                    $activeThread = $t;
                    break;
                }
            }
            $messages = $model->threadForUser($selectedUserId, 120);
        }

        $this->view('back', 'admin-support', $title, $page, [
            'threads' => $threads,
            'activeThread' => $activeThread,
            'selectedUserId' => $selectedUserId,
            'messages' => $messages,
            'notice' => $notice,
            'error' => $error,
        ]);
    }
}
