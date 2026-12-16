<?php
declare(strict_types=1);

/**
 * Tests complets du Forum d'Entraide Agricole & des Guides Santé Animale/Plantes :
 * - Publication de question avec obligation accept_rules = 1 côté serveur
 * - Réponses communautaires + notification cloche pour l'auteur + validation Meilleure réponse (Résolu)
 * - Modération Admin : suppression sujet/réponse, bannissement/débannissement et suppression définitive d'utilisateur
 * - Exports Excel (.xlsx) FO & BO + rendu FR/EN + Teaser Accueil + Spotlight Tableau de bord
 * - Présence des nouveaux guides Santé animale (Langue bleue / Bluetongue) et Santé des plantes dans Conseils écologiques
 */
require_once __DIR__ . '/../app/bootstrap.php';

$db = database();
$users = new UserController($db);
$model = new ForumModel($db);

$pass = 0;
$fail = 0;
function ok(bool $cond, string $label): void {
    global $pass, $fail;
    if ($cond) { $pass++; }
    else { $fail++; fwrite(STDERR, "FAIL: $label\n"); }
}

$sfx = bin2hex(random_bytes(3));
$u1Email = "forum1_$sfx@example.test";
$u2Email = "forum2_$sfx@example.test";
$u3Email = "forum3_$sfx@example.test";

