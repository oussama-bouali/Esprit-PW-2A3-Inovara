<?php
declare(strict_types=1);

/**
 * Modèle Forum d'Entraide Agricole (FO & BO) :
 * - Questions / sujets publiés par les agriculteurs + réponses communautaires
 * - Meilleure réponse / résolution de sujet par l'auteur
 * - Filtrage (recherche, catégorie, statut, tri) et masquage automatique des auteurs bannis en FO
 * - Modération Admin (suppression sujet/réponse, bannissement / suppression d'utilisateur)
 * - Notifications sur la cloche lorsqu'un agriculteur répond à votre question
 */
final class ForumModel
{
    public const CATEGORIES = [
        'Cultures & Sols',
        'Élevage & Santé animale',
        'Irrigation & Eau',
        'Maladies & Traitements',
        'Matériel & Équipements',
        'Conseils généraux',
    ];

    public const STATUTS = ['Ouvert', 'Résolu'];

    public function __construct(private PDO $db) {}

    public function listTopics(array $filters = [], bool $adminView = false): array
    {
        $where = [];
        $params = [];

        if (!$adminView) {
            $where[] = 'COALESCE(u.is_banned, 0) = 0';
        }
        if (($filters['categorie'] ?? '') !== '' && in_array($filters['categorie'], self::CATEGORIES, true)) {
            $where[] = 's.categorie = ?';
            $params[] = $filters['categorie'];
        }
        if (($filters['statut'] ?? '') !== '' && in_array($filters['statut'], self::STATUTS, true)) {
            $where[] = 's.statut = ?';
            $params[] = $filters['statut'];
        }
        if (($filters['q'] ?? '') !== '') {
            $like = '%' . $filters['q'] . '%';
            $where[] = '(s.titre LIKE ? OR s.contenu LIKE ? OR u.username LIKE ?)';
            array_push($params, $like, $like, $like);
        }

        $orderBy = match ($filters['sort'] ?? 'newest') {
            'active' => 'nb_reponses DESC, s.created_at DESC, s.id DESC',
            'unanswered' => 'nb_reponses ASC, s.created_at DESC, s.id DESC',
            default => 's.created_at DESC, s.id DESC',
        };

        $replyFilter = $adminView ? '' : ' AND COALESCE(ru.is_banned, 0) = 0';
        $sql = "SELECT s.id, s.user_id, s.titre, s.categorie, s.contenu, s.statut, s.best_reply_id, s.views, s.created_at,
                       u.username AS auteur, u.email AS auteur_email, COALESCE(u.is_banned, 0) AS auteur_banni,
                       (SELECT COUNT(*) FROM forum_reponses r INNER JOIN users ru ON ru.id = r.user_id WHERE r.sujet_id = s.id $replyFilter) AS nb_reponses
                FROM forum_sujets s
                INNER JOIN users u ON u.id = s.user_id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY ' . $orderBy;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $topics = $stmt->fetchAll();

        if (!$topics) {
            return [];
        }

        $ids = array_map(static fn(array $r): int => (int) $r['id'], $topics);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rSql = "SELECT r.id, r.sujet_id, r.user_id, r.contenu, r.created_at,
                        u.username AS auteur, u.email AS auteur_email, u.role AS auteur_role,
                        COALESCE(u.is_banned, 0) AS auteur_banni
                 FROM forum_reponses r
                 INNER JOIN users u ON u.id = r.user_id
                 WHERE r.sujet_id IN ($in)" . ($adminView ? '' : ' AND COALESCE(u.is_banned, 0) = 0')
              . ' ORDER BY r.created_at ASC, r.id ASC';
        $rStmt = $this->db->prepare($rSql);
        $rStmt->execute($ids);
        $byTopic = [];
        foreach ($rStmt->fetchAll() as $rep) {
            $byTopic[(int) $rep['sujet_id']][] = $rep;
        }
        foreach ($topics as &$t) {
            $t['reponses'] = $byTopic[(int) $t['id']] ?? [];
        }
        unset($t);

        return $topics;
    }

