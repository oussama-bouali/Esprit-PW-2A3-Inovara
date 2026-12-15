<?php
declare(strict_types=1);

final class UserController
{
    public function __construct(private PDO $db) {}

    public function byEmail(string $email): ?array
    {
        $query = $this->db->prepare(
            "SELECT id, username AS name, email, password AS password_hash, role, session_version,
                    COALESCE(preferred_lang, 'fr') AS preferred_lang,
                    (avatar_type IS NOT NULL) AS has_avatar,
                    COALESCE(is_banned, 0) AS is_banned, ban_reason, banned_at
             FROM users WHERE email = ?"
        );
        $query->execute([$email]);
        return $query->fetch() ?: null;
    }

    public function byId(int $id): ?array
    {
        $query = $this->db->prepare(
            "SELECT id, username AS name, email, role, session_version,
                    COALESCE(preferred_lang, 'fr') AS preferred_lang,
                    (avatar_type IS NOT NULL) AS has_avatar,
                    COALESCE(is_banned, 0) AS is_banned, ban_reason, banned_at
             FROM users WHERE id = ?"
        );
        $query->execute([$id]);
        return $query->fetch() ?: null;
    }

    public function all(): array
    {
        return $this->db->query(
            "SELECT id, username AS name, email, role, COALESCE(preferred_lang, 'fr') AS preferred_lang,
                    (avatar_type IS NOT NULL) AS has_avatar,
                    COALESCE(is_banned, 0) AS is_banned, ban_reason, banned_at
             FROM users ORDER BY name, id"
        )->fetchAll();
    }

    public function create(UserModel $user): void
    {
        $query = $this->db->prepare('INSERT INTO users (username, email, role, password) VALUES (?, ?, ?, ?)');
        $query->execute([$user->name, $user->email, $user->role, password_hash($user->password, PASSWORD_DEFAULT)]);
    }

    /** Met à jour le nom et l'e-mail de l'utilisateur connecté. */
    public function updateProfile(int $id, string $name, string $email): void
    {
        $stmt = $this->db->prepare('UPDATE users SET username = ?, email = ? WHERE id = ?');
        $stmt->execute([$name, $email, $id]);
    }

    /** Vérifie le mot de passe actuel, met à jour le mot de passe et retourne la nouvelle session_version. */
    public function updatePassword(int $id, string $currentPassword, string $newPassword): int
    {
        $stmt = $this->db->prepare('SELECT password, session_version FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || $currentPassword === '' || strlen($currentPassword) > 72 || !password_verify($currentPassword, (string) $row['password'])) {
            throw new DomainException('Le mot de passe actuel est incorrect.');
        }
        $nextVersion = (int) $row['session_version'] + 1;
        $upd = $this->db->prepare('UPDATE users SET password = ?, session_version = ? WHERE id = ?');
        $upd->execute([password_hash($newPassword, PASSWORD_DEFAULT), $nextVersion, $id]);
        return $nextVersion;
    }

