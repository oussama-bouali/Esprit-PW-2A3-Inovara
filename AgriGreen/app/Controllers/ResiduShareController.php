<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/ResiduPoster.php';
require_once __DIR__ . '/../Models/ResiduQrMetrics.php';

final class ResiduShareController extends BaseController
{
    public function render(string $zone, string $file, string $title, string $page): void
    {
        $db = database();
        $repo = new ResidusRepository($db);
        $metrics = new ResiduQrMetrics($db);
        $account = currentAccount();
        $actor = (int) ($account['id'] ?? 0);
        $isAdmin = ($account['role'] ?? '') === 'admin';
        $context = ['page'=>$page,'title'=>$title,'data'=>[],'error'=>''];
        try {
            if ($page === 'admin-residus-qr') {
                [$from,$to] = ResidusInput::dates();
                $type = InputValidator::text(ResidusInput::get('type'), 'Type', 80, false);
                $number = ResidusInput::get('id');
                $id = $number === '' ? null : InputValidator::integer($number,'Annonce');
                $context['data'] = $metrics->summary($from,$to,$id,$type);
                try { ResiduPoster::url(1); $qrConfigured = true; } catch (DomainException) { $qrConfigured = false; }
                require __DIR__ . '/../Views/back/layout.php';
                return;
            }
            $id = InputValidator::integer(ResidusInput::get('id'),'Annonce');
            if ($page === 'residu-public') {
                $row = $repo->publicListing($id);
                if (!$row) stopPage(404,'Annonce introuvable.');
                if (($_GET['format'] ?? '') === 'json') {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['stock'=>$row['disponible'],'attribue'=>$row['attribue'],
                        'quantite'=>$row['quantite'],'unite'=>$row['unite'],'statut'=>$row['statut']], JSON_THROW_ON_ERROR);
                    return;
                }
                $_SESSION['residu_qr_visitor'] ??= bin2hex(random_bytes(16));
                $metrics->visit($id, $_SESSION['residu_qr_visitor']);
                if (!$actor) $_SESSION['residu_return'] = $id;
                require __DIR__ . '/../Views/front/layout.php';
                return;
            }
            if (!$actor) redirectPage('connexion');
            $row = $repo->detail($id, $actor, $isAdmin);
            if (!$row || (!$isAdmin && (int) $row['user_id'] !== $actor)) stopPage(404,'Annonce introuvable.');
            $publicUrl = ResiduPoster::url($id);
            if (($_GET['format'] ?? '') === 'png') {
                if ($_SERVER['REQUEST_METHOD'] !== 'GET') stopPage(405,'Méthode indisponible.');
                header('Content-Type: image/png');
                if (isset($_GET['download'])) header('Content-Disposition: attachment; filename="residu-' . $id . '.png"');
                echo ResiduPoster::png(ResiduPoster::matrix($publicUrl));
                return;
            }
            $csrf = $_SESSION['residu_poster_csrf'] ??= bin2hex(random_bytes(32));
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $token = $_POST['csrf'] ?? '';
                if (!is_string($token) || !hash_equals($csrf,$token)) stopPage(403,'Formulaire expiré.');
                $options = ResiduPoster::options();
                $bytes = ResiduPoster::pdf($row,ResiduPoster::matrix($publicUrl),$options);
                $metrics->poster($id,$options['papier']);
                header('Content-Type: application/pdf');
                $disposition = ($_POST['sortie'] ?? '') === 'imprimer' ? 'inline' : 'attachment';
                header('Content-Disposition: ' . $disposition . '; filename="affiche-residu-' . $id . '-' . $options['papier'] . '.pdf"');
                echo $bytes;
                return;
            }
            $listingTotals = $metrics->summary('', '', $id, '')['totals'];
            require __DIR__ . '/../Views/front/layout.php';
        } catch (DomainException $error) {
            stopPage(422,$error->getMessage());
        }
    }
}
