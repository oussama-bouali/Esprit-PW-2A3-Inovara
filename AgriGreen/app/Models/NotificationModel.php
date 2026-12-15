<?php
declare(strict_types=1);

/** Private in-app notifications and idempotent budget threshold transition handling. */
final class NotificationModel
{
    public function __construct(private PDO $db) {}

    /** Reconcile a user's actual month status against the last notified status. */
    public function syncBudgetStatus(int $userId, ?int $year = null, ?int $month = null): void
    {
        $today = new DateTimeImmutable('today');
        $year ??= (int)$today->format('Y');
        $month ??= (int)$today->format('n');
        if ($userId < 1 || $month < 1 || $month > 12) return;

        $started = !$this->db->inTransaction();
        if ($started) $this->db->beginTransaction();
        try {
            $insert = $this->db->prepare('INSERT IGNORE INTO budget_notification_states (user_id,budget_year,budget_month) VALUES (?,?,?)');
            $insert->execute([$userId,$year,$month]);
            $stateQuery = $this->db->prepare('SELECT current_level,warning_cycle,critical_cycle,exceeded_cycle
                FROM budget_notification_states WHERE user_id=? AND budget_year=? AND budget_month=? FOR UPDATE');
            $stateQuery->execute([$userId,$year,$month]);
            $state = $stateQuery->fetch();
            if (!$state) throw new RuntimeException('Notification state could not be locked.');

            // Reuse the existing budget aggregation and threshold business rules.
            $budgetModel = new BudgetModel($this->db);
            $budget = $budgetModel->findForUser($year,$month,$userId);
            $spent = $budgetModel->monthTotalForUser($year,$month,$userId)['total'];
            $status = BudgetRules::evaluate($spent,$budget['montant'] ?? null);
            $rank = ['none'=>0,'normal'=>0,'warning'=>1,'critical'=>2,'exceeded'=>3];
            $oldRank = $rank[$state['current_level']] ?? 0;
            $newRank = $rank[$status['level']] ?? 0;
            $rules = [
                ['level'=>1,'type'=>'warning','cycle'=>'warning_cycle','title'=>'Budget à 70 %',
                    'message'=>'Vous avez consommé au moins 70 % de votre budget de ' . BudgetRules::MONTHS[$month] . ' ' . $year . '.'],
                ['level'=>2,'type'=>'critical','cycle'=>'critical_cycle','title'=>'Budget à 90 %',
                    'message'=>'Attention : vous avez consommé au moins 90 % de votre budget de ' . BudgetRules::MONTHS[$month] . ' ' . $year . '.'],
                ['level'=>3,'type'=>'exceeded','cycle'=>'exceeded_cycle','title'=>'Budget dépassé',
                    'message'=>'Vos dépenses dépassent le budget de ' . BudgetRules::MONTHS[$month] . ' ' . $year . '.'],
            ];
            foreach ($rules as $rule) {
                if ($oldRank < $rule['level'] && $newRank >= $rule['level']) {
                    $cycle = (int)$state[$rule['cycle']] + 1;
                    $save = $this->db->prepare('UPDATE budget_notification_states SET ' . $rule['cycle'] . '=?
                        WHERE user_id=? AND budget_year=? AND budget_month=?');
                    $save->execute([$cycle,$userId,$year,$month]);
                    $notify = $this->db->prepare('INSERT INTO notifications
                        (user_id,title,message,type,is_read,budget_year,budget_month,cycle) VALUES (?,?,?,?,0,?,?,?)');
                    $notify->execute([$userId,$rule['title'],$rule['message'],$rule['type'],$year,$month,$cycle]);
                    $state[$rule['cycle']] = $cycle;
                }
            }
            $saveLevel = $this->db->prepare('UPDATE budget_notification_states SET current_level=?
                WHERE user_id=? AND budget_year=? AND budget_month=?');
            $saveLevel->execute([$status['level'],$userId,$year,$month]);
            if ($started) $this->db->commit();
        } catch (Throwable $error) {
            if ($started && $this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function inbox(int $userId, int $limit = 12): array
    {
        $limit = max(1,min(30,$limit));
        $q = $this->db->prepare(
            'SELECT n.id, COALESCE(n.title,n.titre) AS title, n.message, n.type,
                    CASE WHEN n.user_id IS NULL THEN (n.is_read=1 OR r.notification_id IS NOT NULL) ELSE n.is_read END AS is_read,
                    n.created_at
             FROM notifications n
             LEFT JOIN notification_reads r ON r.notification_id=n.id AND r.user_id=?
             WHERE n.user_id=? OR n.user_id IS NULL
             ORDER BY n.created_at DESC,n.id DESC LIMIT ' . $limit
        );
        $q->execute([$userId, $userId]);
        return $q->fetchAll();
    }

    public function unreadCount(int $userId): int
    {
        $q = $this->db->prepare(
            'SELECT COUNT(*) FROM notifications n
             LEFT JOIN notification_reads r ON r.notification_id=n.id AND r.user_id=?
             WHERE (n.user_id=? AND n.is_read=0) OR (n.user_id IS NULL AND n.is_read=0 AND r.notification_id IS NULL)'
        );
        $q->execute([$userId, $userId]);
        return (int)$q->fetchColumn();
    }

    public function markRead(int $userId, int $notificationId): bool
    {
        $q = $this->db->prepare('SELECT user_id FROM notifications WHERE id=?');
        $q->execute([$notificationId]);
        $recipient = $q->fetchColumn();
        if ($recipient === false || ($recipient !== null && (int) $recipient !== $userId)) {
            return false;
        }
        if ($recipient === null) {
            $read = $this->db->prepare(
                'INSERT IGNORE INTO notification_reads (user_id, notification_id) VALUES (?, ?)'
            );
            $read->execute([$userId, $notificationId]);
            return true;
        }
        $update = $this->db->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?');
        $update->execute([$notificationId, $userId]);
        return $update->rowCount() > 0;
    }

    public function markAllRead(int $userId): void
    {
        $started = !$this->db->inTransaction();
        if ($started) {
            $this->db->beginTransaction();
        }
        try {
            $q = $this->db->prepare('UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0');
            $q->execute([$userId]);
            $global = $this->db->prepare(
                'INSERT IGNORE INTO notification_reads (user_id, notification_id)
                 SELECT ?, id FROM notifications WHERE user_id IS NULL AND is_read=0'
            );
            $global->execute([$userId]);
            if ($started) {
                $this->db->commit();
            }
        } catch (Throwable $error) {
            if ($started && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }
}
