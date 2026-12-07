<?php
declare(strict_types=1);

final class EquipmentHealthScore
{
    public static function evaluate(array $equipment, ?DateTimeImmutable $today = null): array
    {
        $today ??= new DateTimeImmutable('today');
        $conditionPoints = match ($equipment['etat'] ?? '') {
            'Opérationnel' => 50,
            'Maintenance prévue' => 30,
            'Hors service' => 0,
            default => 0,
        };

        $acquired = DateTimeImmutable::createFromFormat('!Y-m-d', (string)($equipment['date_acquisition'] ?? ''));
        $ageYears = null;
        $agePoints = 0;
        if ($acquired && $acquired->format('Y-m-d') === ($equipment['date_acquisition'] ?? '') && $acquired <= $today) {
            $ageYears = $acquired->diff($today)->y;
            $agePoints = match (true) {
                $ageYears < 2 => 20,
                $ageYears < 5 => 15,
                $ageYears <= 10 => 10,
                default => 5,
            };
        }

        $maintenanceCount = max(0, (int)($equipment['maintenance_count'] ?? 0));
        $maintenancePoints = match (true) {
            $maintenanceCount === 0 => 10,
            $maintenanceCount <= 2 => 15,
            default => 20,
        };

        $maintenanceCost = max(0.0, (float)($equipment['maintenance_cost'] ?? 0));
        $costPoints = match (true) {
            $maintenanceCost <= 0 => 5,
            $maintenanceCost <= 500 => 6,
            $maintenanceCost <= 2000 => 8,
            default => 10,
        };

        $score = max(0, min(100, $conditionPoints + $agePoints + $maintenancePoints + $costPoints));
        $classification = match (true) {
            $score >= 80 => 'Excellent',
            $score >= 60 => 'Bon état',
            $score >= 40 => 'État moyen',
            default => 'État critique',
        };

        $recommendations = match ($classification) {
            'Excellent' => ['Continuer le suivi régulier et consigner chaque intervention.'],
            'Bon état' => ['Maintenir les inspections périodiques et suivre les opérations de maintenance.'],
            'État moyen' => ['Planifier une inspection de l’équipement et vérifier les points d’usure.'],
            default => ['Faire réaliser une inspection technique professionnelle avant la prochaine utilisation.'],
        };
        if ($ageYears !== null && $ageYears >= 10) {
            $recommendations[] = 'L’équipement a au moins 10 ans : vérifier particulièrement les composants liés à l’usure.';
        }
        if ($maintenanceCount === 0) {
            $recommendations[] = 'Aucune maintenance enregistrée : compléter l’historique pour améliorer le suivi.';
        }

        return [
            'health_score' => $score,
            'health_classification' => $classification,
            'condition_points' => $conditionPoints,
            'age_points' => $agePoints,
            'maintenance_points' => $maintenancePoints,
            'cost_points' => $costPoints,
            'age_years' => $ageYears,
            'recommendations' => $recommendations,
        ];
    }
}
