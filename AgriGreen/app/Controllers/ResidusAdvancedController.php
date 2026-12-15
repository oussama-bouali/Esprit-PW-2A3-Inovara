<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/ResidusAdvanced.php';

final class ResidusAdvancedController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $admin = $zone === 'back';
        $context = ['page' => $page, 'title' => $title, 'data' => [], 'error' => ''];
        $repo = new ResidusAdvanced(database());
        $result = null;
        $from = $to = $type = $location = $amount = '';
        $unit = 'kg';
        $format = $_GET['format'] ?? '';
        try {
            $type = InputValidator::text(ResidusInput::get('type'), 'Type', 80, !$admin && isset($_GET['quantite']));
            if ($admin) {
                [$from, $to] = ResidusInput::dates();
                $result = $repo->impact($from, $to, $type);
            } elseif (isset($_GET['quantite'])) {
                $location = InputValidator::text(ResidusInput::get('localisation'), 'Localisation', 150);
                if (!preg_match('/\p{L}/u', $location)) throw new DomainException('La localisation doit contenir une lettre.');
                $amount = InputValidator::decimal(ResidusInput::get('quantite'), 'Quantité', false, 10);
                $unit = InputValidator::choice(ResidusInput::get('unite'), AnnonceResidu::UNITS, 'Unité');
                $result = $repo->recommendations((int) $_SESSION['user_id'], $type, $location, $amount, $unit);
            }
        } catch (DomainException $error) {
            http_response_code(422);
            $context['error'] = $error->getMessage();
        }
        if ($format === 'json' && $admin) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result ?? ['error' => $context['error']], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
            return;
        }
        if ($format === 'fragment' && !$admin) {
            header('Content-Type: ' . ($context['error'] ? 'text/plain' : 'text/html') . '; charset=utf-8');
            if ($context['error']) echo $context['error'];
            else require __DIR__ . '/../Views/residus/recommendation-results.php';
            return;
        }
        require __DIR__ . '/../Views/' . ($admin ? 'back' : 'front') . '/layout.php';
    }
}