try {
    $users->create(new UserModel("forum1_$sfx", $u1Email, 'user', 'ForumPass1'));
    $users->create(new UserModel("forum2_$sfx", $u2Email, 'user', 'ForumPass1'));
    $users->create(new UserModel("forum3_$sfx", $u3Email, 'user', 'ForumPass1'));
    $u1Id = (int) $users->byEmail($u1Email)['id'];
    $u2Id = (int) $users->byEmail($u2Email)['id'];
    $u3Id = (int) $users->byEmail($u3Email)['id'];
    $admin = $users->byEmail('admin@gmail.com');
    $adminId = (int) ($admin['id'] ?? 1);

    // 1. Guides Santé animale (Langue bleue / Bluetongue) & Santé des plantes présents dans Conseils écologiques
    $btvCnt = (int) $db->query("SELECT COUNT(*) FROM articles WHERE titre LIKE '%Langue bleue%' AND statut = 'Publié'")->fetchColumn();
    $plantCnt = (int) $db->query("SELECT COUNT(*) FROM articles WHERE categorie = 'Santé des plantes' AND statut = 'Publié'")->fetchColumn();
    $animCnt = (int) $db->query("SELECT COUNT(*) FROM articles WHERE categorie = 'Santé animale' AND statut = 'Publié'")->fetchColumn();
    ok($btvCnt >= 1 && $animCnt >= 4 && $plantCnt >= 3, 'Guides Santé animale (dont Langue bleue / Bluetongue) & Santé des plantes publiés');

    // 2. Sujet + Réponse + Cloche + Meilleure réponse
    $tid = $model->createTopic($u1Id, 'Symptômes langue bleue brebis ' . $sfx, 'Élevage & Santé animale', 'Mes brebis présentent une fièvre élevée, que conseillez-vous ?');
    ok($tid > 0, 'Création sujet Forum');
    $rid = $model->createReply($u2Id, $tid, 'Appelez le vétérinaire pour un anti-inflammatoire et isolez les brebis à l\'ombre.');
    ok($rid > 0, 'Création réponse Forum');

    $notifs = $model->replyNotifications($u1Id, false);
    ok($notifs['unread'] === 1 && ($notifs['items'][0]['type'] ?? '') === 'forum_reply', 'Réponse déclenche la cloche de notification de l\'auteur');
    ok($model->markReplyNotificationRead($u1Id, $rid) && $model->replyNotifications($u1Id, false)['unread'] === 0, 'Marquage lu de la notification de réponse');

    $model->markBestReply($u1Id, $tid, $rid);
    $afterBest = $model->findTopic($tid);
    ok(($afterBest['statut'] ?? '') === 'Résolu' && (int) ($afterBest['best_reply_id'] ?? 0) === $rid, 'Validation Meilleure réponse passe le sujet en Résolu');

    // 3. Bannissement masque les sujets de l'auteur en FO
    $tBan = $model->createTopic($u3Id, 'Post hors sujet ' . $sfx, 'Conseils généraux', 'Contenu non conforme pour test modération.');
    $users->banUser($adminId, $u3Id, 'Contenu politique interdit');
    $foList = $model->listTopics(['q' => $sfx], false);
    ok(count($foList) === 1 && (int) $foList[0]['id'] === $tid, 'Sujet d\'un auteur banni masqué en Front Office');
    $users->unbanUser($u3Id);

    // 4. CGI E2E : accept_rules=1, FO FR/EN, Admin modération (delete_user inclus), Excel FO/BO, Accueil & Dashboard
    $cgi = 'C:/xampp/php/php-cgi.exe';
    $root = dirname(__DIR__);
    $sessDir = sys_get_temp_dir() . '/agrigreen_frm_' . $sfx;
    @mkdir($sessDir, 0700, true);
    $cgiCall = static function (string $qs, string $method, array $post, string &$cookie) use ($cgi, $root, $sessDir): array {
        $payload = http_build_query($post);
        $env = array_merge(getenv(), [
            'REQUEST_METHOD' => $method, 'QUERY_STRING' => $qs,
            'SCRIPT_FILENAME' => $root . '/index.php', 'REDIRECT_STATUS' => '1',
            'SCRIPT_NAME' => '/index.php', 'SERVER_PROTOCOL' => 'HTTP/1.1',
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
            'CONTENT_LENGTH' => (string) strlen($payload),
            'HTTP_COOKIE' => $cookie,
            'HTTP_ACCEPT' => 'text/html',
        ]);
        $p = proc_open([$cgi, '-d', 'session.save_path=' . $sessDir], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $env);
        fwrite($pipes[0], $payload); fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]); proc_close($p);
        $pos = strpos($out, "\r\n\r\n"); $sep = 4;
        if ($pos === false) { $pos = strpos($out, "\n\n"); $sep = 2; }
        $head = $pos !== false ? substr($out, 0, $pos) : $out;
        $body = $pos !== false ? substr($out, $pos + $sep) : '';
        $st = preg_match('/^Status:\s*(\d+)/mi', $head, $m) ? (int) $m[1] : 200;
        if (preg_match_all('/^Set-Cookie:\s*(agrigreen_mysql_session=[^;\r\n]+)/mi', $head, $cm)) {
            $cookie = end($cm[1]);
        }
        return [$st, $head, $body, $err];
    };

    // Accueil public avant connexion : ferme 3D + teaser #forum-preview en vue classique
    $cGuest = '';
    [$stHome3d, , $bHome3d, $eHome3d] = $cgiCall('page=accueil', 'GET', [], $cGuest);
    [$stHome, , $bHome, $eHome] = $cgiCall('page=accueil&view=classic', 'GET', [], $cGuest);
    ok($stHome3d === 200 && str_contains($bHome3d, 'data-f3d-jump="forum"') && $stHome === 200 && str_contains($bHome, 'id="forum-preview"') && !preg_match('/Warning|Fatal/i', $bHome3d . $eHome3d . $bHome . $eHome), 'Ferme 3D + Teaser #forum-preview présents sur l\'Accueil public');

    // Connexion agriculteur 1
    $cU1 = '';
    [, , $bL] = $cgiCall('page=connexion', 'GET', [], $cU1);
    preg_match('/name="csrf" value="([^"]+)"/', $bL, $m);
    $cgiCall('page=connexion', 'POST', ['csrf' => html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), 'email' => $u1Email, 'password' => 'ForumPass1'], $cU1);

    // Dashboard agriculteur : ferme 3D + section autonome .forum-spotlight en vue classique
    [$stDash3d, , $bDash3d, $eDash3d] = $cgiCall('page=agriculteur', 'GET', [], $cU1);
    [$stDash, , $bDash, $eDash] = $cgiCall('page=agriculteur&view=classic', 'GET', [], $cU1);
    ok($stDash3d === 200 && str_contains($bDash3d, 'data-f3d-jump="forum"') && $stDash === 200 && str_contains($bDash, 'class="forum-spotlight"') && !preg_match('/Warning|Fatal/i', $bDash3d . $eDash3d . $bDash . $eDash), 'Ferme 3D + Section autonome .forum-spotlight présentes sur le Tableau de bord');

    // Page FO Forum FR + modale règlement
    [$stFo, , $bFo, $eFo] = $cgiCall('page=forum', 'GET', [], $cU1);
    ok($stFo === 200 && str_contains($bFo, 'data-frm-rules-modal') && str_contains($bFo, 'Symptômes langue bleue brebis ' . $sfx) && !preg_match('/Warning|Fatal/i', $bFo . $eFo), 'Rendu FO Forum FR + modale règlement, 0 warning');

    // Rejet publication sans accept_rules=1
    preg_match_all('/name="csrf" value="([^"]+)"/', $bFo, $mc);
    $fCsrf = html_entity_decode(end($mc[1]), ENT_QUOTES, 'UTF-8');
    [$stNoRule, , $bNoRule] = $cgiCall('page=forum', 'POST', [
        'csrf' => $fCsrf, 'action' => 'create_topic', 'accept_rules' => '0',
        'titre' => 'Test sans regle forum', 'categorie' => 'Cultures & Sols', 'contenu' => 'Contenu suffisamment long pour test.',
    ], $cU1);
    ok($stNoRule === 422 && str_contains($bNoRule, 'règlement'), 'Publication Forum bloquée côté serveur si accept_rules != 1');

    // Traduction Anglaise FO
    $cgiCall('page=langue&lang=en&back=index.php%3Fpage%3Dforum', 'GET', [], $cU1);
    [$stEn, , $bEn] = $cgiCall('page=forum', 'GET', [], $cU1);
    ok($stEn === 200 && str_contains($bEn, 'Warning — Agricultural Forum Rules'), 'Rendu FO Forum EN traduit');
    $cgiCall('page=langue&lang=fr&back=index.php%3Fpage%3Dforum', 'GET', [], $cU1);

    // Export Excel FO
    [$sxF, $hxF, $bxF] = $cgiCall('page=forum&export=xlsx', 'GET', [], $cU1);
    ok($sxF === 200 && str_starts_with($bxF, "PK\x03\x04") && str_contains($hxF, 'spreadsheetml'), 'Export FO Forum .xlsx valide');

    // Connexion Admin -> BO Modération Forum + suppression définitive d'utilisateur u3
    $cAdm = '';
    [, , $bAL] = $cgiCall('page=connexion', 'GET', [], $cAdm);
    preg_match('/name="csrf" value="([^"]+)"/', $bAL, $ma);
    $cgiCall('page=connexion', 'POST', ['csrf' => html_entity_decode($ma[1], ENT_QUOTES, 'UTF-8'), 'email' => 'admin@gmail.com', 'password' => '00000000'], $cAdm);

    [$stBo, , $bBo, $eBo] = $cgiCall('page=admin-forum', 'GET', [], $cAdm);
    ok($stBo === 200 && str_contains($bBo, 'admin_delete_topic_and_ban') && str_contains($bBo, 'admin_delete_user') && !preg_match('/Warning|Fatal/i', $bBo . $eBo), 'Rendu BO Admin Forum (suppression, ban et suppression utilisateur)');

    preg_match_all('/name="csrf" value="([^"]+)"/', $bBo, $mca);
    $aCsrf = html_entity_decode(end($mca[1]), ENT_QUOTES, 'UTF-8');
    $cgiCall('page=admin-forum', 'POST', ['csrf' => $aCsrf, 'action' => 'admin_delete_user', 'user_id' => (string) $u3Id], $cAdm);
    ok($users->byId($u3Id) === null && $model->findTopic($tBan) === null, 'Admin peut supprimer définitivement un utilisateur et ses sujets');

    [$sxA, $hxA, $bxA] = $cgiCall('page=admin-forum&export=xlsx', 'GET', [], $cAdm);
    ok($sxA === 200 && str_starts_with($bxA, "PK\x03\x04") && str_contains($hxA, 'spreadsheetml'), 'Export BO Admin Forum .xlsx valide');
} finally {
    $db->exec("DELETE FROM users WHERE email LIKE 'forum1_%@example.test' OR email LIKE 'forum2_%@example.test' OR email LIKE 'forum3_%@example.test'");
}

echo "Forum & Health Guides tests: $pass passed, $fail failed.\n";
exit($fail > 0 ? 1 : 0);
