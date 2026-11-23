<?php
declare(strict_types=1);

/**
 * app/Models/ArrosageModel.php
 * Modèle Arrosage (MVC strict : attributs privés, getters/setters, fromArray).
 * Aucune requête SQL ni logique métier.
 */
class ArrosageModel
{
    private int $id = 0;
    private ?int $planId = null;
    private string $planNom = '';
    private int $userId = 0;
    private string $parcelleCode = '';
    private string $dateArrosage = '';
    private string $heureArrosage = '06:30:00';
    private float $quantiteEauM3 = 0.0;
    private int $dureeMinutes = 0;
    private string $methode = 'Goutte-à-goutte';
    private string $statut = 'Effectué';
    private string $observations = '';
    private string $createdAt = '';

    public function __construct()
    {
    }

    // ------------------------------------------------------------
    // GETTERS
    // ------------------------------------------------------------
    public function getId(): int
    {
        return $this->id;
    }

    public function getPlanId(): ?int
    {
        return $this->planId;
    }

    public function getPlanNom(): string
    {
        return $this->planNom;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getParcelleCode(): string
    {
        return $this->parcelleCode;
    }

    public function getDateArrosage(): string
    {
        return $this->dateArrosage;
    }

    public function getHeureArrosage(): string
    {
        return $this->heureArrosage;
    }

    public function getQuantiteEauM3(): float
    {
        return $this->quantiteEauM3;
    }

    public function getDureeMinutes(): int
    {
        return $this->dureeMinutes;
    }

    public function getMethode(): string
    {
        return $this->methode;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function getObservations(): string
    {
        return $this->observations;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    // ------------------------------------------------------------
    // SETTERS
    // ------------------------------------------------------------
    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setPlanId(?int $planId): void
    {
        $this->planId = $planId;
    }

    public function setPlanNom(string $planNom): void
    {
        $this->planNom = $planNom;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function setParcelleCode(string $parcelleCode): void
    {
        $this->parcelleCode = $parcelleCode;
    }

    public function setDateArrosage(string $dateArrosage): void
    {
        $this->dateArrosage = $dateArrosage;
    }

    public function setHeureArrosage(string $heureArrosage): void
    {
        $this->heureArrosage = $heureArrosage;
    }

    public function setQuantiteEauM3(float $quantiteEauM3): void
    {
        $this->quantiteEauM3 = $quantiteEauM3;
    }

    public function setDureeMinutes(int $dureeMinutes): void
    {
        $this->dureeMinutes = $dureeMinutes;
    }

    public function setMethode(string $methode): void
    {
        $this->methode = $methode;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function setObservations(string $observations): void
    {
        $this->observations = $observations;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    // ------------------------------------------------------------
    // CONVERT ARRAY TO OBJECT
    // ------------------------------------------------------------
    public static function fromArray(array $row): self
    {
        $arrosage = new self();
        $arrosage->setId((int) ($row['id'] ?? 0));
        $arrosage->setPlanId(isset($row['plan_id']) && $row['plan_id'] !== null && $row['plan_id'] !== '' ? (int) $row['plan_id'] : null);
        $arrosage->setPlanNom((string) ($row['plan_nom'] ?? ''));
        $arrosage->setUserId((int) ($row['user_id'] ?? 0));
        $arrosage->setParcelleCode((string) ($row['parcelle_code'] ?? ''));
        $arrosage->setDateArrosage((string) ($row['date_arrosage'] ?? ''));
        $arrosage->setHeureArrosage((string) ($row['heure_arrosage'] ?? '06:30:00'));
        $arrosage->setQuantiteEauM3((float) ($row['quantite_eau_m3'] ?? 0.0));
        $arrosage->setDureeMinutes((int) ($row['duree_minutes'] ?? 0));
        $arrosage->setMethode((string) ($row['methode'] ?? 'Goutte-à-goutte'));
        $arrosage->setStatut((string) ($row['statut'] ?? 'Effectué'));
        $arrosage->setObservations((string) ($row['observations'] ?? ''));
        $arrosage->setCreatedAt((string) ($row['created_at'] ?? ''));

        return $arrosage;
    }
}
