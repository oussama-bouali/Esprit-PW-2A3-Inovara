<?php
declare(strict_types=1);

final class EquipementRules
{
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
