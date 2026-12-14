<?php
declare(strict_types=1);

final class AnnonceResidu
{
    public const UNITS = ['kg', 't', 'L', 'm³'];
    public const PUBLISHED = 'Publiée';
    public const CLOSED = 'Fermée';
    public const SUSPENDED = 'Suspendue';

    public function __construct(
        public readonly string $titre,
        public readonly string $type,
        public readonly string $quantite,
        public readonly string $unite,
        public readonly string $localisation,
        public readonly string $description = ''
    ) {}

    public function fields(): array
    {
        return [$this->titre, $this->type, $this->quantite, $this->unite, $this->localisation, $this->description];
    }

    public static function isPublic(array $row): bool
    {
        return $row['statut'] === self::PUBLISHED && !(int) $row['masquee'];
    }
}
