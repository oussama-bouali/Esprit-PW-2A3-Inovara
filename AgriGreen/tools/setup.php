<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $db = database();
    if (($argv[1] ?? '') === 'admin') {
        if (!isset($argv[2])) {
            echo 'E-mail du compte à promouvoir : ';
        }
        $email = trim($argv[2] ?? (string) fgets(STDIN));
        $query = $db->prepare("UPDATE users SET role = 'admin', session_version = session_version + 1 WHERE email = ? AND role <> 'admin'");
        $query->execute([$email]);
        if (!$query->rowCount()) {
            throw new RuntimeException('Compte introuvable ou déjà administrateur.');
        }
        echo "Rôle administrateur activé. Reconnectez-vous.\n";
    } elseif (($argv[1] ?? '') === 'install') {
        $files = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? ['local-sqlite.sql'] : ['users.sql', 'module-a.sql'];
        foreach ($files as $file) {
            $db->exec(file_get_contents(dirname(__DIR__) . '/docs/' . $file));
        }
        $db->query('SELECT id, name, email, password_hash, role, session_version FROM users LIMIT 0');
        echo "Base AgriGreen prête.\n";
    } else {
        throw new RuntimeException('Utilisez install ou admin.');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