    public function findTopic(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, u.username AS auteur, COALESCE(u.is_banned, 0) AS auteur_banni
             FROM forum_sujets s
             INNER JOIN users u ON u.id = s.user_id
             WHERE s.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function createTopic(int $userId, string $titre, string $categorie, string $contenu): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO forum_sujets (user_id, titre, categorie, contenu, statut) VALUES (?, ?, ?, ?, 'Ouvert')"
        );
        $stmt->execute([$userId, $titre, $categorie, $contenu]);
        return (int) $this->db->lastInsertId();
    }

    public function deleteTopic(int $topicId, ?int $ownerId = null): ?array
    {
        $existing = $this->findTopic($topicId);
        if (!$existing) {
            throw new DomainException('Question introuvable.');
        }
        if ($ownerId !== null && (int) $existing['user_id'] !== $ownerId) {
            throw new DomainException('Vous ne pouvez supprimer que vos propres questions.');
        }
        $this->db->prepare('DELETE FROM forum_sujets WHERE id = ?')->execute([$topicId]);
        return $existing;
    }

    public function createReply(int $userId, int $topicId, string $contenu): int
    {
        $topic = $this->findTopic($topicId);
        if (!$topic || !empty($topic['auteur_banni'])) {
            throw new DomainException('Sujet introuvable ou indisponible.');
        }
        $notifiedRead = ((int) $topic['user_id'] === $userId) ? 1 : 0;
        $stmt = $this->db->prepare(
            'INSERT INTO forum_reponses (sujet_id, user_id, contenu, author_notified_read) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$topicId, $userId, $contenu, $notifiedRead]);
        return (int) $this->db->lastInsertId();
    }

    public function deleteReply(int $replyId, ?int $ownerId = null): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.username AS auteur FROM forum_reponses r INNER JOIN users u ON u.id = r.user_id WHERE r.id = ?'
        );
        $stmt->execute([$replyId]);
        $existing = $stmt->fetch() ?: null;
        if (!$existing) {
            throw new DomainException('Réponse introuvable.');
        }
        if ($ownerId !== null && (int) $existing['user_id'] !== $ownerId) {
            throw new DomainException('Vous ne pouvez supprimer que vos propres réponses.');
        }
        $this->db->prepare('UPDATE forum_sujets SET best_reply_id = NULL WHERE best_reply_id = ?')->execute([$replyId]);
        $this->db->prepare('DELETE FROM forum_reponses WHERE id = ?')->execute([$replyId]);
        return $existing;
    }

    public function markBestReply(int $actorId, int $topicId, int $replyId): void
    {
        $topic = $this->findTopic($topicId);
        if (!$topic || (int) $topic['user_id'] !== $actorId) {
            throw new DomainException('Seul l’auteur de la question peut valider une meilleure réponse.');
        }
        $chk = $this->db->prepare('SELECT 1 FROM forum_reponses WHERE id = ? AND sujet_id = ?');
        $chk->execute([$replyId, $topicId]);
        if (!$chk->fetchColumn()) {
            throw new DomainException('Réponse introuvable sur ce sujet.');
        }
        $this->db->prepare("UPDATE forum_sujets SET best_reply_id = ?, statut = 'Résolu' WHERE id = ?")
            ->execute([$replyId, $topicId]);
    }

    /** Aperçus anonymisés récents pour l'Accueil public (suspense avant connexion) et le Tableau de bord agriculteur. */
    public function recentHighlights(int $limit = 3): array
    {
        $limit = max(1, min(6, $limit));
        return $this->db->query(
            "SELECT s.id, s.titre, s.categorie, s.statut, s.created_at, u.username AS auteur,
                    (SELECT COUNT(*) FROM forum_reponses r INNER JOIN users ru ON ru.id = r.user_id WHERE r.sujet_id = s.id AND COALESCE(ru.is_banned, 0) = 0) AS nb_reponses
             FROM forum_sujets s
             INNER JOIN users u ON u.id = s.user_id
             WHERE COALESCE(u.is_banned, 0) = 0
             ORDER BY s.created_at DESC, s.id DESC
             LIMIT $limit"
        )->fetchAll();
    }

    /** Notifications de réponses sur la cloche pour l'auteur d'une question. */
    public function replyNotifications(int $userId, bool $isEn = false): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.id, r.sujet_id, r.contenu, r.author_notified_read, r.created_at,
                    s.titre AS sujet_titre, u.username AS repondeur
             FROM forum_reponses r
             INNER JOIN forum_sujets s ON s.id = r.sujet_id
             INNER JOIN users u ON u.id = r.user_id
             WHERE s.user_id = ? AND r.user_id <> ? AND COALESCE(u.is_banned, 0) = 0
             ORDER BY r.author_notified_read ASC, r.created_at DESC, r.id DESC
             LIMIT 10"
        );
        $stmt->execute([$userId, $userId]);
        $items = [];
        $unread = 0;
        foreach ($stmt->fetchAll() as $row) {
            $isRead = (int) ($row['author_notified_read'] ?? 0);
            if ($isRead === 0) {
                $unread++;
            }
            $snippet = trim((string) $row['contenu']);
            if (mb_strlen($snippet, 'UTF-8') > 90) {
                $snippet = mb_substr($snippet, 0, 87, 'UTF-8') . '…';
            }
            $items[] = [
                'id' => 'frm-rep-' . (int) $row['id'],
                'source' => 'forum_reply',
                'type' => 'forum_reply',
                'title' => ($isEn ? 'New reply on: ' : 'Nouvelle réponse : ') . $row['sujet_titre'],
                'message' => $row['repondeur'] . ' : « ' . $snippet . ' »',
                'is_read' => $isRead,
                'url' => route('forum') . '#sujet-' . (int) $row['sujet_id'],
                'created_at' => (string) $row['created_at'],
            ];
        }
        return ['items' => $items, 'unread' => $unread];
    }

    public function markReplyNotificationRead(int $topicOwnerId, int $replyId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE forum_reponses r
             INNER JOIN forum_sujets s ON s.id = r.sujet_id
             SET r.author_notified_read = 1
             WHERE r.id = ? AND s.user_id = ?'
        );
        $stmt->execute([$replyId, $topicOwnerId]);
        return $stmt->rowCount() > 0;
    }

    public function markAllReplyNotificationsRead(int $topicOwnerId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE forum_reponses r
             INNER JOIN forum_sujets s ON s.id = r.sujet_id
             SET r.author_notified_read = 1
             WHERE s.user_id = ? AND r.author_notified_read = 0'
        );
        $stmt->execute([$topicOwnerId]);
    }

    public function kpis(?int $userId = null): array
    {
        $whereS = $userId !== null ? ' WHERE s.user_id = ?' : '';
        $params = $userId !== null ? [$userId] : [];
        $stmtS = $this->db->prepare(
            "SELECT COUNT(*) AS total_topics,
                    SUM(CASE WHEN s.statut = 'Résolu' THEN 1 ELSE 0 END) AS resolved_topics,
                    SUM(CASE WHEN s.statut = 'Ouvert' THEN 1 ELSE 0 END) AS open_topics
             FROM forum_sujets s $whereS"
        );
        $stmtS->execute($params);
        $s = $stmtS->fetch() ?: [];

        $whereR = $userId !== null ? ' WHERE r.user_id = ?' : '';
        $stmtR = $this->db->prepare("SELECT COUNT(*) FROM forum_reponses r $whereR");
        $stmtR->execute($params);
        $totalReplies = (int) $stmtR->fetchColumn();

        $stmtCat = $this->db->prepare(
            "SELECT s.categorie, COUNT(*) AS cnt
             FROM forum_sujets s $whereS
             GROUP BY s.categorie ORDER BY cnt DESC"
        );
        $stmtCat->execute($params);

        $bannedCnt = (int) $this->db->query('SELECT COUNT(*) FROM users WHERE COALESCE(is_banned, 0) = 1')->fetchColumn();

        return [
            'total_topics' => (int) ($s['total_topics'] ?? 0),
            'resolved_topics' => (int) ($s['resolved_topics'] ?? 0),
            'open_topics' => (int) ($s['open_topics'] ?? 0),
            'total_replies' => $totalReplies,
            'by_category' => $stmtCat->fetchAll(),
            'banned_users' => $bannedCnt,
        ];
    }
}
