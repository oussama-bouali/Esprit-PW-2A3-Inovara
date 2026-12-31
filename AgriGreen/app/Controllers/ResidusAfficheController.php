<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/ResidusAffiche.php';

/** Espace agriculteur : statistiques personnelles, affiche imprimable et page ouverte par le QR code. */
final class ResidusAfficheController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $admin = false;
        $account = currentAccount();
        $actor = (int) ($account['id'] ?? 0); // 0 : visiteur sans compte, sur la page du QR code uniquement
        $_SESSION['residus_csrf'] ??= bin2hex(random_bytes(32));
        $csrf = $_SESSION['residus_csrf'];
        $repository = new ResidusRepository(database());
        $posters = new ResidusAffiche(database());
        $context = ['page' => $page, 'title' => $title, 'data' => [], 'error' => '',
            'notice' => $_SESSION['residus_notice'] ?? ''];
        unset($_SESSION['residus_notice']);

        if ($page === 'residus-statistiques') {
            $stats = $listings = [];
            $from = $to = '';
            try {
                [$from, $to] = ResidusInput::dates();
                $stats = $repository->statistics($from, $to, $actor);
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
            }
            if (($_GET['format'] ?? '') === 'json') {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode($stats ?: ['error' => $context['error']], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
                return;
            }
            $listings = $posters->listings($actor);
            $totals = ResidusAffiche::totals($listings);
            require __DIR__ . '/../Views/front/layout.php';
            return;
        }

        try {
            $id = InputValidator::integer(ResidusInput::get('id'), 'Annonce');
        } catch (DomainException) {
            stopPage(404, 'Annonce introuvable.');
        }
        if ($page === 'residus-scan' && ($account['role'] ?? '') === 'admin') {
            header('Location: ' . route('admin-annonces') . '&id=' . $id, true, 303);
            return;
        }
        if ($page === 'residus-scan' && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf'] ?? null;
            if (!is_string($token) || !hash_equals($csrf, $token)) {
                stopPage(403, 'Formulaire expiré. Rechargez la page.');
            }
            try {
                $_SESSION['residus_notice'] = $this->answer($repository, $posters, $id, $actor);
                header('Location: ' . route('residus-scan') . '&id=' . $id, true, 303);
                return;
            } catch (DomainException $error) {
                http_response_code(422);
                $context['error'] = $error->getMessage();
            }
        }

        $details = $repository->detail($id, $actor, false);
        $owner = $details && (int) $details['user_id'] === $actor;
        if ($page === 'residus-affiche') {
            if (!$owner) {
                // Autre compte ou autre navigateur : montrer l'annonce, l'affiche reste réservée à son auteur.
                header('Location: ' . route('residus-scan') . '&id=' . $id, true, 303);
                return;
            }
            $base = ResidusAffiche::publicBase();
            $target = ($base ?? 'http://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1')) . '/index.php?page=residus-scan&id=' . $id;
            $temporary = $base !== null && preg_match('/\.(lhr\.life|trycloudflare\.com)\z/', (string) parse_url($base, PHP_URL_HOST)) === 1;
        } else {
            $decision = null;
            $demands = [];
            if (!$actor) {
                $_SESSION['residu_scan_retour'] = $id;
            } elseif ($details && !$owner) {
                $posters->visit($id, $actor);
                $decision = $posters->decision($id, $actor);
            }
            foreach ($actor ? $repository->demands($actor) : [] as $row) {
                if ((int) $row['annonce_id'] === $id) $demands[] = $row;
            }
            if (!$details) http_response_code(404);
        }
        require __DIR__ . '/../Views/front/layout.php';
    }

    /** Applique la réponse donnée depuis le téléphone et renvoie le message à afficher. */
    private function answer(ResidusRepository $repository, ResidusAffiche $posters, int $listing, int $actor): string
    {
        $action = InputValidator::choice(InputValidator::post('action'),
            ['request', 'decline', 'cancel', 'accept', 'reject'], 'Action');
        if ($action === 'request') {
            $repository->changeDemand($actor, $listing, 'request', ResidusInput::demand());
            $posters->decide($listing, $actor, ResidusAffiche::INTERESTED);
            return 'Votre demande est envoyée à l’agriculteur.';
        }
        if ($action === 'decline') {
            $row = $repository->detail($listing, $actor, false);
            if (!$row || (int) $row['user_id'] === $actor) {
                throw new DomainException('Annonce introuvable ou non autorisée.');
            }
            $posters->decide($listing, $actor, ResidusAffiche::DECLINED);
            return 'Annonce refusée. Vous pouvez encore changer d’avis.';
        }
        $repository->changeDemand($actor, InputValidator::integer(InputValidator::post('id'), 'Demande'), $action, null);
        return match ($action) {
            'accept' => 'Demande acceptée.',
            'reject' => 'Demande refusée.',
            default => 'Demande annulée.',
        };
    }
}
