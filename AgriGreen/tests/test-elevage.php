<?php
declare(strict_types=1);

/**
 * Tests complets du module Élevage & Santé Animale :
 * - CRUD Cheptel / Troupeaux avec photo BLOB et jointure sur Parcelles de pâturage
 * - Carnet sanitaire & Soins vétérinaires + alertes rappels sur la cloche (?page=notifications)
 * - Journal de production animale (Lait, Œufs, Miel, Naissances + incrément automatique de l'effectif)
 * - Passerelle pré-remplie vers la Boutique (?page=boutique&prefill_animal=X)
 * - Exports Excel (.xlsx) FO (privé) & BO (global) + Rapport Global Admin
 * - Rendu complet FO & BO en Français et en Anglais sans aucun avertissement PHP
 */
require_once __DIR__ . '/../app/bootstrap.php';

$db = database();
$users = new UserController($db);
$model = new ElevageModel($db);

$pass = 0;
$fail = 0;
function ok(bool $cond, string $label): void {
    global $pass, $fail;
    if ($cond) { $pass++; }
    else { $fail++; fwrite(STDERR, "FAIL: $label\n"); }
}

$sfx = bin2hex(random_bytes(3));
$farmer1Email = "eleveur1_$sfx@example.test";
$farmer2Email = "eleveur2_$sfx@example.test";
$f1Id = 0;
$f2Id = 0;

