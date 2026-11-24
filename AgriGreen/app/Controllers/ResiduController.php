<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/ResiduRepository.php';

class ResiduController extends BaseController
{
    private ResiduRepository $repository;
    private int $actor;
    private bool $admin;

    public function render(string $zone, string $file, string $title, string $page): void
    {
        $this->admin = $page === 'admin-annonces';
        $account = currentAccount();
        if (!$account) {
            redirectPage('connexion');
        }
        if (!in_array($account['role'], $this->admin ? ['admin'] : ['user', 'agriculteur'], true)) {
            stopPage(403, 'Accès refusé.');
        }
        $this->actor = (int) $account['id'];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!hash_equals($_SESSION['csrf'], $this->field('csrf'))) {
                stopPage(403, 'Jeton de sécurité invalide.');
            }
            $this->repository = new ResiduRepository(database());
            try {
                if (!$this->mutate()) {
                    throw new InvalidArgumentException('Action indisponible. Vérifiez le statut, la quantité et vos droits.');
                }
                $_SESSION['residu_flash'][$page] = ['message' => 'Action enregistrée.', 'ok' => true];
            } catch (InvalidArgumentException $error) {
                $_SESSION['residu_flash'][$page] = ['message' => $error->getMessage(), 'ok' => false];
            }
            redirectPage($page);
        }

        $this->repository = new ResiduRepository(database());
        parent::render($zone, $file, $title, $page);
    }

    protected function data(string $page): array
    {
        $flash = $_SESSION['residu_flash'][$page] ?? null;
        unset($_SESSION['residu_flash'][$page]);
        $annonces = $this->repository->annonces($this->admin ? null : $this->actor);
        $data = ['annonces' => $annonces, 'flash' => $flash, 'csrf' => $_SESSION['csrf']];
        if (!$this->admin) {
            $data['annonces'] = array_filter($annonces, fn ($row) =>
                $row['annonce']->getProprietaireId() !== $this->actor);
            $data['mes_annonces'] = array_filter($annonces, fn ($row) =>
                $row['annonce']->getProprietaireId() === $this->actor);
            $data['envoyees'] = $this->repository->demandes($this->actor, false);
            $data['recues'] = $this->repository->demandes($this->actor, true);
        }
        return $data;
    }

    private function mutate(): bool
    {
        $action = $this->field('action');
        if ($this->admin) {
            return in_array($action, ['masquer', 'retablir'], true)
                && $this->repository->moderer($this->id(), $action === 'masquer');
        }
        return match ($action) {
            'publier' => $this->publier(),
            'modifier' => $this->repository->modifier($this->actor, $this->id(), $this->annonceFields()),
            'fermer' => $this->repository->fermer($this->actor, $this->id()),
            'envoyer' => $this->repository->envoyer($this->actor, $this->id(),
                $this->quantite(true), $this->validateText('message', 2000, 'Message', false)),
            'accepter' => $this->repository->traiter($this->actor, $this->id(), 'acceptee'),
            'refuser' => $this->repository->traiter($this->actor, $this->id(), 'refusee'),
            'annuler' => $this->repository->traiter($this->actor, $this->id(), 'annulee'),
            default => false,
        };
    }

    private function publier(): bool
    {
        $this->repository->publier($this->actor, [...$this->annonceFields(), $this->validateText('unite', 20, 'Unité')]);
        return true;
    }

    private function annonceFields(): array
    {
        return [
            $this->validateText('titre', 150, 'Titre'),
            $this->validateText('type', 100, 'Type de résidu'),
            $this->validateText('localisation', 150, 'Localisation'),
            $this->quantite(),
        ];
    }

    private function field(string $name): string
    {
        $value = $_POST[$name] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    private function validateText(string $name, int $max, string $label, bool $required = true): string
    {
        $value = $this->field($name);
        if ($required && $value === '') {
            throw new InvalidArgumentException("Le champ « $label » est obligatoire.");
        }
        if ((isset($_POST[$name]) && !is_string($_POST[$name]))
            || !preg_match('/\A.{0,' . $max . '}\z/us', $value)) {
            throw new InvalidArgumentException("Le champ « $label » doit contenir au maximum $max caractères valides.");
        }
        return $value;
    }

    private function id(): int
    {
        $value = $this->field('id');
        $id = preg_match('/\A[1-9][0-9]{0,9}\z/', $value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['max_range' => 2147483647]])
            : false;
        if ($id === false) {
            throw new InvalidArgumentException('Identifiant invalide.');
        }
        return $id;
    }

    private function quantite(bool $optional = false): ?string
    {
        $value = str_replace(',', '.', $this->field('quantite'));
        if (isset($_POST['quantite']) && !is_string($_POST['quantite'])) {
            throw new InvalidArgumentException('Quantité invalide.');
        }
        if ($optional && $value === '') {
            return null;
        }
        if (!preg_match('/\A[0-9]{1,9}(?:\.[0-9]{1,3})?\z/', $value) || !preg_match('/[1-9]/', $value)) {
            throw new InvalidArgumentException('Indiquez une quantité positive avec au plus trois décimales.');
        }
        return $value;
    }
}
