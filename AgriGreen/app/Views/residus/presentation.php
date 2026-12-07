<?php
declare(strict_types=1);

function residuArt(string $type): string
{
    $file = match (true) {
        preg_match('/oliv|grignon/iu', $type) === 1 => 'olivier',
        preg_match('/maïs|mais/iu', $type) === 1 => 'mais',
        preg_match('/compost/iu', $type) === 1 => 'compost',
        preg_match('/végét|feuill|déchet/iu', $type) === 1 => 'vegetaux',
        preg_match('/paille|blé|céréale/iu', $type) === 1 => 'paille',
        default => 'generique',
    };
    return $file;
}

function residuBadge(string $status, bool $masked = false): void
{
    $status = $masked && $status !== AnnonceResidu::CLOSED ? 'Masquée' : $status;
    $tone = match ($status) {
        'Publiée', 'Acceptée' => 'green',
        'En attente' => 'gold',
        'Masquée', 'Suspendue', 'Refusée' => 'clay',
        default => 'neutral',
    };
    echo '<span class="residu-badge residu-badge--' . $tone . '">' . e($status) . '</span>';
}
