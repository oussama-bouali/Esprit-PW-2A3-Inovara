<?php
declare(strict_types=1);

/**
 * Tests complets du module Boutique Agricole :
 * - Règlement obligatoire (accept_rules=1)
 * - Publication avec photo + lecture média
 * - Filtres (type, prix min/max, mot-clé, tri)
 * - Achat / commande entre utilisateurs + acceptation vendeur
 * - Modération Admin : suppression d'annonce + bannissement vendeur + blocage connexion + débannissement
 * - Exports Excel (.xlsx) & CSV + rendu FR/EN
 */
require_once __DIR__ . '/../app/bootstrap.php';

$db = database();
$users = new UserController($db);
$model = new BoutiqueModel($db);

$pass = 0;
$fail = 0;
function ok(bool $cond, string $label): void {
    global $pass, $fail;
    if ($cond) { $pass++; }
    else { $fail++; fwrite(STDERR, "FAIL: $label\n"); }
}

$sfx = bin2hex(random_bytes(3));
$sellerEmail = "seller_$sfx@example.test";
$buyerEmail = "buyer_$sfx@example.test";
$sellerId = 0;
$buyerId = 0;

try {
    $users->create(new UserModel("seller_$sfx", $sellerEmail, 'user', 'BoutiquePass1'));
    $users->create(new UserModel("buyer_$sfx", $buyerEmail, 'user', 'BoutiquePass1'));
    $sellerId = (int) $users->byEmail($sellerEmail)['id'];
    $buyerId = (int) $users->byEmail($buyerEmail)['id'];

    // 1. Création de 2 produits : p1 avec stock = 5 (Animal -> tête(s)), p2 sans quantité (lot unique Véhicule -> unité(s))
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);
    $p1 = $model->createProduct($sellerId, [
        'nom' => 'Brebis Barbarine ' . $sfx, 'type' => 'Animal / Élevage',
        'prix' => '650.00', 'quantite' => 5, 'localisation' => 'Kairouan', 'contact' => '22111222',
        'description' => 'Troupeau sain vacciné',
    ], ['mime' => 'image/png', 'bytes' => $png]);
    $p2 = $model->createProduct($sellerId, [
        'nom' => 'Tracteur Massey ' . $sfx, 'type' => 'Véhicule & Matériel',
        'prix' => '28500.00', 'quantite' => null, 'localisation' => 'Béja', 'contact' => '22111222',
        'description' => 'Bon état général',
    ], null);
    ok($p1 > 0 && $p2 > 0, 'Création produits Boutique');
    $p1Row = $model->findById($p1);
    ok(($p1Row['unite'] ?? '') === 'tête(s)' && (int) ($p1Row['quantite'] ?? 0) === 5, 'Unité auto Animal = tête(s) et stock = 5');
    ok(($model->findById($p2)['unite'] ?? '') === 'unité(s)' && $model->findById($p2)['quantite'] === null, 'Unité auto Véhicule = unité(s) et quantité facultative NULL');
    $storedPhoto = $model->photo($p1);
    ok($storedPhoto !== null && $storedPhoto['mime'] === 'image/png' && $storedPhoto['bytes'] === $png, 'Lecture photo BLOB Boutique');

    // 2. Filtres : type + prix min/max + tri
    $byType = $model->listProducts(['type' => 'Animal / Élevage', 'q' => $sfx]);
    ok(count($byType) === 1 && (int) $byType[0]['id'] === $p1, 'Filtre par type Animal / Élevage');
    $byPrice = $model->listProducts(['prix_min' => '1000', 'prix_max' => '30000', 'q' => $sfx]);
    ok(count($byPrice) === 1 && (int) $byPrice[0]['id'] === $p2, 'Filtre par plage de prix min/max');
    $sortedDesc = $model->listProducts(['q' => $sfx, 'sort' => 'price_desc']);
    ok(count($sortedDesc) === 2 && (int) $sortedDesc[0]['id'] === $p2, 'Tri par prix décroissant');

    // 3. Achat / Commande + Interdiction d'acheter sa propre annonce
    $selfBuyBlocked = false;
    try { $model->createOrder($sellerId, $p1, 1, '22', 'test'); }
    catch (DomainException) { $selfBuyBlocked = true; }
    ok($selfBuyBlocked, 'Achat de sa propre annonce bloqué');

    // Vérifier blocage si commande > stock disponible
    $overStockBlocked = false;
    try { $model->createOrder($buyerId, $p1, 9, '99888777', 'Trop'); }
    catch (DomainException) { $overStockBlocked = true; }
    ok($overStockBlocked, 'Commande supérieure au stock bloquée');

    $ordId = $model->createOrder($buyerId, $p1, 2, '99888777', 'Intéressé par 2 têtes');
    ok($ordId > 0, 'Création commande acheteur');
    $sellerOrders = $model->ordersForUser($sellerId);
    ok(count($sellerOrders['received']) === 1 && (float) $sellerOrders['received'][0]['montant_total'] === 1300.0, 'Total commande calculé (2 x 650 = 1300 DT)');

    // Vérifier notifications vendeur (commande en attente fait sonner la cloche)
    $sellerNotifsPending = $model->orderNotifications($sellerId, false);
    ok($sellerNotifsPending['pending_received'] === 1 && $sellerNotifsPending['unread'] === 1 && ($sellerNotifsPending['items'][0]['type'] ?? '') === 'boutique_pending', 'Notification vendeur : commande en attente déclenche la cloche');

    $res1 = $model->updateOrderStatus($sellerId, $ordId, 'accept');
    $afterAcc = $model->ordersForUser($buyerId);
    ok(($afterAcc['sent'][0]['statut'] ?? '') === 'Acceptée', 'Commande acceptée par le vendeur');
    $p1After1 = $model->findById($p1);
    ok((int) $p1After1['quantite'] === 3 && $p1After1['statut'] === 'Disponible' && !$res1['sold_out'], 'Stock déduit automatiquement (5 -> 3) et encore Disponible');

    // Vérifier notifications après acceptation : vendeur = 0 en attente, acheteur = 1 acceptée non lue (cloche sonne)
    $sellerNotifsAfter = $model->orderNotifications($sellerId, false);
    $buyerNotifsAcc = $model->orderNotifications($buyerId, false);
    ok($sellerNotifsAfter['pending_received'] === 0, 'Notification vendeur effacée après acceptation');
    ok($buyerNotifsAcc['unread_accepted'] === 1 && ($buyerNotifsAcc['items'][0]['type'] ?? '') === 'boutique_accepted', 'Notification acheteur : commande acceptée déclenche la cloche');
    ok($model->markAcceptedNotificationRead($buyerId, $ordId), 'Marquage lu notification acheteur');
    ok($model->orderNotifications($buyerId, false)['unread_accepted'] === 0, 'Compteur non lu acheteur remis à 0 après lecture');

    // Commander les 3 restantes et accepter -> stock = 0, statut = Vendu, masqué du marché public!
    $ordId2 = $model->createOrder($buyerId, $p1, 3, '99888777', 'Je prends les 3 restantes');
    $res2 = $model->updateOrderStatus($sellerId, $ordId2, 'accept');
    $p1After2 = $model->findById($p1);
    ok((int) $p1After2['quantite'] === 0 && $p1After2['statut'] === 'Vendu' && $res2['sold_out'], 'Stock épuisé -> statut automatiquement Vendu');
    $inMarketAfterSold = $model->listProducts(['type' => 'Animal / Élevage', 'q' => $sfx], false);
    ok(count($inMarketAfterSold) === 0, 'Article épuisé masqué de la Boutique publique');

    // 4. Bannissement Admin + masquage des annonces + révocation session + débannissement
    $admin = $users->byEmail('admin@gmail.com');
    $adminId = (int) ($admin['id'] ?? 1);
    $beforeVer = (int) $users->byId($sellerId)['session_version'];
    $users->banUser($adminId, $sellerId, 'Contenu politique interdit');
    $bannedRow = $users->byId($sellerId);
    ok((int) $bannedRow['is_banned'] === 1, 'Utilisateur marqué banni en base');
    ok((int) $bannedRow['session_version'] > $beforeVer, 'session_version incrémentée (déconnexion immédiate)');
    $publicAfterBan = $model->listProducts(['q' => $sfx], false);
    ok(count($publicAfterBan) === 0, 'Annonces du vendeur banni masquées en Front Office');

    // Suppression Admin
    $model->deleteProduct($p2, null);
    ok($model->findById($p2) === null, 'Suppression annonce par Admin');

    // Débannissement
    $users->unbanUser($sellerId);
    ok((int) $users->byId($sellerId)['is_banned'] === 0, 'Utilisateur débanni');

    // 5. CGI E2E : blocage publication sans accept_rules=1 + ban bloque connexion + exports Excel/CSV + rendu FR/EN
    $cgi = 'C:/xampp/php/php-cgi.exe';
    $root = dirname(__DIR__);
    $sessDir = sys_get_temp_dir() . '/agrigreen_btq_' . $sfx;
    @mkdir($sessDir, 0700, true);
    $cgiCall = static function (string $qs, string $method, array $post, string &$cookie, string $extra = '') use ($cgi, $root, $sessDir): array {
        $payload = http_build_query($post);
        $env = array_merge(getenv(), [
            'REQUEST_METHOD' => $method, 'QUERY_STRING' => $qs,
            'SCRIPT_FILENAME' => $root . '/index.php', 'REDIRECT_STATUS' => '1',
            'SCRIPT_NAME' => '/index.php', 'SERVER_PROTOCOL' => 'HTTP/1.1',
            'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
            'CONTENT_LENGTH' => (string) strlen($payload),
            'HTTP_COOKIE' => trim($cookie . ($extra ? '; ' . $extra : ''), '; '),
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

    // Connexion vendeur
    $cSell = '';
    [, , $bL] = $cgiCall('page=connexion', 'GET', [], $cSell);
    preg_match('/name="csrf" value="([^"]+)"/', $bL, $m);
    $cgiCall('page=connexion', 'POST', ['csrf' => html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), 'email' => $sellerEmail, 'password' => 'BoutiquePass1'], $cSell);

    // Créer un 3e produit avec 1 commande EN ATTENTE pour tester la section prioritaire en haut + endpoint ?page=notifications
    $p3 = $model->createProduct($sellerId, [
        'nom' => 'Olives Chemlali ' . $sfx, 'type' => 'Culture & Récolte',
        'prix' => '12.50', 'quantite' => 50, 'localisation' => 'Sfax', 'contact' => '22111222',
        'description' => 'Récolte fraîche',
    ], null);
    $model->createOrder($buyerId, $p3, 10, '99888777', 'Livraison Sfax');

    [$stNotif, , $bNotif] = $cgiCall('page=notifications', 'GET', [], $cSell);
    $notifJson = json_decode($bNotif, true);
    ok($stNotif === 200 && is_array($notifJson) && !empty($notifJson['ring']) && (int) ($notifJson['pending_received'] ?? 0) === 1, 'Endpoint ?page=notifications sonne la cloche pour commande reçue en attente');

    [$stFo, , $bFo, $eFo] = $cgiCall('page=boutique', 'GET', [], $cSell);
    ok($stFo === 200 && str_contains($bFo, 'data-btq-rules-modal') && str_contains($bFo, 'data-btq-order-modal') && str_contains($bFo, 'data-btq-accept-modal') && !preg_match('/Warning|Fatal/i', $bFo . $eFo), 'Rendu FO Boutique FR + 3 modales (règlement, achat, acceptation)');
    $posPriority = strpos($bFo, 'id="commandes-en-attente"');
    $posCatalog = strpos($bFo, 'Annonces en vente');
    $posProcessed = strpos($bFo, 'Commandes reçues — Traités');
    ok($posPriority !== false && $posCatalog !== false && $posPriority < $posCatalog, 'Commandes reçues en attente affichées en priorité EN HAUT du marché');
    ok($posProcessed !== false && $posProcessed > $posCatalog, 'Commandes reçues traitées (acceptées/refusées) conservées en bas');

    $cgiCall('page=langue&lang=en&back=index.php%3Fpage%3Dboutique', 'GET', [], $cSell);
    [$stFoEn, , $bFoEn] = $cgiCall('page=boutique', 'GET', [], $cSell);
    ok($stFoEn === 200 && str_contains($bFoEn, 'Warning — Marketplace Rules'), 'Rendu FO Boutique EN traduit');
    $cgiCall('page=langue&lang=fr&back=index.php%3Fpage%3Dboutique', 'GET', [], $cSell);

    // Rejet publication sans accept_rules=1
    preg_match_all('/name="csrf" value="([^"]+)"/', $bFo, $mc);
    $bCsrf = html_entity_decode(end($mc[1]), ENT_QUOTES, 'UTF-8');
    [$stNoRule, , $bNoRule] = $cgiCall('page=boutique', 'POST', [
        'csrf' => $bCsrf, 'action' => 'create', 'accept_rules' => '0',
        'nom' => 'Test sans regle', 'type' => 'Culture & Récolte', 'prix' => '50', 'localisation' => 'Sfax',
    ], $cSell);
    ok($stNoRule === 422 && str_contains($bNoRule, 'règlement'), 'Publication bloquée côté serveur si accept_rules != 1');

    // Créer aussi un produit d'un AUTRE utilisateur ($buyerId) pour vérifier que l'Excel de $sellerId ne le contient PAS
    $otherProdName = 'AutreProduitPrive_' . $sfx;
    $model->createProduct($buyerId, [
        'nom' => $otherProdName, 'type' => 'Culture & Récolte',
        'prix' => '99.00', 'localisation' => 'Nabeul', 'contact' => '55444333', 'description' => 'Privé',
    ], null);

    // Fonction pour extraire le texte des feuilles XML d'un ZIP .xlsx
    $extractZipText = static function (string $zipBin): string {
        $text = '';
        $offset = 0;
        $len = strlen($zipBin);
        while ($offset + 30 <= $len && substr($zipBin, $offset, 4) === "PK\x03\x04") {
            $hdr = unpack('vver/vflag/vmethod/vtime/vdate/Vcrc/Vcomp/Vuncomp/vnamelen/vextralen', substr($zipBin, $offset + 4, 26));
            $dataStart = $offset + 30 + $hdr['namelen'] + $hdr['extralen'];
            $raw = substr($zipBin, $dataStart, $hdr['comp']);
            $text .= ($hdr['method'] === 8 ? (string) @gzinflate($raw) : $raw);
            $offset = $dataStart + $hdr['comp'];
        }
        return $text;
    };

    // Export FO Excel : uniquement les annonces du vendeur connecté (AUCUNE annonce d'un autre utilisateur)
    [$sxF, $hxF, $bxF] = $cgiCall('page=boutique&export=xlsx', 'GET', [], $cSell);
    $foXml = $extractZipText($bxF);
    ok($sxF === 200 && str_starts_with($bxF, "PK\x03\x04") && str_contains($hxF, 'spreadsheetml'), 'Export FO Boutique .xlsx valide');
    ok(str_contains($foXml, 'Brebis Barbarine ' . $sfx) && !str_contains($foXml, $otherProdName), 'Export FO Boutique contient uniquement les données de l\'utilisateur connecté');
    ok(!str_contains($bFo, 'Exporter en CSV'), 'Bouton CSV supprimé en FO Boutique');

    // Ban bloque connexion
    $users->banUser($adminId, $sellerId, 'Test ban');
    $cBan = '';
    [, , $bL2] = $cgiCall('page=connexion', 'GET', [], $cBan);
    preg_match('/name="csrf" value="([^"]+)"/', $bL2, $m2);
    [$stBan, , $bBan] = $cgiCall('page=connexion', 'POST', ['csrf' => html_entity_decode($m2[1], ENT_QUOTES, 'UTF-8'), 'email' => $sellerEmail, 'password' => 'BoutiquePass1'], $cBan);
    ok($stBan === 422 && str_contains($bBan, 'banni'), 'Connexion refusée pour un utilisateur banni');

    // Admin Boutique rendu (avant ban -> bouton admin_delete_and_ban visible) + après ban (bouton admin_unban visible) + exports
    $users->unbanUser($sellerId);
    $cAdm = '';
    [, , $bAL] = $cgiCall('page=connexion', 'GET', [], $cAdm);
    preg_match('/name="csrf" value="([^"]+)"/', $bAL, $ma);
    $cgiCall('page=connexion', 'POST', ['csrf' => html_entity_decode($ma[1], ENT_QUOTES, 'UTF-8'), 'email' => 'admin@gmail.com', 'password' => '00000000'], $cAdm);
    [$stAdm, , $bAdm, $eAdm] = $cgiCall('page=admin-boutique', 'GET', [], $cAdm);
    ok($stAdm === 200 && str_contains($bAdm, 'admin_delete_and_ban') && !preg_match('/Warning|Fatal/i', $bAdm . $eAdm), 'Rendu BO Admin Boutique FR (suppression & ban)');
    $users->banUser($adminId, $sellerId, 'Test ban 2');
    [$stAdm2, , $bAdm2] = $cgiCall('page=admin-boutique', 'GET', [], $cAdm);
    ok($stAdm2 === 200 && str_contains($bAdm2, 'admin_unban'), 'Rendu BO Admin Boutique (liste bannis + débannir)');
    [$sxA, $hxA, $bxA] = $cgiCall('page=admin-boutique&export=xlsx', 'GET', [], $cAdm);
    $admXml = $extractZipText($bxA);
    ok($sxA === 200 && str_starts_with($bxA, "PK\x03\x04") && str_contains($hxA, 'spreadsheetml'), 'Export BO Admin Boutique .xlsx valide');
    ok(str_contains($admXml, 'Brebis Barbarine ' . $sfx) && str_contains($admXml, $otherProdName), 'Export BO Admin Boutique contient toutes les annonces');
} finally {
    if ($sellerId > 0) $db->prepare('DELETE FROM users WHERE id = ?')->execute([$sellerId]);
    if ($buyerId > 0) $db->prepare('DELETE FROM users WHERE id = ?')->execute([$buyerId]);
}

echo "Boutique tests: $pass passed, $fail failed.\n";
exit($fail > 0 ? 1 : 0);
