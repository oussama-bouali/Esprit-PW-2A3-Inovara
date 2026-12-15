<?php
declare(strict_types=1);

/**
 * Modèle Boutique Agricole (Marketplace FO & BO) :
 * - Publication, modification, filtrage avancé (type, prix min/max, lieu, mot-clé, tri) et suppression d'annonces
 * - Commandes d'achat entre utilisateurs (acheteur ↔ vendeur)
 * - KPI, répartition par type et modération Admin (suppression + bannissement vendeur)
 */
final class BoutiqueModel
{
    public const TYPES = [
        'Animal / Élevage',
        'Véhicule & Matériel',
        'Culture & Récolte',
        'Semences & Plants',
        'Engrais & Compost',
        'Irrigation & Eau',
        'Autre agricole',
    ];

    public const STATUTS = ['Disponible', 'Vendu'];

    public const UNIT_BY_TYPE = [
        'Animal / Élevage' => 'tête(s)',
        'Véhicule & Matériel' => 'unité(s)',
        'Culture & Récolte' => 'kg',
        'Semences & Plants' => 'kg',
        'Engrais & Compost' => 'kg',
        'Irrigation & Eau' => 'unité(s)',
        'Autre agricole' => 'unité(s)',
    ];

    public static function unitForType(string $type): string
    {
        return self::UNIT_BY_TYPE[$type] ?? 'unité(s)';
    }

    public function __construct(private PDO $db) {}

