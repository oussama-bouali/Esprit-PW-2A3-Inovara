<?php
declare(strict_types=1);

/**
 * Entite du Module C, sans persistance ni traitement metier.
 * Association AnnonceResidu representee par annonceId.
 * Association Agriculteur representee par demandeurId.
 * UML decimal? : ?string decimale pour eviter les approximations de float.
 * UML datetime : DateTimeImmutable ; datetime? : ?DateTimeImmutable.
 * UML StatutDemande : string (PHP 8.0 sans enum native).
 * Les valeurs du statut ne sont pas definies dans le diagramme de classes fourni.
 * Operations UML prevues, non implementees :
 * envoyer(), accepter(), refuser(), annuler().
 */
final class DemandeResidu
{
    public function __construct(
        private int $idDemande,
        private int $annonceId,
        private int $demandeurId,
        private ?string $quantiteSouhaitee,
        private string $message,
        private string $statut,
        private DateTimeImmutable $dateEnvoi,
        private ?DateTimeImmutable $dateReponse
    ) {
    }

    public function getIdDemande(): int { return $this->idDemande; }
    public function getAnnonceId(): int { return $this->annonceId; }
    public function getIdAnnonce(): int { return $this->getAnnonceId(); }
    public function getDemandeurId(): int { return $this->demandeurId; }
    public function getQuantiteSouhaitee(): ?string { return $this->quantiteSouhaitee; }
    public function getMessage(): string { return $this->message; }
    public function getStatut(): string { return $this->statut; }
    public function getDateEnvoi(): DateTimeImmutable { return $this->dateEnvoi; }
    public function getDateReponse(): ?DateTimeImmutable { return $this->dateReponse; }
}
