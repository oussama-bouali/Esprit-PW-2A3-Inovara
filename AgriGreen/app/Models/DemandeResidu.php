<?php
declare(strict_types=1);

final class DemandeResidu
{
    public const PENDING = 'En attente';
    public const ACCEPTED = 'Acceptée';
    public const REJECTED = 'Refusée';
    public const CANCELLED = 'Annulée';

    public function __construct(
        public readonly string $quantite,
        public readonly string $message
    ) {}

    public static function nextStatus(string $action): string
    {
        return match ($action) {
            'accept' => self::ACCEPTED,
            'reject' => self::REJECTED,
            'cancel' => self::CANCELLED,
            default => throw new DomainException('Action inconnue.')
        };
    }
}
