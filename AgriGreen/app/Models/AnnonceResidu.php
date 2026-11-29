<?php
declare(strict_types=1);

final class AnnonceResidu
{
    public function __construct(
        private int $idAnnonce,
        private int $proprietaireId,
        private string $titre,
        private string $typeResidu,
        private string $localisation,
        private string $quantite,
        private string $unite,
        private string $statut,
        private DateTimeImmutable $datePublication
    ) {
    }

    public function getIdAnnonce(): int { return $this->idAnnonce; }
    public function getProprietaireId(): int { return $this->proprietaireId; }
    public function getTitre(): string { return $this->titre; }
    public function getTypeResidu(): string { return $this->typeResidu; }
    public function getLocalisation(): string { return $this->localisation; }
    public function getQuantite(): string { return $this->quantite; }
    public function getUnite(): string { return $this->unite; }
    public function getStatut(): string { return $this->statut; }
    public function getDatePublication(): DateTimeImmutable { return $this->datePublication; }
}
