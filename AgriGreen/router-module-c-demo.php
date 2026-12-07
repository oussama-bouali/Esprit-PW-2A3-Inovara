<?php
declare(strict_types=1);

// Dedicated demo entry point. Restrict clients before the application or assets execute.
$bind = getenv('AGRIGREEN_DEMO_BIND') ?: '127.0.0.1';
$prefix = filter_var(getenv('AGRIGREEN_DEMO_PREFIX') ?: '32', FILTER_VALIDATE_INT,
    ['options'=>['min_range'=>1,'max_range'=>32]]);
$client = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
$source = filter_var($bind, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4);
if (!$client || !$source || !$prefix || (ip2long($client) >> (32-$prefix)) !== (ip2long($source) >> (32-$prefix))) {
    http_response_code(403);
    echo 'Réseau de démonstration uniquement.';
    return true;
}
return require __DIR__ . '/router.php';
