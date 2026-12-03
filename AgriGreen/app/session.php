<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

function beginSession(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'path' => '/']);
    if (PHP_SAPI === 'cli-server') {
        $project = dirname(__DIR__);
        // Browser cookies are shared across ports on the same host.
        $instance = substr(hash('sha256', $project . '|' . ($_SERVER['SERVER_PORT'] ?? '')), 0, 16);
        $directory = $project . '/.agrigreen-local/sessions/' . $instance;
        if ((!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory))
            || !is_writable($directory)) {
            throw new RuntimeException('AgriGreen session directory is not writable.');
        }
        session_save_path($directory);
        session_name('agrigreen_session_' . $instance);
    } else {
        session_name('agrigreen_mysql_session');
    }
    if (!session_start()) {
        throw new RuntimeException('AgriGreen could not start the PHP session.');
    }
    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] >= 1800) {
        clearIdentity();
    }
    $_SESSION['last_seen'] = time();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function clearIdentity(): void
{
    $_SESSION = [];
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('AgriGreen could not regenerate the PHP session ID.');
    }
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
