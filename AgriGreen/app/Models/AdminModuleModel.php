<?php
declare(strict_types=1);

/** Outils d'administration pour la nomenclature et la modération. */
final class AdminModuleModel
{
    public function __construct(private PDO $db) {}

    public function categories(): array
    {
        return $this->db->query('SELECT id,nom,description FROM depense_categories ORDER BY nom')->fetchAll();
    }

    public function saveCategory(string $action, int $id, string $name, string $description): void
    {
        if (!in_array($action, ['create', 'update', 'delete'], true)) {
            throw new DomainException('Action inconnue.');
        }
        if ($action !== 'create') InputValidator::integer((string)$id, 'Catégorie');
        if ($action === 'delete') {
            $q = $this->db->prepare('DELETE FROM depense_categories WHERE id=?');
            $q->execute([$id]);
            if (!$q->rowCount()) throw new DomainException('Catégorie introuvable.');
            return;
        }
        $name = InputValidator::text($name, 'Nom de catégorie', 80);
        $description = InputValidator::text($description, 'Description', 250, false);
        if ($action === 'create') {
            $q = $this->db->prepare('INSERT INTO depense_categories(nom, description) VALUES (?,?)');
            $q->execute([$name, $description]);
        } else {
            $q = $this->db->prepare('UPDATE depense_categories SET nom=?,description=? WHERE id=?');
            $q->execute([$name, $description, $id]);
            if (!$q->rowCount()) {
                $q = $this->db->prepare('SELECT 1 FROM depense_categories WHERE id=?');
                $q->execute([$id]);
                if (!$q->fetchColumn()) throw new DomainException('Catégorie introuvable.');
            }
        }
    }

    public function annonces(): array
    {
        return $this->db->query('SELECT r.*, u.username AS auteur FROM residu_annonces r JOIN users u ON u.id = r.user_id ORDER BY r.id DESC')->fetchAll();
    }

    public function moderate(string $action, int $id): void
    {
        InputValidator::integer((string)$id, 'Annonce');
        $status = match($action) {
            'hide' => 'Suspendue',
            'show' => 'Publiée',
            default => throw new DomainException('Action inconnue.'),
        };
        $q = $this->db->prepare('UPDATE residu_annonces SET statut=? WHERE id=?');
        $q->execute([$status, $id]);
        if (!$q->rowCount()) {
            $q = $this->db->prepare('SELECT 1 FROM residu_annonces WHERE id=?');
            $q->execute([$id]);
            if (!$q->fetchColumn()) throw new DomainException('Annonce introuvable.');
        }
    }
}
