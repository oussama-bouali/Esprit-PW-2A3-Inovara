<?php
declare(strict_types=1);

final class AccountController extends BaseController
{
    private function field(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) && !str_contains($value, chr(0)) ? $value : '';
    }

    private function details(bool $admin, bool $creating): UserModel
    {
        $name = trim($this->field('name'));
        $email = strtolower(trim($this->field('email')));
        $password = $this->field('password');
        $role = $admin ? $this->field('role') : 'agriculteur';
        if (!preg_match('/\A[a-zA-Z0-9_-]{3,50}\z/', $name)) {
            throw new DomainException('Choisissez un identifiant de 3 à 50 caractères (lettres, chiffres, tiret ou tiret bas).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            throw new DomainException('Saisissez une adresse e-mail valide.');
        }
        if (($creating || $password !== '') && (!preg_match('/\A.{8,}\z/us', $password) || strlen($password) > 72)) {
            throw new DomainException('Utilisez au moins 8 caractères et au maximum 72 octets pour le mot de passe.');
        }
        if (!in_array($role, ['agriculteur', 'admin'], true)) {
            throw new DomainException('Choisissez un rôle proposé.');
        }
        return new UserModel($name, $email, $role, $password);
    }

    public function render(string $zone, string $file, string $title, string $page): void
    {
        $error = '';
        $notice = $_SESSION['notice'] ?? '';
        unset($_SESSION['notice']);
        $admin = $zone === 'back';
        $account = currentAccount();
        $accounts = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($_SESSION['csrf'], $this->field('csrf'))) {
                stopPage(403, 'Formulaire expiré. Rechargez la page.');
            }
            try {
                if ($page === 'deconnexion') {
                    clearIdentity();
                    redirectPage('accueil');
                }
                $users = new UserController(database());
                if ($page === 'connexion') {
                    $user = $users->byEmail(strtolower(trim($this->field('email'))));
                    $password = $this->field('password');
                    if (!$user || $password === '' || strlen($password) > 72 || !password_verify($password, $user['password_hash'])) {
                        throw new DomainException('Adresse e-mail ou mot de passe incorrect.');
                    }
                    clearIdentity();
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['session_version'] = (int) $user['session_version'];
                    $_SESSION['last_seen'] = time();
                    redirectPage($user['role'] === 'admin' ? 'admin-utilisateurs' : 'parcelles');
                }
                if ($page === 'inscription') {
                    $users->create($this->details(false, true));
                    $_SESSION['notice'] = 'Votre compte agriculteur est créé. Connectez-vous.';
                    redirectPage('connexion');
                }
                if ($page === 'admin-utilisateurs') {
                    $action = $this->field('action');
                    if (!in_array($action, ['create', 'update', 'delete'], true)) {
                        throw new DomainException('Action inconnue.');
                    }
                    $target = filter_var($this->field('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($action !== 'create' && !$target) {
                        throw new DomainException('Compte introuvable.');
                    }
                    $values = $action === 'delete' ? null : $this->details(true, $action === 'create');
                    $users->manage((int) $account['id'], (int) $account['session_version'], $target ?: 0, $action, $values);
                    $_SESSION['notice'] = 'Modification enregistrée.';
                    redirectPage('admin-utilisateurs');
                }
                stopPage(405, 'Méthode indisponible.');
            } catch (DomainException $exception) {
                http_response_code(422);
                $error = $exception->getMessage();
            } catch (PDOException $exception) {
                $code = (int) ($exception->errorInfo[1] ?? 0);
                if ($code === 19) {
                    $code = str_contains($exception->getMessage(), 'FOREIGN KEY') ? 787 : 2067;
                }
                $error = match ($code) {
                    1062, 2067 => 'Cet identifiant ou cette adresse e-mail est déjà utilisé.',
                    1451, 787 => 'Ce compte possède des données agricoles. Sa suppression est bloquée.',
                    default => throw $exception,
                };
                http_response_code(409);
            }
        }
        if ($page === 'admin-utilisateurs') {
            $accounts = (new UserController(database()))->all();
        }
        require __DIR__ . '/../Views/account.php';
    }
}