try {
    $users->create(new UserModel("eleveur1_$sfx", $farmer1Email, 'user', 'ElevagePass1'));
    $users->create(new UserModel("eleveur2_$sfx", $farmer2Email, 'user', 'ElevagePass1'));
    $f1Id = (int) $users->byEmail($farmer1Email)['id'];
    $f2Id = (int) $users->byEmail($farmer2Email)['id'];

    // Créer une parcelle de pâturage pour l'éleveur 1
    $db->prepare('INSERT INTO parcelles (proprietaire_id, nom, localisation, superficie) VALUES (?, ?, ?, ?)')
       ->execute([$f1Id, 'Pâturage Nord ' . $sfx, 'Béja', '4.50']);
    $parcelleId = (int) $db->lastInsertId();

    // 1. Création de fiches animales (avec photo BLOB + jointure parcelle)
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);
    $a1 = $model->createAnimal($f1Id, [
        'parcelle_id' => $parcelleId,
        'code_identification' => 'TN-OV-' . $sfx,
        'nom' => 'Troupeau Barbarine ' . $sfx,
        'espece' => 'Ovins (Moutons / Brebis)',
        'race' => 'Barbarine',
        'effectif' => 20,
        'sexe' => 'Mixte (Lot)',
        'date_naissance' => '2025-03-10',
        'poids_moyen_kg' => '48.50',
        'destination' => 'Viande',
        'etat_sante' => 'Sain',
        'ration_jour_kg' => '32.00',
        'notes' => 'Pâturage naturel sous oliviers',
    ], ['mime' => 'image/png', 'bytes' => $png]);

    $a2 = $model->createAnimal($f1Id, [
        'parcelle_id' => null,
        'code_identification' => 'TN-BV-' . $sfx,
        'nom' => 'Vaches Holstein ' . $sfx,
        'espece' => 'Bovins (Vaches / Veaux)',
        'race' => 'Holstein',
        'effectif' => 4,
        'sexe' => 'Femelle',
        'date_naissance' => '2024-05-15',
        'poids_moyen_kg' => '520.00',
        'destination' => 'Lait',
        'etat_sante' => 'Sain',
        'ration_jour_kg' => '45.00',
        'notes' => 'Traite biquotidienne',
    ], null);

    // Animal privé d'un second éleveur (pour vérifier l'isolation FO & export Excel privé)
    $otherName = 'TroupeauPriveF2_' . $sfx;
    $model->createAnimal($f2Id, [
        'parcelle_id' => null, 'code_identification' => '', 'nom' => $otherName,
        'espece' => 'Caprins (Chèvres)', 'race' => 'Locale', 'effectif' => 12,
        'sexe' => 'Femelle', 'date_naissance' => null, 'poids_moyen_kg' => null,
        'destination' => 'Lait', 'etat_sante' => 'Sain', 'ration_jour_kg' => '15.00', 'notes' => '',
    ], null);

    ok($a1 > 0 && $a2 > 0, 'Création fiches animales');
    $found1 = $model->findAnimal($a1, $f1Id);
    ok(($found1['parcelle_nom'] ?? '') === 'Pâturage Nord ' . $sfx, 'Jointure animal -> parcelle de pâturage');
    $photo = $model->photo($a1);
    ok($photo !== null && $photo['mime'] === 'image/png' && $photo['bytes'] === $png, 'Lecture photo BLOB animal');

    // Vérifier interdiction de rattacher la parcelle d'un autre agriculteur
    $crossParcelBlocked = false;
    try {
        $model->createAnimal($f2Id, [
            'parcelle_id' => $parcelleId, 'code_identification' => '', 'nom' => 'Intrus',
            'espece' => 'Ovins (Moutons / Brebis)', 'race' => '', 'effectif' => 1, 'sexe' => 'Mâle',
            'date_naissance' => null, 'poids_moyen_kg' => null, 'destination' => 'Viande',
            'etat_sante' => 'Sain', 'ration_jour_kg' => null, 'notes' => '',
        ], null);
    } catch (DomainException) {
        $crossParcelBlocked = true;
    }
    ok($crossParcelBlocked, 'Rattachement à la parcelle d\'un autre agriculteur bloqué');

    // 2. Carnet vétérinaire + alerte rappel sur la cloche + mise à jour état sanitaire
    $today = date('Y-m-d');
    $vetId = $model->createVetRecord($f1Id, [
        'animal_id' => $a1,
        'type_intervention' => 'Vaccination',
        'date_intervention' => $today,
        'prochain_rappel' => $today, // rappel dû aujourd'hui -> doit déclencher la cloche !
        'veterinaire' => 'Dr. Mansouri',
        'cout' => '85.00',
        'observations' => 'Vaccin entérotoxémie lot complet',
        'nouvel_etat_sante' => 'Sous surveillance',
    ]);
    ok($vetId > 0, 'Création intervention vétérinaire');
    ok(($model->findAnimal($a1, $f1Id)['etat_sante'] ?? '') === 'Sous surveillance', 'Mise à jour automatique de l\'état sanitaire lors du soin');

    $vetNotifs = $model->vetNotifications($f1Id, false);
    ok($vetNotifs['unread'] === 1 && ($vetNotifs['items'][0]['type'] ?? '') === 'elevage_vet', 'Rappel vétérinaire échu déclenche une notification non lue');
    ok($model->markVetReminderRead($f1Id, $vetId) && $model->vetNotifications($f1Id, false)['unread'] === 0, 'Marquage lu du rappel vétérinaire');

    // 3. Productions animales : Lait (L) + Naissances (incrémente automatiquement l'effectif 20 -> 23 !)
    $pMilk = $model->createProduction($f1Id, [
        'animal_id' => $a2, 'type_production' => 'Lait', 'quantite' => '64.50',
        'date_production' => $today, 'qualite_notes' => 'Traite matin + soir',
    ], false);
    $pBirth = $model->createProduction($f1Id, [
        'animal_id' => $a1, 'type_production' => 'Naissances', 'quantite' => '3',
        'date_production' => $today, 'qualite_notes' => '3 agneaux en bonne santé',
    ], true);
    ok($pMilk > 0 && $pBirth > 0, 'Enregistrement productions (Lait + Naissances)');
    ok((int) ($model->findAnimal($a1, $f1Id)['effectif'] ?? 0) === 23, 'Règle métier : Naissances incrémente automatiquement l\'effectif (20 -> 23)');

    // 4. KPIs consolidés
    $kpis = $model->kpis($f1Id);
    ok($kpis['total_lots'] === 2 && $kpis['total_heads'] === 27, 'KPIs effectif total consolidé (23 + 4 = 27)');
    ok($kpis['milk_liters'] === 64.5 && $kpis['births_count'] === 3 && $kpis['total_vet_cost'] === 85.0, 'KPIs production lait, naissances et coûts vétérinaires');

    // 5. Tests CGI E2E : Rendu FO FR/EN, passerelle Boutique prefill, exports Excel FO (privé) & BO (global)
    $cgi = 'C:/xampp/php/php-cgi.exe';
    $root = dirname(__DIR__);
    $sessDir = sys_get_temp_dir() . '/agrigreen_elv_' . $sfx;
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

    // Connexion éleveur 1
    $cF1 = '';
    [, , $bLogin] = $cgiCall('page=connexion', 'GET', [], $cF1);
    preg_match('/name="csrf" value="([^"]+)"/', $bLogin, $m);
    $cgiCall('page=connexion', 'POST', ['csrf' => html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), 'email' => $farmer1Email, 'password' => 'ElevagePass1'], $cF1);

    [$stFo, , $bFo, $eFo] = $cgiCall('page=elevage', 'GET', [], $cF1);
    ok($stFo === 200 && str_contains($bFo, 'Troupeau Barbarine ' . $sfx) && !str_contains($bFo, $otherName) && !preg_match('/Warning|Fatal/i', $bFo . $eFo), 'Rendu FO Élevage FR isolé par agriculteur, 0 warning');

    // Passerelle pré-remplie vers la Boutique
    [$stPf, , $bPf] = $cgiCall('page=boutique&prefill_animal=' . $a1, 'GET', [], $cF1);
    ok($stPf === 200 && str_contains($bPf, 'Troupeau Barbarine ' . $sfx . ' (Barbarine)') && str_contains($bPf, 'value="23"'), 'Passerelle Vendre dans la Boutique pré-remplit nom, race et effectif');

    // Traduction Anglaise FO
    $cgiCall('page=langue&lang=en&back=index.php%3Fpage%3Delevage', 'GET', [], $cF1);
    [$stEn, , $bEn] = $cgiCall('page=elevage', 'GET', [], $cF1);
    ok($stEn === 200 && str_contains($bEn, 'Health logbook &amp; veterinary care') && str_contains($bEn, 'Animal production journal'), 'Rendu FO Élevage EN traduit');
    $cgiCall('page=langue&lang=fr&back=index.php%3Fpage%3Delevage', 'GET', [], $cF1);

    // Export Excel FO (uniquement les animaux de f1, jamais ceux de f2)
    [$sxFo, $hxFo, $bxFo] = $cgiCall('page=elevage&export=xlsx', 'GET', [], $cF1);
    $xmlFo = $extractZipText($bxFo);
    ok($sxFo === 200 && str_starts_with($bxFo, "PK\x03\x04") && str_contains($hxFo, 'spreadsheetml'), 'Export FO Élevage .xlsx valide');
    ok(str_contains($xmlFo, 'Troupeau Barbarine ' . $sfx) && !str_contains($xmlFo, $otherName), 'Export FO Élevage contient uniquement le cheptel de l\'agriculteur connecté');

    // Connexion Admin -> BO Élevage + Export Excel BO global
    $cAdm = '';
    [, , $bAL] = $cgiCall('page=connexion', 'GET', [], $cAdm);
    preg_match('/name="csrf" value="([^"]+)"/', $bAL, $ma);
    $cgiCall('page=connexion', 'POST', ['csrf' => html_entity_decode($ma[1], ENT_QUOTES, 'UTF-8'), 'email' => 'admin@gmail.com', 'password' => '00000000'], $cAdm);

    [$stBo, , $bBo, $eBo] = $cgiCall('page=admin-elevage', 'GET', [], $cAdm);
    ok($stBo === 200 && str_contains($bBo, 'Troupeau Barbarine ' . $sfx) && str_contains($bBo, $otherName) && !preg_match('/Warning|Fatal/i', $bBo . $eBo), 'Rendu BO Admin Élevage consolide toutes les exploitations, 0 warning');

    [$sxBo, , $bxBo] = $cgiCall('page=admin-elevage&export=xlsx', 'GET', [], $cAdm);
    $xmlBo = $extractZipText($bxBo);
    ok($sxBo === 200 && str_contains($xmlBo, 'Troupeau Barbarine ' . $sfx) && str_contains($xmlBo, $otherName), 'Export BO Admin Élevage .xlsx contient toutes les exploitations');

    // Vérifier aussi que le tableau de bord agriculteur et le tableau de bord admin s'affichent sans erreur
    [$stAgDash, , $bAgDash, $eAgDash] = $cgiCall('page=agriculteur', 'GET', [], $cF1);
    ok($stAgDash === 200 && str_contains($bAgDash, 'elevage-agrigreen.jpg') && !preg_match('/Warning|Fatal/i', $bAgDash . $eAgDash), 'Tableau de bord agriculteur intègre le module Élevage');

    [$stAdDash, , $bAdDash, $eAdDash] = $cgiCall('page=admin', 'GET', [], $cAdm);
    ok($stAdDash === 200 && str_contains($bAdDash, 'admin-elevage') && !preg_match('/Warning|Fatal/i', $bAdDash . $eAdDash), 'Tableau de bord Admin intègre le module Élevage');
} finally {
    $db->exec("DELETE FROM parcelles WHERE nom LIKE 'Pâturage Nord %'");
    $db->exec("DELETE FROM users WHERE email LIKE 'eleveur1_%@example.test' OR email LIKE 'eleveur2_%@example.test'");
}

echo "Elevage tests: $pass passed, $fail failed.\n";
exit($fail > 0 ? 1 : 0);
