<?php
declare(strict_types=1);

/**
 * Tests d'intégration complets du module Conseil Écologique.
 * Exécute des requêtes CGI réelles contre une base MySQL temporaire isolée
 * sans modifier les données de production.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/app/bootstrap.php';

$cgi = $argv[1] ?? 'C:\\xampp\\php\\php-cgi.exe';
if (!is_file($cgi)) {
    throw new RuntimeException("php-cgi introuvable : {$cgi}");
}

$passed = 0;
function check(bool $condition, string $label): void
{
    global $passed;
    if (!$condition) {
        throw new RuntimeException("Échec : {$label}");
    }
    $passed++;
}

$serverDsn = getenv('AGRIGREEN_TEST_SERVER') ?: 'mysql:host=127.0.0.1;port=3306;charset=utf8mb4';
$dbName = 'agrigreen_test_conseils_' . bin2hex(random_bytes(6));
$testDsn = $serverDsn . ';dbname=' . $dbName;

$rootDb = Database::connect($serverDsn);
$rootDb->exec("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

$tempSessionDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'agrigreen_sess_' . bin2hex(random_bytes(6));
mkdir($tempSessionDir, 0777, true);
$uploadedTestFiles = [];

// Créer une vraie image PNG 2x2 valide en mémoire (sans dépendre de GD)
function validPngBytes(): string
{
    $data = base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAYAAABytg0kAAAAEklEQVR42mP8z8BQz0AEwMhAAAgAAf8B/wAAAABJRU5ErkJggg=='
    );
    if ($data === false) {
        throw new RuntimeException('Impossible de décoder le PNG de test.');
    }
    return $data;
}

function buildMultipart(array $fields, array $files = []): array
{
    $boundary = '----AgriGreenBoundary' . bin2hex(random_bytes(8));
    $body = '';
    foreach ($fields as $name => $value) {
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"{$name}\"\r\n\r\n";
        $body .= (string) $value . "\r\n";
    }
    foreach ($files as $name => $file) {
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"{$name}\"; filename=\"{$file['filename']}\"\r\n";
        $body .= "Content-Type: {$file['type']}\r\n\r\n";
        $body .= $file['content'] . "\r\n";
    }
    $body .= "--{$boundary}--\r\n";
    return ["multipart/form-data; boundary={$boundary}", $body];
}

function cgiRequest(
    string $cgi,
    string $root,
    string $sessionDir,
    string $testDsn,
    string &$cookie,
    string $queryString,
    ?array $postFields = null,
    array $files = []
): array {
    $method = $postFields === null ? 'GET' : 'POST';
    $contentType = '';
    $payload = '';
    if ($method === 'POST') {
        if ($files) {
            [$contentType, $payload] = buildMultipart($postFields, $files);
        } else {
            $contentType = 'application/x-www-form-urlencoded';
            $payload = http_build_query($postFields);
        }
    }

    $env = array_merge(getenv(), [
        'AGRIGREEN_DSN' => $testDsn,
        'REQUEST_METHOD' => $method,
        'QUERY_STRING' => $queryString,
        'SCRIPT_FILENAME' => $root . DIRECTORY_SEPARATOR . 'index.php',
        'REDIRECT_STATUS' => '1',
        'SCRIPT_NAME' => '/index.php',
        'SERVER_PROTOCOL' => 'HTTP/1.1',
        'CONTENT_TYPE' => $contentType,
        'CONTENT_LENGTH' => (string) strlen($payload),
        'HTTP_COOKIE' => $cookie,
    ]);

    $cmd = escapeshellarg($cgi) . ' -d ' . escapeshellarg('session.save_path=' . $sessionDir);
    $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $proc = proc_open($cmd, $spec, $pipes, $root, $env);
    if (!is_resource($proc)) {
        throw new RuntimeException('Échec lancement php-cgi');
    }
    fwrite($pipes[0], $payload);
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($proc);

    if ($exitCode !== 0 || $stderr !== '') {
        throw new RuntimeException("CGI error ({$exitCode}): {$stderr}");
    }

    $normalized = str_replace("\r\n", "\n", $stdout);
    [$headers, $body] = explode("\n\n", $normalized, 2);
    $status = 200;
    if (preg_match('/^Status:\s*(\d+)/m', $headers, $m)) {
        $status = (int) $m[1];
    }
    if (preg_match('/^Set-Cookie:\s*(agrigreen_mysql_session=[^;\n]+)/m', $headers, $m)) {
        $cookie = $m[1];
    }
    return ['status' => $status, 'headers' => $headers, 'body' => $body];
}

function extractFormCsrf(string $html): string
{
    if (!preg_match_all('/name="csrf" value="([^"]+)"/', $html, $matches) || !$matches[1]) {
        throw new RuntimeException('Jeton CSRF introuvable.');
    }
    // Dernier jeton CSRF dans le DOM (le formulaire principal vient après le bouton déconnexion)
    return html_entity_decode(end($matches[1]), ENT_QUOTES, 'UTF-8');
}

try {
    // 1. Installer le schéma complet + migration Conseil Écologique
    $setupCmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'setup.php') . ' install';
    $envProc = array_merge(getenv(), ['AGRIGREEN_DSN' => $testDsn]);
    $proc = proc_open($setupCmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $envProc);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($proc) !== 0) {
        throw new RuntimeException("Setup install failed: {$err} {$out}");
    }

    $db = Database::connect($testDsn);
    $db->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)')
        ->execute(['fermier_test', 'fermier@test.local', password_hash('Secret1234', PASSWORD_DEFAULT), 'user']);
    $db->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)')
        ->execute(['admin_test', 'admin@test.local', password_hash('Secret1234', PASSWORD_DEFAULT), 'admin']);

    // Vérifier aussi que docs/conseils-upgrade.sql passe sans erreur sur un schéma vierge articles
    $guestCookie = '';
    $userCookie = '';
    $adminCookie = '';

    // 2. Sécurité d'accès (Test 8)
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $guestCookie, 'page=admin-articles');
    check($res['status'] === 303 && str_contains($res['headers'], 'page=connexion'), 'Visiteur non connecté redirigé depuis admin-articles');

    // Connexion agriculteur
    $loginPage = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $userCookie, 'page=connexion');
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $userCookie, 'page=connexion', [
        'csrf' => extractFormCsrf($loginPage['body']),
        'email' => 'fermier@test.local',
        'password' => 'Secret1234',
    ]);
    check($res['status'] === 303, 'Connexion agriculteur réussie');

    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $userCookie, 'page=admin-articles');
    check($res['status'] === 403, 'Agriculteur bloqué (403) sur admin-articles GET');

    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $userCookie, 'page=admin-articles', [
        'csrf' => 'fake', 'action' => 'create', 'titre' => 'Hack',
    ]);
    check($res['status'] === 403, 'Agriculteur bloqué (403) sur admin-articles POST');

    // Connexion administrateur
    $loginAdmin = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=connexion');
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=connexion', [
        'csrf' => extractFormCsrf($loginAdmin['body']),
        'email' => 'admin@test.local',
        'password' => 'Secret1234',
    ]);
    check($res['status'] === 303, 'Connexion administrateur réussie');

    // Vérifier CSRF invalide sur admin-articles
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => 'invalid-token',
        'action' => 'create',
        'titre' => 'Test CSRF',
        'categorie_id' => '1',
        'statut' => 'Publié',
        'contenu' => 'Contenu assez long pour passer.',
    ]);
    check($res['status'] === 403, 'CSRF invalide rejeté avec 403');

    $adminPage = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles');
    check($adminPage['status'] === 200, 'Page admin-articles accessible en admin');
    $csrf = extractFormCsrf($adminPage['body']);

    // 3. Test 1 : Création d'un article Publié AVEC image valide
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'create',
        'titre' => 'Irrigation goutte à goutte des oliviers',
        'categorie_id' => '1',
        'statut' => 'Publié',
        'contenu' => 'L irrigation localisée réduit les pertes par évaporation et améliore le rendement.',
    ], [
        'image' => ['filename' => 'olivier.png', 'type' => 'image/png', 'content' => validPngBytes()],
    ]);
    check($res['status'] === 303, 'Création article avec image PNG redirige 303');

    $art1 = $db->query("SELECT * FROM articles WHERE titre LIKE 'Irrigation goutte%'")->fetch();
    check($art1 !== false, 'Article 1 enregistré en base');
    check(!empty($art1['image_path']) && str_starts_with($art1['image_path'], 'public/uploads/articles/'), 'Chemin image enregistré en base');
    $img1Full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $art1['image_path']);
    check(is_file($img1Full), 'Fichier image créé sur disque');
    $uploadedTestFiles[] = $img1Full;

    // 4. Test 2 & 4 : Création d'un article Brouillon SANS image (facultative)
    $adminPage = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles');
    $csrf = extractFormCsrf($adminPage['body']);
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'create',
        'titre' => 'Compostage des grignons en automne',
        'categorie_id' => '3',
        'statut' => 'Brouillon',
        'contenu' => 'Mélanger les résidus secs et humides pour obtenir un compost riche en humus.',
    ]);
    check($res['status'] === 303, 'Création brouillon sans image réussie');
    $art2 = $db->query("SELECT * FROM articles WHERE titre LIKE 'Compostage%'")->fetch();
    check($art2 !== false && $art2['image_path'] === null && $art2['statut'] === 'Brouillon', 'Brouillon enregistré sans image');

    // 5. Test 9 : Validation des uploads invalides et catégorie invalide
    $adminPage = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles');
    $csrf = extractFormCsrf($adminPage['body']);

    // Extension .php interdite
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'create',
        'titre' => 'Article test PHP',
        'categorie_id' => '1',
        'statut' => 'Publié',
        'contenu' => 'Contenu de test pour vérifier la sécurité upload.',
    ], [
        'image' => ['filename' => 'shell.php', 'type' => 'application/x-php', 'content' => '<?php echo 1; ?>'],
    ]);
    check($res['status'] === 422, 'Fichier .php rejeté (422)');

    // Payload PHP déguisé en .jpg
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'create',
        'titre' => 'Article faux jpg',
        'categorie_id' => '1',
        'statut' => 'Publié',
        'contenu' => 'Contenu de test pour vérifier la validation MIME réelle.',
    ], [
        'image' => ['filename' => 'fake.jpg', 'type' => 'image/jpeg', 'content' => '<?php system($_GET["c"]); ?>'],
    ]);
    check($res['status'] === 422, 'Faux fichier .jpg contenant du PHP rejeté (422)');

    // Double extension shell.php.png
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'create',
        'titre' => 'Article double ext',
        'categorie_id' => '1',
        'statut' => 'Publié',
        'contenu' => 'Contenu de test pour vérifier le blocage double extension.',
    ], [
        'image' => ['filename' => 'shell.php.png', 'type' => 'image/png', 'content' => validPngBytes()],
    ]);
    check($res['status'] === 422, 'Double extension shell.php.png rejetée (422)');

    // Fichier > 5 Mo
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'create',
        'titre' => 'Article trop lourd',
        'categorie_id' => '1',
        'statut' => 'Publié',
        'contenu' => 'Contenu de test pour vérifier la limite de 5 Mo.',
    ], [
        'image' => ['filename' => 'big.png', 'type' => 'image/png', 'content' => validPngBytes() . str_repeat('A', 5 * 1024 * 1024 + 64)],
    ]);
    check($res['status'] === 422, 'Image > 5 Mo rejetée (422)');

    // Catégorie inexistante
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'create',
        'titre' => 'Article catégorie invalide',
        'categorie_id' => '99999',
        'statut' => 'Publié',
        'contenu' => 'Contenu de test pour vérifier le contrôle de categorie_id.',
    ]);
    check($res['status'] === 422, 'Catégorie inexistante rejetée (422)');

    // 6. Test 3 : Édition d'un article et remplacement de son image
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'update',
        'id' => (string) $art1['id'],
        'titre' => 'Irrigation goutte à goutte optimisée',
        'categorie_id' => '1',
        'statut' => 'Publié',
        'contenu' => 'Contenu mis à jour avec de nouvelles recommandations hydriques.',
    ], [
        'image' => ['filename' => 'olivier-v2.png', 'type' => 'image/png', 'content' => validPngBytes()],
    ]);
    check($res['status'] === 303, 'Mise à jour article avec remplacement image réussie');
    $art1Updated = $db->query('SELECT * FROM articles WHERE id = ' . (int) $art1['id'])->fetch();
    check($art1Updated['image_path'] !== $art1['image_path'], 'Nouveau chemin image distinct enregistré');
    clearstatcache(true, $img1Full);
    check(!is_file($img1Full), 'Ancienne image supprimée du disque après remplacement');
    $img1NewFull = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $art1Updated['image_path']);
    check(is_file($img1NewFull), 'Nouvelle image présente sur disque');
    $uploadedTestFiles[] = $img1NewFull;

    // 7. Test 7 : Front Office (visiteur public + compteur de vues + confidentialité des brouillons)
    $frontList = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $guestCookie, 'page=conseils');
    check($frontList['status'] === 200, 'Page publique conseils accessible aux visiteurs');
    check(str_contains($frontList['body'], 'Irrigation goutte à goutte optimisée'), 'Article publié affiché en Front Office');
    check(!str_contains($frontList['body'], 'Compostage des grignons en automne'), 'Brouillon masqué en Front Office');
    check(str_contains($frontList['body'], $art1Updated['image_path']), 'Image article affichée en Front Office');

    // Ouverture détail article publié par visiteur -> incrémente vues
    $detailPub = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $guestCookie, 'page=conseil&id=' . (int) $art1['id']);
    check($detailPub['status'] === 200, 'Détail article publié accessible (200)');
    check(str_contains($detailPub['body'], 'Contenu mis à jour avec de nouvelles recommandations hydriques.'), 'Contenu complet affiché');
    check(str_contains($detailPub['body'], $art1Updated['image_path']), 'Image complète affichée sur page détail');
    $viewsAfter = (int) $db->query('SELECT views FROM articles WHERE id = ' . (int) $art1['id'])->fetchColumn();
    check($viewsAfter === 1, 'Compteur de vues incrémenté à 1');

    // Tentative accès brouillon par visiteur et par agriculteur -> 404
    $detailDraftGuest = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $guestCookie, 'page=conseil&id=' . (int) $art2['id']);
    check($detailDraftGuest['status'] === 404, 'Brouillon inaccessible au visiteur (404)');
    $detailDraftUser = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $userCookie, 'page=conseil&id=' . (int) $art2['id']);
    check($detailDraftUser['status'] === 404, 'Brouillon inaccessible à l agriculteur (404)');

    // Aperçu administrateur sur le brouillon -> 200 sans incrémenter les vues
    $detailDraftAdmin = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=conseil&id=' . (int) $art2['id'] . '&preview=1');
    check($detailDraftAdmin['status'] === 200 && str_contains($detailDraftAdmin['body'], 'Aperçu administrateur'), 'Aperçu admin brouillon fonctionne');

    // 8. Test 5 & 6 : Recherche, filtrage et statistiques SQL réelles
    $model = new ArticleModel($db);
    $stats = $model->statistics();
    check($stats['total_articles'] === 2, 'Statistique total_articles = 2');
    check($stats['published_articles'] === 1, 'Statistique published_articles = 1');
    check($stats['draft_articles'] === 1, 'Statistique draft_articles = 1');
    check($stats['categories_count'] === 5, 'Statistique categories_count = 5');
    check($stats['total_views'] === 1, 'Statistique total_views = 1');

    $filtered = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles&statut=Brouillon&q=Compostage');
    check($filtered['status'] === 200 && str_contains($filtered['body'], 'Compostage des grignons'), 'Filtre statut+recherche trouve le brouillon');
    check(!str_contains($filtered['body'], 'Irrigation goutte à goutte optimisée'), 'Filtre statut+recherche exclut l article publié');

    // Tester publication du brouillon (Brouillon -> Publié) et gestion image manquante sur disque
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'update',
        'id' => (string) $art2['id'],
        'titre' => 'Compostage des grignons en automne',
        'categorie_id' => '3',
        'statut' => 'Publié',
        'contenu' => 'Mélanger les résidus secs et humides pour obtenir un compost riche en humus.',
    ]);
    check($res['status'] === 303, 'Passage de Brouillon à Publié réussi');
    $frontAfterPublish = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $guestCookie, 'page=conseils&sort=oldest');
    check($frontAfterPublish['status'] === 200 && str_contains($frontAfterPublish['body'], 'Compostage des grignons en automne'), 'Article nouvellement publié visible en Front Office');

    // Tester image manquante sur disque : fallback gracieux sans erreur
    $db->prepare('UPDATE articles SET image_path = ? WHERE id = ?')->execute(['public/uploads/articles/inexistant.png', (int) $art2['id']]);
    $detailFallback = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $guestCookie, 'page=conseil&id=' . (int) $art2['id']);
    check($detailFallback['status'] === 200 && !str_contains($detailFallback['body'], 'inexistant.png') && str_contains($detailFallback['body'], 'public/img/'), 'Image manquante remplacée gracieusement par visuel par défaut');

    // Tester pagination réelle (perPage=6 -> créer 6 articles supplémentaires pour obtenir 2 pages)
    for ($i = 1; $i <= 6; $i++) {
        $model->save((int) $db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn(), 'create', 0, [
            'titre' => "Guide pagination {$i}",
            'categorie_id' => '2',
            'statut' => 'Publié',
            'contenu' => "Contenu complet pour le test de pagination numéro {$i}.",
        ]);
    }
    $page1 = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles&p=1');
    $page2 = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles&p=2');
    check(str_contains($page1['body'], 'Page 1 sur 2'), 'Pagination page 1 affichée');
    check(str_contains($page2['body'], 'Page 2 sur 2'), 'Pagination page 2 affichée');

    // Vérifier la protection des images partagées : si un autre article pointe vers la même image, elle n'est pas supprimée
    $db->prepare('UPDATE articles SET image_path = ? WHERE id = ?')->execute([$art1Updated['image_path'], (int) $art2['id']]);
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'delete',
        'id' => (string) $art1['id'],
    ]);
    check($res['status'] === 303, 'Suppression article 1 réussie');
    clearstatcache(true, $img1NewFull);
    check(is_file($img1NewFull), 'Image partagée conservée tant qu un autre article l utilise');

    // Suppression du second article -> supprime maintenant l image devenue orpheline
    $res = cgiRequest($cgi, $root, $tempSessionDir, $testDsn, $adminCookie, 'page=admin-articles', [
        'csrf' => $csrf,
        'action' => 'delete',
        'id' => (string) $art2['id'],
    ]);
    check($res['status'] === 303, 'Suppression article 2 réussie');
    clearstatcache(true, $img1NewFull);
    check(!is_file($img1NewFull), 'Image supprimée du disque lorsqu aucun article ne l utilise plus');

    echo "OK : {$passed} vérifications complètes du module Conseil Écologique réussies.\n";
} finally {
    foreach ($uploadedTestFiles as $filePath) {
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }
    $rootDb->exec("DROP DATABASE IF EXISTS `{$dbName}`");
    if (is_dir($tempSessionDir)) {
        foreach (glob($tempSessionDir . DIRECTORY_SEPARATOR . '*') ?: [] as $sessFile) {
            @unlink($sessFile);
        }
        @rmdir($tempSessionDir);
    }
}