    public function listProducts(array $filters = [], bool $adminView = false): array
    {
        $where = [];
        $params = [];

        if (!$adminView) {
            $where[] = 'COALESCE(u.is_banned, 0) = 0';
            if (($filters['statut'] ?? '') === '') {
                $where[] = "p.statut = 'Disponible'";
                $where[] = '(p.quantite IS NULL OR p.quantite > 0)';
            }
        }
        if (($filters['statut'] ?? '') !== '' && in_array($filters['statut'], self::STATUTS, true)) {
            $where[] = 'p.statut = ?';
            $params[] = $filters['statut'];
        }
        if (($filters['type'] ?? '') !== '' && in_array($filters['type'], self::TYPES, true)) {
            $where[] = 'p.type = ?';
            $params[] = $filters['type'];
        }
        if (($filters['q'] ?? '') !== '') {
            $like = '%' . $filters['q'] . '%';
            $where[] = '(p.nom LIKE ? OR p.description LIKE ? OR p.localisation LIKE ? OR u.username LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        if (($filters['localisation'] ?? '') !== '') {
            $where[] = 'p.localisation LIKE ?';
            $params[] = '%' . $filters['localisation'] . '%';
        }
        if (isset($filters['prix_min']) && $filters['prix_min'] !== '' && is_numeric($filters['prix_min'])) {
            $where[] = 'p.prix >= ?';
            $params[] = (float) $filters['prix_min'];
        }
        if (isset($filters['prix_max']) && $filters['prix_max'] !== '' && is_numeric($filters['prix_max'])) {
            $where[] = 'p.prix <= ?';
            $params[] = (float) $filters['prix_max'];
        }

        $orderBy = match ($filters['sort'] ?? 'newest') {
            'price_asc' => 'p.prix ASC, p.id DESC',
            'price_desc' => 'p.prix DESC, p.id DESC',
            default => 'p.created_at DESC, p.id DESC',
        };

        $sql = 'SELECT p.id, p.user_id, p.nom, p.type, p.prix, p.quantite, p.unite, p.localisation, p.contact, p.description,
                       p.statut, p.created_at, (p.photo_type IS NOT NULL) AS has_photo,
                       u.username AS vendeur, u.email AS vendeur_email, COALESCE(u.is_banned, 0) AS vendeur_banni,
                       (SELECT COUNT(*) FROM boutique_commandes c WHERE c.produit_id = p.id) AS nb_commandes
                FROM boutique_produits p
                INNER JOIN users u ON u.id = p.user_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY ' . $orderBy;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function myProducts(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.user_id, p.nom, p.type, p.prix, p.quantite, p.unite, p.localisation, p.contact, p.description,
                    p.statut, p.created_at, (p.photo_type IS NOT NULL) AS has_photo,
                    (SELECT COUNT(*) FROM boutique_commandes c WHERE c.produit_id = p.id) AS nb_commandes
             FROM boutique_produits p
             WHERE p.user_id = ?
             ORDER BY p.created_at DESC, p.id DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.user_id, p.nom, p.type, p.prix, p.quantite, p.unite, p.localisation, p.contact, p.description,
                    p.statut, p.created_at, (p.photo_type IS NOT NULL) AS has_photo,
                    u.username AS vendeur, COALESCE(u.is_banned, 0) AS vendeur_banni
             FROM boutique_produits p
             INNER JOIN users u ON u.id = p.user_id
             WHERE p.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function photo(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT photo_type AS mime, photo AS bytes FROM boutique_produits WHERE id = ? AND photo_type IS NOT NULL');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    private function checkImageSize(?array $image): void
    {
        if ($image === null) {
            return;
        }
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

    public function createProduct(int $userId, array $data, ?array $image): int
    {
        $this->checkImageSize($image);
        $qty = $data['quantite'] ?? null;
        $unite = self::unitForType((string) $data['type']);
        $stmt = $this->db->prepare(
            'INSERT INTO boutique_produits (user_id, nom, type, prix, quantite, unite, localisation, contact, description, photo_type, photo, statut)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $data['nom']);
        $stmt->bindValue(3, $data['type']);
        $stmt->bindValue(4, $data['prix']);
        $stmt->bindValue(5, $qty, $qty === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(6, $unite);
        $stmt->bindValue(7, $data['localisation']);
        $stmt->bindValue(8, $data['contact']);
        $stmt->bindValue(9, $data['description']);
        $stmt->bindValue(10, $image['mime'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(11, $image['bytes'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
        $stmt->bindValue(12, 'Disponible');
        $stmt->execute();
        return (int) $this->db->lastInsertId();
    }

    public function updateProduct(int $userId, int $id, array $data, ?array $image, bool $removePhoto): void
    {
        $existing = $this->findById($id);
        if (!$existing || (int) $existing['user_id'] !== $userId) {
            throw new DomainException('Annonce introuvable ou non autorisée.');
        }
        $this->checkImageSize($image);
        $qty = $data['quantite'] ?? null;
        $unite = self::unitForType((string) $data['type']);
        $statut = ($qty !== null && (int) $qty <= 0) ? 'Vendu' : (string) $data['statut'];
        if ($image !== null || $removePhoto) {
            $stmt = $this->db->prepare(
                'UPDATE boutique_produits
                 SET nom = ?, type = ?, prix = ?, quantite = ?, unite = ?, localisation = ?, contact = ?, description = ?, statut = ?, photo_type = ?, photo = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->bindValue(1, $data['nom']);
            $stmt->bindValue(2, $data['type']);
            $stmt->bindValue(3, $data['prix']);
            $stmt->bindValue(4, $qty, $qty === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(5, $unite);
            $stmt->bindValue(6, $data['localisation']);
            $stmt->bindValue(7, $data['contact']);
            $stmt->bindValue(8, $data['description']);
            $stmt->bindValue(9, $statut);
            $stmt->bindValue(10, $image['mime'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(11, $image['bytes'] ?? null, $image === null ? PDO::PARAM_NULL : PDO::PARAM_LOB);
            $stmt->bindValue(12, $id, PDO::PARAM_INT);
            $stmt->bindValue(13, $userId, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $this->db->prepare(
                'UPDATE boutique_produits
                 SET nom = ?, type = ?, prix = ?, quantite = ?, unite = ?, localisation = ?, contact = ?, description = ?, statut = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->bindValue(1, $data['nom']);
            $stmt->bindValue(2, $data['type']);
            $stmt->bindValue(3, $data['prix']);
            $stmt->bindValue(4, $qty, $qty === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $stmt->bindValue(5, $unite);
            $stmt->bindValue(6, $data['localisation']);
            $stmt->bindValue(7, $data['contact']);
            $stmt->bindValue(8, $data['description']);
            $stmt->bindValue(9, $statut);
            $stmt->bindValue(10, $id, PDO::PARAM_INT);
            $stmt->bindValue(11, $userId, PDO::PARAM_INT);
            $stmt->execute();
        }
    }

    public function deleteProduct(int $id, ?int $ownerId = null): ?array
    {
        $existing = $this->findById($id);
        if (!$existing) {
            throw new DomainException('Annonce introuvable.');
        }
        if ($ownerId !== null && (int) $existing['user_id'] !== $ownerId) {
            throw new DomainException('Vous ne pouvez supprimer que vos propres annonces.');
        }
        $stmt = $this->db->prepare('DELETE FROM boutique_produits WHERE id = ?');
        $stmt->execute([$id]);
        return $existing;
    }

    public function createOrder(int $buyerId, int $productId, int $qty, string $phone, string $message): int
    {
        $product = $this->findById($productId);
        if (!$product || !empty($product['vendeur_banni'])) {
            throw new DomainException('Produit introuvable ou indisponible.');
        }
        if ((int) $product['user_id'] === $buyerId) {
            throw new DomainException('Vous ne pouvez pas acheter votre propre annonce.');
        }
        if (($product['statut'] ?? '') !== 'Disponible') {
            throw new DomainException('Ce produit a déjà été vendu.');
        }
        if ($product['quantite'] !== null) {
            $avail = (int) $product['quantite'];
            if ($avail <= 0) {
                throw new DomainException('Ce produit est en rupture de stock.');
            }
            if ($qty > $avail) {
                $unit = (string) ($product['unite'] ?: self::unitForType((string) $product['type']));
                throw new DomainException('La quantité demandée dépasse le stock disponible (' . $avail . ' ' . $unit . ').');
            }
        }
        $total = round((float) $product['prix'] * $qty, 2);
        $stmt = $this->db->prepare(
            'INSERT INTO boutique_commandes (produit_id, acheteur_id, quantite, montant_total, telephone, message, statut)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$productId, $buyerId, $qty, $total, $phone, $message, 'En attente']);
        return (int) $this->db->lastInsertId();
    }

    public function ordersForUser(int $userId): array
    {
        $sentStmt = $this->db->prepare(
            'SELECT c.*, p.nom AS produit_nom, p.type AS produit_type, p.prix AS prix_unitaire,
                    p.quantite AS stock_restant, p.unite AS produit_unite,
                    u.username AS vendeur, p.contact AS vendeur_contact
             FROM boutique_commandes c
             INNER JOIN boutique_produits p ON p.id = c.produit_id
             INNER JOIN users u ON u.id = p.user_id
             WHERE c.acheteur_id = ?
             ORDER BY c.created_at DESC, c.id DESC'
        );
        $sentStmt->execute([$userId]);

        $recStmt = $this->db->prepare(
            'SELECT c.*, p.nom AS produit_nom, p.type AS produit_type, p.prix AS prix_unitaire,
                    p.quantite AS stock_restant, p.unite AS produit_unite,
                    u.username AS acheteur, u.email AS acheteur_email
             FROM boutique_commandes c
             INNER JOIN boutique_produits p ON p.id = c.produit_id
             INNER JOIN users u ON u.id = c.acheteur_id
             WHERE p.user_id = ?
             ORDER BY c.created_at DESC, c.id DESC'
        );
        $recStmt->execute([$userId]);

        return [
            'sent' => $sentStmt->fetchAll(),
            'received' => $recStmt->fetchAll(),
        ];
    }

    public function allOrdersForAdmin(): array
    {
        return $this->db->query(
            'SELECT c.*, p.nom AS produit_nom, p.type AS produit_type,
                    seller.username AS vendeur, buyer.username AS acheteur
             FROM boutique_commandes c
             INNER JOIN boutique_produits p ON p.id = c.produit_id
             INNER JOIN users seller ON seller.id = p.user_id
             INNER JOIN users buyer ON buyer.id = c.acheteur_id
             ORDER BY c.created_at DESC, c.id DESC'
        )->fetchAll();
    }

    public function updateOrderStatus(int $actorId, int $orderId, string $action): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT c.id, c.acheteur_id, c.produit_id, c.quantite AS order_qty, c.statut,
                        p.user_id AS vendeur_id, p.quantite AS stock_qty, p.unite AS produit_unite, p.statut AS produit_statut
                 FROM boutique_commandes c
                 INNER JOIN boutique_produits p ON p.id = c.produit_id
                 WHERE c.id = ? FOR UPDATE'
            );
            $stmt->execute([$orderId]);
            $row = $stmt->fetch();
            if (!$row) {
                throw new DomainException('Commande introuvable.');
            }
            if ($row['statut'] !== 'En attente') {
                throw new DomainException('Cette commande a déjà été traitée.');
            }
            if ($action === 'cancel') {
                if ((int) $row['acheteur_id'] !== $actorId) {
                    throw new DomainException('Action non autorisée.');
                }
                $this->db->prepare("UPDATE boutique_commandes SET statut = 'Annulée' WHERE id = ?")->execute([$orderId]);
                $this->db->commit();
                return ['sold_out' => false, 'remaining' => $row['stock_qty']];
            }
            if (in_array($action, ['accept', 'reject'], true)) {
                if ((int) $row['vendeur_id'] !== $actorId) {
                    throw new DomainException('Seul le vendeur peut traiter cette commande.');
                }
                if ($action === 'reject') {
                    $this->db->prepare("UPDATE boutique_commandes SET statut = 'Refusée' WHERE id = ?")->execute([$orderId]);
                    $this->db->commit();
                    return ['sold_out' => false, 'remaining' => $row['stock_qty']];
                }

                // Acceptation : déduction automatique du stock et passage en 'Vendu' si stock épuisé (ou quantité non précisée)
                $soldOut = false;
                $remaining = null;
                if ($row['stock_qty'] !== null) {
                    $currentStock = (int) $row['stock_qty'];
                    $orderQty = (int) $row['order_qty'];
                    if ($orderQty > $currentStock) {
                        throw new DomainException('Stock insuffisant (' . $currentStock . ' ' . ($row['produit_unite'] ?: 'unité(s)') . ' restant(s)) pour accepter cette commande.');
                    }
                    $remaining = $currentStock - $orderQty;
                    $soldOut = ($remaining <= 0);
                    $nextProdStatut = $soldOut ? 'Vendu' : 'Disponible';
                    $this->db->prepare('UPDATE boutique_produits SET quantite = ?, statut = ? WHERE id = ?')
                        ->execute([$remaining, $nextProdStatut, (int) $row['produit_id']]);
                } else {
                    // Annonce sans quantité (lot unique) : passage automatique en Vendu après acceptation
                    $soldOut = true;
                    $this->db->prepare("UPDATE boutique_produits SET statut = 'Vendu' WHERE id = ?")
                        ->execute([(int) $row['produit_id']]);
                }

                $this->db->prepare("UPDATE boutique_commandes SET statut = 'Acceptée', buyer_notified_read = 0 WHERE id = ?")->execute([$orderId]);
                $this->db->commit();
                return ['sold_out' => $soldOut, 'remaining' => $remaining];
            }
            throw new DomainException('Action de commande inconnue.');
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Notifications Boutique pour la cloche :
     * - Vendeur : toutes les commandes reçues en attente (statut = 'En attente')
     * - Acheteur : commandes acceptées par le vendeur (statut = 'Acceptée')
     */
    public function orderNotifications(int $userId, bool $isEn = false): array
    {
        $items = [];
        $pendingReceived = 0;
        $unreadAccepted = 0;

        $unitEnMap = [
            'tête(s)' => 'head(s)',
            'unité(s)' => 'unit(s)',
            'kg' => 'kg',
        ];
        $fmtMoney = static fn(float $v): string => number_format($v, 2, ',', ' ') . ' DT';

        // 1. Commandes reçues EN ATTENTE (vendeur — priorité haute, toujours actives tant qu'elles sont en attente)
        $recStmt = $this->db->prepare(
            "SELECT c.id, c.quantite, c.montant_total, c.telephone, c.created_at,
                    p.nom AS produit_nom, p.type AS produit_type, p.unite AS produit_unite,
                    u.username AS acheteur
             FROM boutique_commandes c
             INNER JOIN boutique_produits p ON p.id = c.produit_id
             INNER JOIN users u ON u.id = c.acheteur_id
             WHERE p.user_id = ? AND c.statut = 'En attente'
             ORDER BY c.created_at DESC, c.id DESC
             LIMIT 15"
        );
        $recStmt->execute([$userId]);
        foreach ($recStmt->fetchAll() as $row) {
            $pendingReceived++;
            $unitFr = (string) ($row['produit_unite'] ?: self::unitForType((string) ($row['produit_type'] ?? '')));
            $unit = $isEn ? ($unitEnMap[$unitFr] ?? $unitFr) : $unitFr;
            $qty = (int) $row['quantite'];
            $total = $fmtMoney((float) $row['montant_total']);
            $phone = trim((string) ($row['telephone'] ?? ''));
            $items[] = [
                'id' => 'btq-rec-' . (int) $row['id'],
                'source' => 'boutique_received',
                'order_id' => (int) $row['id'],
                'type' => 'boutique_pending',
                'title' => ($isEn ? 'Pending order received: ' : 'Commande reçue en attente : ') . $row['produit_nom'],
                'message' => $isEn
                    ? ($row['acheteur'] . ' ordered ' . $qty . ' ' . $unit . ' (' . $total . ')' . ($phone !== '' ? ' · 📞 ' . $phone : ''))
                    : ($row['acheteur'] . ' souhaite acheter ' . $qty . ' ' . $unit . ' (' . $total . ')' . ($phone !== '' ? ' · 📞 ' . $phone : '')),
                'is_read' => 0,
                'url' => route('boutique') . '#commandes-en-attente',
                'created_at' => (string) $row['created_at'],
            ];
        }

        // 2. Commandes ACCEPTÉES (acheteur — fait sonner la cloche jusqu'à lecture)
        $accStmt = $this->db->prepare(
            "SELECT c.id, c.quantite, c.montant_total, c.buyer_notified_read, c.created_at,
                    p.nom AS produit_nom, p.type AS produit_type, p.unite AS produit_unite, p.contact AS vendeur_contact,
                    u.username AS vendeur
             FROM boutique_commandes c
             INNER JOIN boutique_produits p ON p.id = c.produit_id
             INNER JOIN users u ON u.id = p.user_id
             WHERE c.acheteur_id = ? AND c.statut = 'Acceptée'
             ORDER BY c.buyer_notified_read ASC, c.created_at DESC, c.id DESC
             LIMIT 10"
        );
        $accStmt->execute([$userId]);
        foreach ($accStmt->fetchAll() as $row) {
            $isRead = (int) ($row['buyer_notified_read'] ?? 0);
            if ($isRead === 0) {
                $unreadAccepted++;
            }
            $unitFr = (string) ($row['produit_unite'] ?: self::unitForType((string) ($row['produit_type'] ?? '')));
            $unit = $isEn ? ($unitEnMap[$unitFr] ?? $unitFr) : $unitFr;
            $qty = (int) $row['quantite'];
            $total = $fmtMoney((float) $row['montant_total']);
            $sellerPhone = trim((string) ($row['vendeur_contact'] ?? ''));
            $items[] = [
                'id' => 'btq-acc-' . (int) $row['id'],
                'source' => 'boutique_accepted',
                'order_id' => (int) $row['id'],
                'type' => 'boutique_accepted',
                'title' => ($isEn ? 'Order accepted: ' : 'Commande acceptée : ') . $row['produit_nom'],
                'message' => $isEn
                    ? ($row['vendeur'] . ' accepted your order (' . $qty . ' ' . $unit . ' · ' . $total . ')' . ($sellerPhone !== '' ? ' · 📞 ' . $sellerPhone : ''))
                    : ($row['vendeur'] . ' a accepté votre commande (' . $qty . ' ' . $unit . ' · ' . $total . ')' . ($sellerPhone !== '' ? ' · 📞 ' . $sellerPhone : '')),
                'is_read' => $isRead,
                'url' => route('boutique') . '#mes-commandes',
                'created_at' => (string) $row['created_at'],
            ];
        }

        return [
            'items' => $items,
            'pending_received' => $pendingReceived,
            'unread_accepted' => $unreadAccepted,
            'unread' => $pendingReceived + $unreadAccepted,
        ];
    }

    public function markAcceptedNotificationRead(int $buyerId, int $orderId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE boutique_commandes SET buyer_notified_read = 1 WHERE id = ? AND acheteur_id = ? AND statut = 'Acceptée'"
        );
        $stmt->execute([$orderId, $buyerId]);
        return $stmt->rowCount() > 0;
    }

    public function markAllAcceptedNotificationsRead(int $buyerId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE boutique_commandes SET buyer_notified_read = 1 WHERE acheteur_id = ? AND statut = 'Acceptée' AND buyer_notified_read = 0"
        );
        $stmt->execute([$buyerId]);
    }

    public function kpis(?int $userId = null): array
    {
        $whereP = $userId !== null ? ' WHERE p.user_id = ?' : '';
        $paramsP = $userId !== null ? [$userId] : [];
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN p.statut = 'Disponible' THEN 1 ELSE 0 END) AS available,
                    SUM(CASE WHEN p.statut = 'Vendu' THEN 1 ELSE 0 END) AS sold,
                    COALESCE(SUM(p.prix), 0) AS total_value
             FROM boutique_produits p $whereP"
        );
        $stmt->execute($paramsP);
        $p = $stmt->fetch() ?: [];

        $whereO = $userId !== null ? ' WHERE c.acheteur_id = ? OR p.user_id = ?' : '';
        $paramsO = $userId !== null ? [$userId, $userId] : [];
        $stmtO = $this->db->prepare(
            "SELECT COUNT(*) AS total_orders,
                    SUM(CASE WHEN c.statut = 'Acceptée' THEN 1 ELSE 0 END) AS accepted_orders,
                    COALESCE(SUM(CASE WHEN c.statut = 'Acceptée' THEN c.montant_total ELSE 0 END), 0) AS accepted_revenue
             FROM boutique_commandes c
             INNER JOIN boutique_produits p ON p.id = c.produit_id $whereO"
        );
        $stmtO->execute($paramsO);
        $o = $stmtO->fetch() ?: [];

        $stmtType = $this->db->prepare(
            "SELECT p.type, COUNT(*) AS cnt, COALESCE(SUM(p.prix), 0) AS total_prix
             FROM boutique_produits p $whereP
             GROUP BY p.type ORDER BY cnt DESC, total_prix DESC"
        );
        $stmtType->execute($paramsP);

        $bannedCnt = (int) $this->db->query('SELECT COUNT(*) FROM users WHERE COALESCE(is_banned, 0) = 1')->fetchColumn();

        return [
            'total_products' => (int) ($p['total'] ?? 0),
            'available_products' => (int) ($p['available'] ?? 0),
            'sold_products' => (int) ($p['sold'] ?? 0),
            'total_value' => (float) ($p['total_value'] ?? 0),
            'total_orders' => (int) ($o['total_orders'] ?? 0),
            'accepted_orders' => (int) ($o['accepted_orders'] ?? 0),
            'accepted_revenue' => (float) ($o['accepted_revenue'] ?? 0),
            'by_type' => $stmtType->fetchAll(),
            'banned_users' => $bannedCnt,
        ];
    }
}
