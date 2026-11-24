<?php
declare(strict_types=1);

final class DepenseModel
{
    public function __construct(private PDO $db) {}

    /**
     * Liste des dépenses.
     * Pour un utilisateur normal, ne retourne que ses propres dépenses.
     * Pour un administrateur, retourne toutes les dépenses avec le nom de l'utilisateur.
     */
    public function all(int $userId, bool $isAdmin = false): array
    {
        if ($isAdmin) {
            $sql = 'SELECT d.*, c.nom AS categorie_nom, u.username AS user_nom 
                    FROM depense d
                    JOIN categorie_depense c ON c.id = d.categorie_id
                    JOIN users u ON u.id = d.user_id
                    ORDER BY d.date_depense DESC, d.id DESC';
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
        } else {
            $sql = 'SELECT d.*, c.nom AS categorie_nom, u.username AS user_nom 
                    FROM depense d
                    JOIN categorie_depense c ON c.id = d.categorie_id
                    JOIN users u ON u.id = d.user_id
                    WHERE d.user_id = ?
                    ORDER BY d.date_depense DESC, d.id DESC';
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$userId]);
        }
        return $stmt->fetchAll();
    }

    /**
     * Récupère une dépense par son identifiant avec sa catégorie et son propriétaire.
     */
    public function getById(int $id): ?array
    {
        $sql = 'SELECT d.*, c.nom AS categorie_nom, u.username AS user_nom 
                FROM depense d
                JOIN categorie_depense c ON c.id = d.categorie_id
                JOIN users u ON u.id = d.user_id
                WHERE d.id = ?';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Ajoute une nouvelle dépense.
     * Utilise exclusivement une requête préparée PDO.
     */
    public function create(array $data): int
    {
        $sql = 'INSERT INTO depense (user_id, date_depense, description, montant, categorie_id) 
                VALUES (?, ?, ?, ?, ?)';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['user_id'],
            $data['date_depense'],
            $data['description'],
            $data['montant'],
            $data['categorie_id'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Met à jour une dépense existante par son identifiant.
     * Utilise exclusivement une requête préparée PDO.
     */
    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE depense 
                SET date_depense = ?, description = ?, montant = ?, categorie_id = ? 
                WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['date_depense'],
            $data['description'],
            $data['montant'],
            $data['categorie_id'],
            $id,
        ]);
    }

    /**
     * Supprime une dépense par son identifiant.
     * Utilise exclusivement une requête préparée PDO.
     */
    public function delete(int $id): bool
    {
        $sql = 'DELETE FROM depense WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([$id]);
    }

    /**
     * Récupère toutes les catégories de dépenses.
     */
    public function getCategories(): array
    {
        $sql = 'SELECT id, nom, description FROM categorie_depense ORDER BY nom ASC';
        return $this->db->query($sql)->fetchAll();
    }

    /**
     * Récupère une catégorie par son identifiant.
     */
    public function getCategoryById(int $id): ?array
    {
        $sql = 'SELECT id, nom, description FROM categorie_depense WHERE id = ?';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Statistiques pour les indicateurs (KPI).
     */
    public function getStats(int $userId, bool $isAdmin = false): array
    {
        $where = $isAdmin ? '' : 'WHERE user_id = ?';
        $params = $isAdmin ? [] : [$userId];

        // Montant total du mois en cours
        $monthCondition = $isAdmin 
            ? "WHERE date_depense >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')" 
            : "WHERE user_id = ? AND date_depense >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')";
        $stmtMonth = $this->db->prepare("SELECT COALESCE(SUM(montant), 0) FROM depense $monthCondition");
        $stmtMonth->execute($params);
        $totalMonth = (float) $stmtMonth->fetchColumn();

        // Nombre de dépenses enregistrées
        $stmtCount = $this->db->prepare("SELECT COUNT(*) FROM depense $where");
        $stmtCount->execute($params);
        $count = (int) $stmtCount->fetchColumn();

        // Nombre de catégories distinctes utilisées
        $stmtCat = $this->db->prepare("SELECT COUNT(DISTINCT categorie_id) FROM depense $where");
        $stmtCat->execute($params);
        $categoriesCount = (int) $stmtCat->fetchColumn();

        // Catégorie principale
        $sqlTop = "SELECT c.nom, SUM(d.montant) AS total 
                   FROM depense d 
                   JOIN categorie_depense c ON c.id = d.categorie_id 
                   $where 
                   GROUP BY d.categorie_id, c.nom 
                   ORDER BY total DESC 
                   LIMIT 1";
        $stmtTop = $this->db->prepare($sqlTop);
        $stmtTop->execute($params);
        $topCat = $stmtTop->fetch();

        return [
            'total_month' => $totalMonth,
            'total_count' => $count,
            'categories_count' => $categoriesCount,
            'top_category' => $topCat ? $topCat['nom'] : 'Aucune',
            'top_category_amount' => $topCat ? (float) $topCat['total'] : 0.0,
        ];
    }
}
