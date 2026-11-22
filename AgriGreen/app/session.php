<?php
declare(strict_types=1);

function database(): PDO
{
    static $db;
    if ($db instanceof PDO) { return $db; }
    $dsn = getenv('AGRIGREEN_DSN');
    if (!$dsn) {
        $localFile = dirname(__DIR__, 2) . '/.agrigreen-local/validation.sqlite';
        if (!is_file($localFile)) {
            throw new RuntimeException('Connexion à la base non configurée.');
        }
        $dsn = 'sqlite:' . $localFile;
    }
    $db = new PDO($dsn, getenv('AGRIGREEN_DB_USER') ?: '', getenv('AGRIGREEN_DB_PASSWORD') ?: '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('PRAGMA busy_timeout = 5000');
    }
    return $db;
}

function beginSession(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path' => '/']);
    session_name('agrigreen_session');
    session_start();
    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] >= 1800) {
        clearIdentity();
    }
    $_SESSION['last_seen'] = time();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function clearIdentity(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function redirectPage(string $page): never
{
    header('Location: ' . route($page), true, 303);
    exit;
}

function currentAccount(): ?array
{
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    $account = (new UserController(database()))->byId((int) $_SESSION['user_id']);
    if (!$account || (int) $account['session_version'] !== ($_SESSION['session_version'] ?? null)) {
        clearIdentity();
        return null;
    }
    return $account;
}

function stopPage(int $status, string $message): never
{
    http_response_code($status);
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>AgriGreen</title><main><h1>AgriGreen</h1><p>'
        . e($message) . '</p><a href="' . route('accueil') . '">Accueil</a></main></html>';
    exit;
}
