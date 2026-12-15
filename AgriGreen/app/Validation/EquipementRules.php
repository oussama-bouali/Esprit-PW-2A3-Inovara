<?php
declare(strict_types=1);

final class EquipementRules
{
    public static function filters(array $query, array $options): array
    {
        $read = static function (string $key) use ($query): string {
            $value = $query[$key] ?? '';
            if (!is_string($value)) {
                throw new DomainException('Filtre invalide.');
            }
            return trim($value);
        };
        $search = InputValidator::text($read('q'), 'Recherche', 100, false);
        $type = $read('type');
        $state = $read('etat');
        $dateFrom = $read('date_from');
        $dateTo = $read('date_to');
        if ($type !== '') {
            $type = InputValidator::choice($type, $options['types'], 'Type');
        }
        if ($state !== '') {
            $state = InputValidator::choice($state, $options['states'], 'État');
        }
        $dateFrom = $dateFrom === '' ? '' : InputValidator::date($dateFrom, 'Date de début');
        $dateTo = $dateTo === '' ? '' : InputValidator::date($dateTo, 'Date de fin');
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            throw new DomainException('La date de début doit précéder la date de fin.');
        }
        return ['q' => $search, 'type' => $type, 'etat' => $state, 'date_from' => $dateFrom, 'date_to' => $dateTo];
    }

    public static function equipement(array $values): array
    {
        $nom = InputValidator::text((string)($values['nom'] ?? ''), 'Nom', 100);
        $type = InputValidator::text((string)($values['type'] ?? ''), 'Type', 80);
        $etat = InputValidator::choice((string)($values['etat'] ?? ''), [
            'Opérationnel', 'Maintenance prévue', 'Hors service',
        ], 'État');
        $date = InputValidator::date((string)($values['date_acquisition'] ?? ''), 'Date d’acquisition');
        if ($date > date('Y-m-d')) {
            throw new DomainException('La date d’acquisition ne peut pas être dans le futur.');
        }
        return ['nom' => $nom, 'type' => $type, 'etat' => $etat, 'date_acquisition' => $date];
    }

    public static function maintenance(array $values): array
    {
        $equipementId = InputValidator::integer((string)($values['equipement_id'] ?? ''), 'Équipement');
        $date = InputValidator::date((string)($values['date_maintenance'] ?? ''), 'Date de maintenance');
        $description = InputValidator::text((string)($values['description'] ?? ''), 'Description', 250);
        $cout = InputValidator::decimal((string)($values['cout'] ?? ''), 'Coût', true, 9);
        return [
            'equipement_id' => $equipementId,
            'date_maintenance' => $date,
            'description' => $description,
            'cout' => $cout,
        ];
    }
}
