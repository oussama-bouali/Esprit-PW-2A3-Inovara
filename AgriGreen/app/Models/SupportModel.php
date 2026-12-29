<?php
declare(strict_types=1);

/**
 * Direct Farmer <-> Admin support messaging with automatic table provisioning
 * and bell notification feeds for both farmers and administrators.
 */
final class SupportModel
{
    private static bool $ensured = false;

    public function __construct(private PDO $db)
    {
        $this->ensureTable();
    }

    private function ensureTable(): void
    {
        if (self::$ensured) {
            return;
        }
        $this->db->exec("
            CREATE TABLE IF NOT EXISTS support_messages (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                sender_id INT NOT NULL,
                sender_role ENUM('user','admin') NOT NULL DEFAULT 'user',
                subject VARCHAR(160) NOT NULL DEFAULT '',
                message TEXT NOT NULL,
                is_read_by_user TINYINT(1) NOT NULL DEFAULT 0,
                is_read_by_admin TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_support_user_created (user_id, created_at),
                INDEX idx_support_unread_user (user_id, sender_role, is_read_by_user),
                INDEX idx_support_unread_admin (sender_role, is_read_by_admin)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        self::$ensured = true;
    }

    public function sendFromUser(int $userId, string $message, string $subject = ''): int
    {
        $subject = trim(mb_substr($subject, 0, 160));
        $message = trim(mb_substr($message, 0, 2000));
        if ($userId < 1 || $message === '') {
            throw new InvalidArgumentException('Message vide.');
        }
        $stmt = $this->db->prepare(
            'INSERT INTO support_messages (user_id, sender_id, sender_role, subject, message, is_read_by_user, is_read_by_admin)
             VALUES (?, ?, \'user\', ?, ?, 1, 0)'
        );
        $stmt->execute([$userId, $userId, $subject, $message]);
        return (int) $this->db->lastInsertId();
    }

    public function sendFromAdmin(int $userId, int $adminId, string $message): int
    {
        $message = trim(mb_substr($message, 0, 2000));
        if ($userId < 1 || $adminId < 1 || $message === '') {
            throw new InvalidArgumentException('Réponse vide.');
        }
        $stmt = $this->db->prepare(
            'INSERT INTO support_messages (user_id, sender_id, sender_role, subject, message, is_read_by_user, is_read_by_admin)
             VALUES (?, ?, \'admin\', \'\', ?, 0, 1)'
        );
        $stmt->execute([$userId, $adminId, $message]);
        $this->markUserMessagesReadByAdmin($userId);
        return (int) $this->db->lastInsertId();
    }

    public function threadForUser(int $userId, int $limit = 60): array
    {
        $limit = max(1, min(120, $limit));
        $stmt = $this->db->prepare(
            "SELECT m.id, m.user_id, m.sender_id, m.sender_role, m.subject, m.message,
                    m.is_read_by_user, m.is_read_by_admin, m.created_at,
                    u.username AS sender_name
             FROM support_messages m
             LEFT JOIN users u ON u.id = m.sender_id
             WHERE m.user_id = ?
             ORDER BY m.created_at ASC, m.id ASC
             LIMIT $limit"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function unreadCountForUser(int $userId): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM support_messages WHERE user_id = ? AND sender_role = 'admin' AND is_read_by_user = 0"
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function markAdminRepliesReadByUser(int $userId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE support_messages SET is_read_by_user = 1 WHERE user_id = ? AND sender_role = 'admin' AND is_read_by_user = 0"
        );
        $stmt->execute([$userId]);
    }

    public function markSingleAdminReplyRead(int $userId, int $messageId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE support_messages SET is_read_by_user = 1 WHERE id = ? AND user_id = ? AND sender_role = 'admin'"
        );
        $stmt->execute([$messageId, $userId]);
    }

    public function markUserMessagesReadByAdmin(int $userId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE support_messages SET is_read_by_admin = 1 WHERE user_id = ? AND sender_role = 'user' AND is_read_by_admin = 0"
        );
        $stmt->execute([$userId]);
    }

    public function markAllUserMessagesReadByAdmin(): void
    {
        $this->db->exec("UPDATE support_messages SET is_read_by_admin = 1 WHERE sender_role = 'user' AND is_read_by_admin = 0");
    }

    /** List all farmer support threads for the admin inbox. */
    public function listThreadsForAdmin(): array
    {
        $sql = "SELECT m.user_id,
                       COALESCE(u.username, CONCAT('Utilisateur #', m.user_id)) AS username,
                       COALESCE(u.email, '') AS email,
                       COUNT(*) AS total_messages,
                       SUM(CASE WHEN m.sender_role = 'user' AND m.is_read_by_admin = 0 THEN 1 ELSE 0 END) AS unread_count,
                       MAX(m.created_at) AS last_at,
                       (SELECT sm.message FROM support_messages sm WHERE sm.user_id = m.user_id ORDER BY sm.created_at DESC, sm.id DESC LIMIT 1) AS last_message,
                       (SELECT sm.sender_role FROM support_messages sm WHERE sm.user_id = m.user_id ORDER BY sm.created_at DESC, sm.id DESC LIMIT 1) AS last_sender_role
                FROM support_messages m
                LEFT JOIN users u ON u.id = m.user_id
                GROUP BY m.user_id, u.username, u.email
                ORDER BY unread_count DESC, last_at DESC";
        return $this->db->query($sql)->fetchAll();
    }

    /** Notification bell items for a farmer (admin support replies). */
    public function userReplyNotifications(int $userId, bool $isEn = false): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.id, m.message, m.is_read_by_user, m.created_at, COALESCE(u.username, 'Admin') AS admin_name
             FROM support_messages m
             LEFT JOIN users u ON u.id = m.sender_id
             WHERE m.user_id = ? AND m.sender_role = 'admin'
             ORDER BY m.created_at DESC, m.id DESC
             LIMIT 10"
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();

        $items = [];
        $unread = 0;
        foreach ($rows as $row) {
            $isRead = (int) $row['is_read_by_user'];
            if ($isRead === 0) {
                $unread++;
            }
            $items[] = [
                'id' => 'sup-rep-' . (int) $row['id'],
                'type' => 'support_reply',
                'title' => $isEn
                    ? ('Support reply from ' . $row['admin_name'])
                    : ('Réponse du support (' . $row['admin_name'] . ')'),
                'message' => (string) $row['message'],
                'is_read' => $isRead,
                'created_at' => (string) $row['created_at'],
                'url' => '#support-open',
            ];
        }
        return ['items' => $items, 'unread' => $unread];
    }

    /** Notification bell items for administrators (farmer support questions). */
    public function adminQuestionNotifications(bool $isEn = false): array
    {
        $stmt = $this->db->query(
            "SELECT m.id, m.user_id, m.subject, m.message, m.is_read_by_admin, m.created_at,
                    COALESCE(u.username, CONCAT('Agriculteur #', m.user_id)) AS farmer_name
             FROM support_messages m
             LEFT JOIN users u ON u.id = m.user_id
             WHERE m.sender_role = 'user'
             ORDER BY m.is_read_by_admin ASC, m.created_at DESC, m.id DESC
             LIMIT 15"
        );
        $rows = $stmt->fetchAll();

        $items = [];
        $unread = 0;
        foreach ($rows as $row) {
            $isRead = (int) $row['is_read_by_admin'];
            if ($isRead === 0) {
                $unread++;
            }
            $subj = trim((string) ($row['subject'] ?? ''));
            $title = $isEn
                ? ('Question from ' . $row['farmer_name'] . ($subj !== '' ? ' · ' . $subj : ''))
                : ('Question de ' . $row['farmer_name'] . ($subj !== '' ? ' · ' . $subj : ''));
            $items[] = [
                'id' => 'sup-q-' . (int) $row['id'],
                'type' => 'support_question',
                'title' => $title,
                'message' => (string) $row['message'],
                'is_read' => $isRead,
                'created_at' => (string) $row['created_at'],
                'url' => '#support-open-' . (int) $row['user_id'],
                'support_user_id' => (int) $row['user_id'],
            ];
        }
        return ['items' => $items, 'unread' => $unread];
    }

    public function unreadCountForAdmin(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM support_messages WHERE sender_role = 'user' AND is_read_by_admin = 0"
        )->fetchColumn();
    }

    public function markSingleQuestionReadByAdmin(int $messageId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE support_messages SET is_read_by_admin = 1 WHERE id = ? AND sender_role = 'user'"
        );
        $stmt->execute([$messageId]);
    }
}