    /** Lit l'avatar binaire de l'utilisateur connecté. */
    public function avatar(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT avatar_type AS mime, avatar AS bytes FROM users WHERE id = ? AND avatar_type IS NOT NULL');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Enregistre ou supprime la photo de profil en respectant la limite max_allowed_packet de MySQL. */
    public function updateAvatar(int $id, ?array $image): void
    {
        if ($image !== null) {
            $maxPacket = 0;
            try {
                $row = $this->db->query("SHOW VARIABLES LIKE 'max_allowed_packet'")->fetch();
                $maxPacket = isset($row['Value']) ? (int) $row['Value'] : 0;
            } catch (Throwable) {
                $maxPacket = 0;
            }
            $safeLimit = $maxPacket > 131072 ? ($maxPacket - 65536) : $maxPacket;
            if ($safeLimit > 0 && strlen($image['bytes']) > $safeLimit) {
                $kb = (int) floor($safeLimit / 1024);
                throw new DomainException('La photo est trop lourde pour le serveur MySQL (' . $kb . ' Ko max).');
            }
        }
        $stmt = $this->db->prepare('UPDATE users SET avatar_type = ?, avatar = ? WHERE id = ?');
        $stmt->bindValue(1, $image['mime'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(2, $image['bytes'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
        $stmt->bindValue(3, $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    /** Met à jour la langue préférée ('fr' ou 'en') de l'utilisateur. */
    public function updateLanguage(int $id, string $lang): void
    {
        $lang = InputValidator::choice($lang, ['fr', 'en'], 'Langue');
        $stmt = $this->db->prepare('UPDATE users SET preferred_lang = ? WHERE id = ?');
        $stmt->execute([$lang, $id]);
    }

    /** Bannit un utilisateur non-admin et révoque immédiatement sa session active. */
    public function banUser(int $adminId, int $targetId, string $reason = ''): void
    {
        if ($targetId === $adminId) {
            throw new DomainException('Vous ne pouvez pas bannir votre propre compte administrateur.');
        }
        $target = $this->byId($targetId);
        if (!$target) {
            throw new DomainException('Compte utilisateur introuvable.');
        }
        if (($target['role'] ?? '') === 'admin') {
            throw new DomainException('Impossible de bannir un compte administrateur.');
        }
        $cleanReason = trim(mb_substr($reason, 0, 250, 'UTF-8'));
        if ($cleanReason === '') {
            $cleanReason = 'Non-respect du règlement de la Boutique AgriGreen (contenu non agricole ou inapproprié).';
        }
        $stmt = $this->db->prepare(
            'UPDATE users SET is_banned = 1, ban_reason = ?, banned_at = NOW(), session_version = session_version + 1 WHERE id = ?'
        );
        $stmt->execute([$cleanReason, $targetId]);
    }

    /** Lève le bannissement d'un utilisateur. */
    public function unbanUser(int $targetId): void
    {
        $stmt = $this->db->prepare('UPDATE users SET is_banned = 0, ban_reason = NULL, banned_at = NULL WHERE id = ?');
        $stmt->execute([$targetId]);
    }

    /** Liste tous les utilisateurs bannis. */
    public function bannedUsers(): array
    {
        return $this->db->query(
            "SELECT id, username AS name, email, ban_reason, banned_at
             FROM users WHERE COALESCE(is_banned, 0) = 1 ORDER BY banned_at DESC, id DESC"
        )->fetchAll();
    }

    // Serialize administrative writes and recheck both accounts inside the transaction.
    public function manage(int $actor, int $version, int $target, string $action, ?UserModel $user): void
    {
        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('SELECT id, role, session_version FROM users WHERE id IN (?, ?) ORDER BY id FOR UPDATE');
            $query->execute([$actor, $target]);
            $accounts = array_column($query->fetchAll(), null, 'id');
            if (($accounts[$actor]['role'] ?? '') !== 'admin' || (int) $accounts[$actor]['session_version'] !== $version) {
                throw new DomainException('Votre autorisation a changé. Reconnectez-vous.');
            }
            if ($action === 'create') {
                $this->create($user);
            } else {
                if (!isset($accounts[$target])) {
                    throw new DomainException('Compte introuvable.');
                }
                if ($actor === $target && ($action === 'delete' || $user->role !== 'admin')) {
                    throw new DomainException('Vous devez conserver votre propre accès administrateur.');
                }
                if ($action === 'delete') {
                    $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$target]);
                } else {
                    $sql = 'UPDATE users SET username = ?, email = ?, role = ?, session_version = session_version + 1';
                    $params = [$user->name, $user->email, $user->role];
                    if ($user->password !== '') {
                        $sql .= ', password = ?';
                        $params[] = password_hash($user->password, PASSWORD_DEFAULT);
                    }
                    $params[] = $target;
                    $this->db->prepare($sql . ' WHERE id = ?')->execute($params);
                }
            }
            $this->db->commit();
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
