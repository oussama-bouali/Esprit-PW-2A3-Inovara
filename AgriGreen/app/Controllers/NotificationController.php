<?php
declare(strict_types=1);

/** JSON endpoint for the authenticated user's (farmer or admin) notification bell. */
final class NotificationController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        $userId = (int)$_SESSION['user_id'];
        $account = currentAccount();
        $isAdmin = $account !== null && ($account['role'] ?? '') === 'admin';
        $db = database();
        $isEn = function_exists('currentLang') && currentLang() === 'en';
        try {
            $support = new SupportModel($db);

            if ($isAdmin) {
                if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
                    if (!is_string($token) || !hash_equals((string)($_SESSION['csrf'] ?? ''), $token)) {
                        http_response_code(403);
                        echo json_encode(['error' => 'Formulaire expiré. Rechargez la page.']);
                        return;
                    }
                    $action = InputValidator::post('action');
                    if ($action === 'mark_all') {
                        $support->markAllUserMessagesReadByAdmin();
                    } elseif ($action === 'mark_read') {
                        $rawId = trim(InputValidator::post('id'));
                        if (preg_match('/^sup-q-(\d+)$/', $rawId, $m)) {
                            $support->markSingleQuestionReadByAdmin((int)$m[1]);
                        }
                    } else {
                        http_response_code(422);
                        echo json_encode(['error' => 'Action inconnue.']);
                        return;
                    }
                }

                $supNotifs = $support->adminQuestionNotifications($isEn);
                echo json_encode([
                    'items' => $supNotifs['items'],
                    'unread' => (int)$supNotifs['unread'],
                    'ring' => (int)$supNotifs['unread'] > 0,
                    'support_unread' => (int)$supNotifs['unread'],
                    'boutique_unread' => 0,
                ], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
                return;
            }

            $model = new NotificationModel($db);
            $boutique = new BoutiqueModel($db);
            $elevage = new ElevageModel($db);
            $forum = new ForumModel($db);

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
                if (!is_string($token) || !hash_equals((string)($_SESSION['csrf'] ?? ''), $token)) {
                    http_response_code(403);
                    echo json_encode(['error'=>'Formulaire expiré. Rechargez la page.']);
                    return;
                }
                $action = InputValidator::post('action');
                if ($action === 'mark_all') {
                    $model->markAllRead($userId);
                    $boutique->markAllAcceptedNotificationsRead($userId);
                    $elevage->markAllVetRemindersRead($userId);
                    $forum->markAllReplyNotificationsRead($userId);
                    $support->markAdminRepliesReadByUser($userId);
                } elseif ($action === 'mark_read') {
                    $rawId = trim(InputValidator::post('id'));
                    if (preg_match('/^btq-acc-(\d+)$/', $rawId, $m)) {
                        $boutique->markAcceptedNotificationRead($userId, (int)$m[1]);
                    } elseif (preg_match('/^elv-vet-(\d+)$/', $rawId, $m)) {
                        $elevage->markVetReminderRead($userId, (int)$m[1]);
                    } elseif (preg_match('/^frm-rep-(\d+)$/', $rawId, $m)) {
                        $forum->markReplyNotificationRead($userId, (int)$m[1]);
                    } elseif (preg_match('/^sup-rep-(\d+)$/', $rawId, $m)) {
                        $support->markSingleAdminReplyRead($userId, (int)$m[1]);
                    } elseif (preg_match('/^btq-rec-(\d+)$/', $rawId)) {
                        // Les commandes reçues en attente restent actives jusqu'à acceptation ou refus dans la Boutique.
                    } else {
                        $notificationId = InputValidator::integer($rawId, 'Notification');
                        $model->markRead($userId, $notificationId);
                    }
                } else {
                    http_response_code(422);
                    echo json_encode(['error'=>'Action inconnue.']);
                    return;
                }
            } else {
                $model->syncBudgetStatus($userId);
            }

            $btqNotifs = $boutique->orderNotifications($userId, $isEn);
            $elvNotifs = $elevage->vetNotifications($userId, $isEn);
            $frmNotifs = $forum->replyNotifications($userId, $isEn);
            $supNotifs = $support->userReplyNotifications($userId, $isEn);
            $budgetItems = $model->inbox($userId);
            $budgetUnread = $model->unreadCount($userId);

            // Priorité : 1) Commandes reçues en attente, 2) Réponses support, commandes acceptées, rappels vétérinaires & réponses forum non lues, 3) Autres notifications
            $pendingItems = [];
            $acceptedUnreadItems = [];
            $acceptedReadItems = [];
            foreach ($btqNotifs['items'] as $item) {
                if ($item['type'] === 'boutique_pending') {
                    $pendingItems[] = $item;
                } elseif ((int)$item['is_read'] === 0) {
                    $acceptedUnreadItems[] = $item;
                } else {
                    $acceptedReadItems[] = $item;
                }
            }
            foreach (array_merge($supNotifs['items'], $elvNotifs['items'], $frmNotifs['items']) as $xItem) {
                if ((int)$xItem['is_read'] === 0) {
                    $acceptedUnreadItems[] = $xItem;
                } else {
                    $acceptedReadItems[] = $xItem;
                }
            }
            $otherItems = array_merge($acceptedReadItems, $budgetItems);
            usort($otherItems, static fn(array $a, array $b): int => strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? '')));
            $mergedItems = array_slice(array_merge($pendingItems, $acceptedUnreadItems, $otherItems), 0, 20);
            $totalUnread = $budgetUnread + (int)$btqNotifs['unread'] + (int)$elvNotifs['unread'] + (int)$frmNotifs['unread'] + (int)$supNotifs['unread'];

            echo json_encode([
                'items' => $mergedItems,
                'unread' => $totalUnread,
                'ring' => $totalUnread > 0,
                'boutique_unread' => (int)$btqNotifs['unread'],
                'elevage_unread' => (int)$elvNotifs['unread'],
                'forum_unread' => (int)$frmNotifs['unread'],
                'support_unread' => (int)$supNotifs['unread'],
                'pending_received' => (int)$btqNotifs['pending_received'],
                'unread_accepted' => (int)$btqNotifs['unread_accepted'],
            ], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        } catch (Throwable $error) {
            error_log('Notifications endpoint: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['error'=>'Notifications temporairement indisponibles.']);
        }
    }
}
