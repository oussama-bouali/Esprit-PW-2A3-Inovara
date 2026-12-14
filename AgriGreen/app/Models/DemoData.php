<?php
declare(strict_types=1);

/** Conservé uniquement pour compatibilité : les vues utilisent les données réelles MySQL. */
final class DemoData
{
    public static function all(): array
    {
        return [
            'parcelles' => [],
            'cultures' => [],
            'plans' => [],
            'annonces' => [],
            'equipements' => [],
            'articles' => [],
            'categories' => [],
            'depenses' => [],
        ];
    }
}
