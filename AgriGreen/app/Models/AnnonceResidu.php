<?php
declare(strict_types=1);

/**
 * Entite du Module C, sans persistance ni traitement metier.
 * Association Agriculteur representee par proprietaireId.
 * UML decimal : string decimale pour eviter les approximations de float.
 * UML datetime : DateTimeImmutable.
 * UML StatutAnnonce : string (PHP 8.0 sans enum native).
 * Les valeurs du statut ne sont pas definies dans le diagramme fourni.
 * Operations UML prevues, non implementees :
 * publier(), modifier(), fermer(), masquer(), retablir().
 */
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
