<?php
declare(strict_types=1);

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
