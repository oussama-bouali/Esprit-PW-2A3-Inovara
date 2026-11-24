<?php
declare(strict_types=1);

require_once __DIR__ . '/AnnonceResidu.php';
require_once __DIR__ . '/DemandeResidu.php';

final class ResiduRepository
{
    public function __construct(private PDO $db) {}

    private function query(string $sql, array $params = []): PDOStatement
    {
        $query = $this->db->prepare($sql);
        $query->execute($params);
        return $query;
    }

    public function annonces(?int $actor): array
    {
        $sql = 'SELECT a.*, u.username FROM annonces_residus a JOIN users u ON u.id = a.idAgriculteur';
        $params = [];
        if ($actor !== null) {
            $sql .= " WHERE (a.statut = 'publiee' AND a.masquee = 0) OR a.idAgriculteur = ?";
            $params[] = $actor;
        }
        return array_map(static fn (array $row): array => [
            'annonce' => new AnnonceResidu(
                (int) $row['idAnnonce'], (int) $row['idAgriculteur'], $row['titre'], $row['typeResidu'],
                $row['localisation'], $row['quantite'], $row['unite'], (int) $row['masquee'] === 1 ? 'masquee' : $row['statut'],
                new DateTimeImmutable($row['datePublication'])
            ),
            'nom' => $row['username'],
        ], $this->query($sql . ' ORDER BY a.idAnnonce DESC', $params)->fetchAll());
    }

    public function demandes(int $actor, bool $recues): array
    {
        $owner = $recues ? 'a.idAgriculteur' : 'd.idAgriculteur';
        $sql = "SELECT d.*, a.titre, a.unite, CASE WHEN a.masquee = 1 THEN 'masquee' ELSE a.statut END AS statut_annonce, u.username
                FROM demandes_residus d
                JOIN annonces_residus a ON a.idAnnonce = d.idAnnonce
                JOIN users u ON u.id = d.idAgriculteur
                WHERE $owner = ? ORDER BY d.idDemande DESC";
        return array_map(static fn (array $row): array => [
            'demande' => new DemandeResidu(
                (int) $row['idDemande'], (int) $row['idAnnonce'], (int) $row['idAgriculteur'],
                $row['quantiteSouhaitee'], $row['message'], $row['statut'],
                new DateTimeImmutable($row['dateEnvoi']),
                $row['dateReponse'] === null ? null : new DateTimeImmutable($row['dateReponse'])
            ),
            'titre' => $row['titre'],
            'unite' => $row['unite'],
            'statut_annonce' => $row['statut_annonce'],
            'nom' => $row['username'],
        ], $this->query($sql, [$actor])->fetchAll());
    }

    public function publier(int $actor, array $fields): void
    {
        $this->query('INSERT INTO annonces_residus (idAgriculteur, titre, typeResidu, localisation, quantite, unite)
                      VALUES (?, ?, ?, ?, ?, ?)', [$actor, ...$fields]);
    }

    public function modifier(int $actor, int $id, array $fields): bool
    {
        // The unit stays fixed so historical request quantities keep their meaning.
        $updated = $this->query("UPDATE annonces_residus SET titre = ?, typeResidu = ?, localisation = ?, quantite = ?
                            WHERE idAnnonce = ? AND idAgriculteur = ? AND statut = 'publiee' AND masquee = 0",
                            [...$fields, $id, $actor])->rowCount() === 1;
        return $updated || (bool) $this->query("SELECT 1 FROM annonces_residus
            WHERE idAnnonce = ? AND idAgriculteur = ? AND statut = 'publiee' AND masquee = 0
              AND BINARY titre = BINARY ? AND BINARY typeResidu = BINARY ?
              AND BINARY localisation = BINARY ? AND quantite = CAST(? AS DECIMAL(12,3))",
            [$id, $actor, ...$fields])->fetchColumn();
    }

    public function fermer(int $actor, int $id): bool
    {
        return $this->query("UPDATE annonces_residus SET statut = 'fermee'
                            WHERE idAnnonce = ? AND idAgriculteur = ? AND statut = 'publiee' AND masquee = 0",
                            [$id, $actor])->rowCount() === 1;
    }

    public function moderer(int $id, bool $masquer): bool
    {
        $avant = $masquer ? 0 : 1;
        return $this->query("UPDATE annonces_residus SET masquee = ?
                            WHERE idAnnonce = ? AND statut = 'publiee' AND masquee = ?",
                            [1 - $avant, $id, $avant])->rowCount() === 1;
    }

    public function envoyer(int $actor, int $id, ?string $quantite, string $message): bool
    {
        return $this->query("INSERT INTO demandes_residus (idAnnonce, idAgriculteur, quantiteSouhaitee, message)
                            SELECT idAnnonce, ?, ?, ? FROM annonces_residus
                            WHERE idAnnonce = ? AND idAgriculteur <> ? AND statut = 'publiee' AND masquee = 0
                              AND (? IS NULL OR quantite >= CAST(? AS DECIMAL(12,3)))",
                            [$actor, $quantite, $message, $id, $actor, $quantite, $quantite])->rowCount() === 1;
    }

    public function traiter(int $actor, int $id, string $statut): bool
    {
        $scope = match ($statut) {
            'annulee' => 'd.idAgriculteur = ?',
            'refusee' => 'a.idAgriculteur = ?',
            'acceptee' => "a.idAgriculteur = ? AND a.statut = 'publiee' AND a.masquee = 0
                           AND (d.quantiteSouhaitee IS NULL OR a.quantite >= d.quantiteSouhaitee)",
        };
        return $this->query("UPDATE demandes_residus d JOIN annonces_residus a ON a.idAnnonce = d.idAnnonce
                            SET d.statut = ?, d.dateReponse = CURRENT_TIMESTAMP
                            WHERE d.idDemande = ? AND d.statut = 'en_attente' AND $scope",
                            [$statut, $id, $actor])->rowCount() === 1;
    }
}
