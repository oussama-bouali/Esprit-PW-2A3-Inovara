<?php
declare(strict_types=1);

final class ParcellePresentation
{
    public const STATUTS = [
        'parcelles' => ['production' => 'En production', 'preparation' => 'En préparation', 'jachere' => 'En jachère'],
        'cultures' => ['production' => 'En production', 'preparation' => 'En préparation', 'recoltee' => 'Récoltée'],
    ];
    public const ILLUSTRATIONS = [
        'olivier' => ['Olivier', 'public/img/04_olivier.png'],
        'ble' => ['Blé', 'public/stitch/assets/images/paille-ble.webp'],
    ];

    public static function input(string $table, array $input): array
    {
        $status = InputValidator::choice($input['statut'] ?: 'production', array_keys(self::STATUTS[$table]), 'Statut');
        if ($table === 'parcelles') {
            return [
                'sol' => InputValidator::text($input['sol'], 'Type de sol', 80, false) ?: null,
                'statut' => $status,
                'description' => InputValidator::text($input['description'], 'Description', 500, false) ?: null,
            ];
        }

        $harvest = $input['recolte'] === '' ? null : InputValidator::date($input['recolte'], 'Date prévue de récolte');
        if ($harvest !== null && $harvest < $input['plantation']) {
            throw new DomainException('La récolte prévue doit suivre la plantation.');
        }
        return [
            'recolte' => $harvest,
            'statut' => $status,
            'variete' => InputValidator::text($input['variete'], 'Variété', 100, false) ?: null,
            'notes' => InputValidator::text($input['notes'], 'Notes', 500, false) ?: null,
            'illustration' => $input['illustration'] === '' ? null : InputValidator::choice(
                $input['illustration'], array_keys(self::ILLUSTRATIONS), 'Image de culture'
            ),
        ];
    }
}
