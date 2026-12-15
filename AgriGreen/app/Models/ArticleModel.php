<?php
declare(strict_types=1);

/** Modèle PDO pour les articles écologiques et leurs catégories. */
final class ArticleModel
{
    public function __construct(private PDO $db) {}

    public function categories(): array
    {
        return $this->db->query('SELECT id, nom FROM categories_conseils ORDER BY nom ASC')->fetchAll();
    }

    public function findCategory(int $categoryId): ?array
    {
        $q = $this->db->prepare('SELECT id, nom FROM categories_conseils WHERE id = ?');
        $q->execute([$categoryId]);
        return $q->fetch() ?: null;
    }

    public function all(bool $publishedOnly): array
    {
        $sql = 'SELECT a.*, COALESCE(c.nom, a.categorie) AS categorie_nom, u.username AS auteur
                FROM articles a
                LEFT JOIN categories_conseils c ON c.id = a.categorie_id
                JOIN users u ON u.id = a.auteur_id';
        if ($publishedOnly) {
            $sql .= " WHERE a.statut = 'Publié'";
        }
        return $this->db->query($sql . ' ORDER BY a.created_at DESC, a.id DESC')->fetchAll();
    }

    public function findById(int $id, bool $publishedOnly = false): ?array
    {
        $sql = 'SELECT a.*, COALESCE(c.nom, a.categorie) AS categorie_nom, u.username AS auteur
                FROM articles a
                LEFT JOIN categories_conseils c ON c.id = a.categorie_id
                JOIN users u ON u.id = a.auteur_id
                WHERE a.id = ?';
        if ($publishedOnly) {
            $sql .= " AND a.statut = 'Publié'";
        }
        $q = $this->db->prepare($sql);
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    public function incrementViews(int $id): void
    {
        $q = $this->db->prepare("UPDATE articles SET views = views + 1 WHERE id = ? AND statut = 'Publié'");
        $q->execute([$id]);
    }

    /**
     * Statistiques réelles calculées exclusivement par requêtes SQL.
     */
    public function statistics(): array
    {
        $summary = $this->db->query(
            "SELECT
                COUNT(*) AS total_articles,
                COALESCE(SUM(CASE WHEN statut = 'Publié' THEN 1 ELSE 0 END), 0) AS published_articles,
                COALESCE(SUM(CASE WHEN statut = 'Brouillon' THEN 1 ELSE 0 END), 0) AS draft_articles,
                COALESCE(SUM(views), 0) AS total_views
             FROM articles"
        )->fetch() ?: ['total_articles' => 0, 'published_articles' => 0, 'draft_articles' => 0, 'total_views' => 0];

        $categoriesCount = (int) $this->db->query('SELECT COUNT(*) FROM categories_conseils')->fetchColumn();

        $byCategory = $this->db->query(
            'SELECT c.id, c.nom, COUNT(a.id) AS total
             FROM categories_conseils c
             LEFT JOIN articles a ON a.categorie_id = c.id
             GROUP BY c.id, c.nom
             ORDER BY total DESC, c.nom ASC'
        )->fetchAll();

        $distinctMonths = (int) $this->db->query(
            "SELECT COUNT(DISTINCT DATE_FORMAT(created_at, '%Y-%m')) FROM articles"
        )->fetchColumn();

        $granularity = $distinctMonths >= 2 ? 'month' : 'day';
        $format = $granularity === 'month' ? '%Y-%m' : '%Y-%m-%d';
        $limit = $granularity === 'month' ? 12 : 14;
        $timelineRows = $this->db->query(
            "SELECT DATE_FORMAT(created_at, '{$format}') AS period, COUNT(*) AS total
             FROM articles
             GROUP BY period
             ORDER BY period DESC
             LIMIT {$limit}"
        )->fetchAll();
        $timelineRows = array_reverse($timelineRows);

        $timeline = [];
        foreach ($timelineRows as $row) {
            $timeline[] = [
                'period' => (string) $row['period'],
                'label' => self::formatPeriodLabel((string) $row['period'], $granularity),
                'total' => (int) $row['total'],
            ];
        }

        return [
            'total_articles' => (int) $summary['total_articles'],
            'published_articles' => (int) $summary['published_articles'],
            'draft_articles' => (int) $summary['draft_articles'],
            'total_views' => (int) $summary['total_views'],
            'categories_count' => $categoriesCount,
            'by_category' => array_map(static fn(array $r): array => [
                'id' => (int) $r['id'],
                'nom' => (string) $r['nom'],
                'total' => (int) $r['total'],
            ], $byCategory),
            'timeline' => $timeline,
            'timeline_granularity' => $granularity,
        ];
    }

    /**
     * Recherche, filtrage, tri et pagination côté Back Office.
     */
    public function searchAdmin(array $filters, int $page = 1, int $perPage = 6): array
    {
        return $this->searchPaginated($filters, false, $page, $perPage);
    }

    /**
     * Recherche, filtrage et pagination côté Front Office (publiés uniquement).
     */
    public function searchPublic(array $filters, int $page = 1, int $perPage = 9): array
    {
        return $this->searchPaginated($filters, true, $page, $perPage);
    }

    private function searchPaginated(array $filters, bool $publishedOnly, int $page, int $perPage): array
    {
        $where = [];
        $params = [];

        if ($publishedOnly) {
            $where[] = "a.statut = 'Publié'";
        } elseif (!empty($filters['statut']) && in_array($filters['statut'], ['Brouillon', 'Publié'], true)) {
            $where[] = 'a.statut = ?';
            $params[] = $filters['statut'];
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);
            $where[] = "a.titre LIKE ? ESCAPE '\\\\'";
            $params[] = '%' . $escaped . '%';
        }

        $categoryId = (int) ($filters['categorie_id'] ?? 0);
        if ($categoryId > 0) {
            $where[] = 'a.categorie_id = ?';
            $params[] = $categoryId;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM articles a {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $perPage = max(1, min(50, $perPage));
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        $sort = (string) ($filters['sort'] ?? 'newest');
        $orderBy = match ($sort) {
            'oldest' => 'a.created_at ASC, a.id ASC',
            'views' => 'a.views DESC, a.created_at DESC, a.id DESC',
            default => 'a.created_at DESC, a.id DESC',
        };

        $sql = "SELECT a.*, COALESCE(c.nom, a.categorie) AS categorie_nom, u.username AS auteur
                FROM articles a
                LEFT JOIN categories_conseils c ON c.id = a.categorie_id
                JOIN users u ON u.id = a.auteur_id
                {$whereSql}
                ORDER BY {$orderBy}
                LIMIT ? OFFSET ?";

        $stmt = $this->db->prepare($sql);
        $index = 1;
        foreach ($params as $value) {
            $stmt->bindValue($index++, $value);
        }
        $stmt->bindValue($index++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($index, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Crée, met à jour ou supprime un article avec gestion sécurisée de l'image.
     */
    public function save(
        int $author,
        string $action,
        int $id,
        array $values,
        ?array $uploadedFile = null,
        bool $removeImage = false
    ): int {
        if ($action === 'delete') {
            $articleId = InputValidator::integer((string) $id, 'Article');
            $existing = $this->findById($articleId, false);
            if (!$existing) {
                throw new DomainException('Article introuvable.');
            }
            $q = $this->db->prepare('DELETE FROM articles WHERE id = ?');
            $q->execute([$articleId]);
            if (!$q->rowCount()) {
                throw new DomainException('Article introuvable.');
            }
            ArticleImage::deleteSafely($this->db, $existing['image_path'] ?? null, $articleId);
            return $articleId;
        }

        if (!in_array($action, ['create', 'update'], true)) {
            throw new DomainException('Action inconnue.');
        }

        $existing = null;
        if ($action === 'update') {
            $id = InputValidator::integer((string) $id, 'Article');
            $existing = $this->findById($id, false);
            if (!$existing) {
                throw new DomainException('Article introuvable.');
            }
        }

        $titre = trim((string) ($values['titre'] ?? ''));
        if ($titre === '' || str_contains($titre, "\0")) {
            throw new DomainException('Titre : champ obligatoire.');
        }
        if (mb_strlen($titre, 'UTF-8') < 3) {
            throw new DomainException('Titre : saisissez au moins 3 caractères.');
        }
        if (mb_strlen($titre, 'UTF-8') > 150 || strlen($titre) > 150) {
            throw new DomainException('Titre : 150 caractères maximum.');
        }

        $contenu = trim((string) ($values['contenu'] ?? ''));
        if ($contenu === '' || str_contains($contenu, "\0")) {
            throw new DomainException('Contenu : champ obligatoire.');
        }
        if (mb_strlen($contenu, 'UTF-8') < 10) {
            throw new DomainException('Contenu : rédigez un texte d’au moins 10 caractères.');
        }
        if (strlen($contenu) > 10000) {
            throw new DomainException('Contenu : 10 000 octets maximum.');
        }

        $statut = InputValidator::choice((string) ($values['statut'] ?? ''), ['Brouillon', 'Publié'], 'Statut');

        $categoryIdRaw = trim((string) ($values['categorie_id'] ?? ''));
        if ($categoryIdRaw === '' && !empty($values['categorie'])) {
            $catLookup = $this->db->prepare('SELECT id, nom FROM categories_conseils WHERE nom = ?');
            $catLookup->execute([trim((string) $values['categorie'])]);
            $category = $catLookup->fetch() ?: null;
        } else {
            $categoryId = InputValidator::integer($categoryIdRaw, 'Catégorie');
            $category = $this->findCategory($categoryId);
        }
        if (!$category) {
            throw new DomainException('Catégorie : veuillez sélectionner une catégorie valide.');
        }

        $newImagePath = ArticleImage::store($uploadedFile, 'Image de l’article');

        try {
            if ($action === 'create') {
                $q = $this->db->prepare(
                    'INSERT INTO articles (titre, categorie, categorie_id, contenu, image_path, auteur_id, statut)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $q->execute([
                    $titre,
                    $category['nom'],
                    (int) $category['id'],
                    $contenu,
                    $newImagePath,
                    $author,
                    $statut,
                ]);
                return (int) $this->db->lastInsertId();
            }

            $oldImagePath = $existing['image_path'] ?? null;
            $finalImagePath = $newImagePath ?? ($removeImage ? null : $oldImagePath);

            $q = $this->db->prepare(
                'UPDATE articles
                 SET titre = ?, categorie = ?, categorie_id = ?, contenu = ?, image_path = ?, statut = ?
                 WHERE id = ?'
            );
            $q->execute([
                $titre,
                $category['nom'],
                (int) $category['id'],
                $contenu,
                $finalImagePath,
                $statut,
                $id,
            ]);

            if ($oldImagePath && ($newImagePath !== null || $removeImage)) {
                ArticleImage::deleteSafely($this->db, $oldImagePath, $id);
            }

            return $id;
        } catch (Throwable $error) {
            if ($newImagePath !== null) {
                ArticleImage::deleteFile($newImagePath);
            }
            throw $error;
        }
    }

    private static function formatPeriodLabel(string $period, string $granularity): string
    {
        $months = [
            '01' => 'Jan', '02' => 'Fév', '03' => 'Mar', '04' => 'Avr',
            '05' => 'Mai', '06' => 'Jun', '07' => 'Jul', '08' => 'Aoû',
            '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Déc',
        ];
        if ($granularity === 'month' && preg_match('/^(\d{4})-(\d{2})$/', $period, $m)) {
            return ($months[$m[2]] ?? $m[2]) . ' ' . $m[1];
        }
        if ($granularity === 'day' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $period, $m)) {
            return $m[3] . ' ' . ($months[$m[2]] ?? $m[2]);
        }
        return $period;
    }
}
