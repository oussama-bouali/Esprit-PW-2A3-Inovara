<?php
declare(strict_types=1);

final class ResidusInput
{
    public static function listing(): AnnonceResidu
    {
        $location = InputValidator::text(InputValidator::post('localisation'), 'Localisation', 150);
        if (!preg_match('/\p{L}/u', $location)) {
            throw new DomainException('La localisation doit contenir au moins une lettre.');
        }
        return new AnnonceResidu(
            InputValidator::text(InputValidator::post('titre'), 'Titre', 120),
            InputValidator::text(InputValidator::post('type'), 'Type de résidu', 80),
            self::quantity(InputValidator::post('quantite')),
            InputValidator::choice(InputValidator::post('unite'), AnnonceResidu::UNITS, 'Unité'),
            $location,
            InputValidator::text(InputValidator::post('description'), 'Description', 280, false)
        );
    }

    public static function demand(): DemandeResidu
    {
        return new DemandeResidu(
            self::quantity(InputValidator::post('quantite')),
            InputValidator::text(InputValidator::post('message'), 'Message', 1000)
        );
    }

    public static function filters(bool $admin): array
    {
        $filters = [];
        foreach (['titre' => 120, 'type' => 80, 'localisation' => 150] as $field => $max) {
            $filters[$field] = InputValidator::text(self::get($field), ucfirst($field), $max, false);
        }
        foreach (['min', 'max'] as $key) {
            $value = self::get($key);
            $filters[$key] = $value === '' ? '' : self::quantity($value);
        }
        if ($filters['max'] !== '' && (float) $filters['min'] > (float) $filters['max']) {
            throw new DomainException('La quantité minimale dépasse la quantité maximale.');
        }
        $filters['unite'] = InputValidator::choice(self::get('unite') ?: 'kg', AnnonceResidu::UNITS, 'Unité');
        $filters['tri'] = InputValidator::choice(self::get('tri') ?: 'recent', ['recent', 'ancien'], 'Tri');
        $filters['statut'] = $admin ? InputValidator::choice(self::get('statut'), ['', 'publiee', 'fermee', 'masquee'], 'Statut') : '';
        $filters['p'] = InputValidator::integer(self::get('p') ?: '1', 'Page');
        return $filters;
    }

    public static function dates(): array
    {
        $from = self::get('du');
        $to = self::get('au');
        if ($from !== '') InputValidator::date($from, 'Date de début');
        if ($to !== '') InputValidator::date($to, 'Date de fin');
        if ($from !== '' && $to !== '' && $from > $to) {
            throw new DomainException('La date de début doit précéder la date de fin.');
        }
        return [$from, $to];
    }

    public static function get(string $key): string
    {
        $value = $_GET[$key] ?? '';
        if (!is_string($value)) throw new DomainException('Paramètre invalide.');
        return trim($value);
    }

    private static function quantity(string $value): string
    {
        return InputValidator::decimal($value, 'Quantité', false, 10);
    }
}
