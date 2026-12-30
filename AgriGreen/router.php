<?php
declare(strict_types=1);
// Router for the PHP development server. Only front controller and public assets are served.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if ($path === '/' || $path === '/index.php') {
    require __DIR__ . '/index.php';
    return true;
}
$mimeTypes = [
    'css' => 'text/css; charset=UTF-8',
    'js' => 'application/javascript; charset=UTF-8',
    'png' => 'image/png',
    'gif' => 'image/gif',
    'svg' => 'image/svg+xml',
    'webp' => 'image/webp',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'ico' => 'image/x-icon',
    'obj' => 'text/plain; charset=UTF-8',
    'glb' => 'model/gltf-binary',
];
$asset = str_contains($path, chr(0)) ? false : realpath(__DIR__ . $path);
$ext = $asset ? strtolower(pathinfo($asset, PATHINFO_EXTENSION)) : '';
if ($asset && str_starts_with($asset, realpath(__DIR__ . '/public') . DIRECTORY_SEPARATOR)
    && is_file($asset) && isset($mimeTypes[$ext])) {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($docRoot !== false && $docRoot === realpath(__DIR__)) {
        return false;
    }
    header('Content-Type: ' . $mimeTypes[$ext]);
    header('Content-Length: ' . (string) filesize($asset));
    readfile($asset);
    return true;
}
http_response_code(404);
echo 'Page introuvable.';
return true;
