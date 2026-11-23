<?php
declare(strict_types=1);

/**
 * app/Models/IrrigationPlanModel.php
 * Modèle Plan d'irrigation (MVC strict : attributs privés, getters/setters, fromArray).
 * Aucune requête SQL ni logique métier.
 */
class IrrigationPlanModel
{
    private int $id = 0;
    private int $userId = 0;
    private string $nom = '';
    private string $parcelleCode = '';
    private string $culture = '';
    private string $methode = 'Goutte-à-goutte';
    private int $frequenceJours = 2;
    private float $quantitePrevueM3 = 15.0;
    private int $dureePrevueMin = 45;
    private ?string $prochainArrosage = null;
    private string $statut = 'Actif';
    private string $notes = '';
    private string $createdAt = '';
    private string $updatedAt = '';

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

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function getParcelleCode(): string
    {
        return $this->parcelleCode;
    }

    public function getCulture(): string
    {
        return $this->culture;
    }

    public function getMethode(): string
    {
        return $this->methode;
    }

    public function getFrequenceJours(): int
    {
        return $this->frequenceJours;
    }

    public function getQuantitePrevueM3(): float
    {
        return $this->quantitePrevueM3;
    }

    public function getDureePrevueMin(): int
    {
        return $this->dureePrevueMin;
    }

    public function getProchainArrosage(): ?string
    {
        return $this->prochainArrosage;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function getNotes(): string
    {
        return $this->notes;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): string
    {
        return $this->updatedAt;
    }

    // ------------------------------------------------------------
    // SETTERS
    // ------------------------------------------------------------
    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function setNom(string $nom): void
    {
        $this->nom = $nom;
    }

    public function setParcelleCode(string $parcelleCode): void
    {
        $this->parcelleCode = $parcelleCode;
    }

    public function setCulture(string $culture): void
    {
        $this->culture = $culture;
    }

    public function setMethode(string $methode): void
    {
        $this->methode = $methode;
    }

    public function setFrequenceJours(int $frequenceJours): void
    {
        $this->frequenceJours = $frequenceJours;
    }

    public function setQuantitePrevueM3(float $quantitePrevueM3): void
    {
        $this->quantitePrevueM3 = $quantitePrevueM3;
    }

    public function setDureePrevueMin(int $dureePrevueMin): void
    {
        $this->dureePrevueMin = $dureePrevueMin;
    }

    public function setProchainArrosage(?string $prochainArrosage): void
    {
        $this->prochainArrosage = $prochainArrosage;
    }

    public function setStatut(string $statut): void
    {
        $this->statut = $statut;
    }

    public function setNotes(string $notes): void
    {
        $this->notes = $notes;
    }

    public function setCreatedAt(string $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function setUpdatedAt(string $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    // ------------------------------------------------------------
    // CONVERT ARRAY TO OBJECT
    // ------------------------------------------------------------
    public static function fromArray(array $row): self
    {
        $plan = new self();
        $plan->setId((int) ($row['id'] ?? 0));
        $plan->setUserId((int) ($row['user_id'] ?? 0));
        $plan->setNom((string) ($row['nom'] ?? ''));
        $plan->setParcelleCode((string) ($row['parcelle_code'] ?? ''));
        $plan->setCulture((string) ($row['culture'] ?? ''));
        $plan->setMethode((string) ($row['methode'] ?? 'Goutte-à-goutte'));
        $plan->setFrequenceJours((int) ($row['frequence_jours'] ?? 2));
        $plan->setQuantitePrevueM3((float) ($row['quantite_prevue_m3'] ?? 15.0));
        $plan->setDureePrevueMin((int) ($row['duree_prevue_min'] ?? 45));
        $plan->setProchainArrosage(isset($row['prochain_arrosage']) && $row['prochain_arrosage'] !== '' ? (string) $row['prochain_arrosage'] : null);
        $plan->setStatut((string) ($row['statut'] ?? 'Actif'));
        $plan->setNotes((string) ($row['notes'] ?? ''));
        $plan->setCreatedAt((string) ($row['created_at'] ?? ''));
        $plan->setUpdatedAt((string) ($row['updated_at'] ?? ''));

        return $plan;
    }
}
