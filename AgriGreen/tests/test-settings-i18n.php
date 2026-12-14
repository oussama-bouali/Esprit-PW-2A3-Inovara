<?php
declare(strict_types=1);

/**
 * Tests automatisés : Paramètres du compte (profil, avatar, mot de passe, langue) + Traduction FR/EN.
 */
require_once __DIR__ . '/../app/bootstrap.php';

$passed = 0;
$failed = 0;
function assertTrue(bool $cond, string $label): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL: $label\n");
    }
}

$db = database();
$users = new UserController($db);

// 1. Créer un utilisateur de test temporaire
$suffix = bin2hex(random_bytes(4));
$testName = 'test_stg_' . $suffix;
$testEmail = 'test_stg_' . $suffix . '@example.test';
$testId = 0;

try {
    $users->create(new UserModel($testName, $testEmail, 'user', 'InitialPass123'));
    $row = $users->byEmail($testEmail);
    assertTrue($row !== null, 'Création utilisateur de test');
    $testId = (int) $row['id'];
    assertTrue(($row['preferred_lang'] ?? '') === 'fr', 'Langue par défaut = fr');
    assertTrue((int) ($row['has_avatar'] ?? 0) === 0, 'Pas d’avatar par défaut');

    // 2. Mise à jour profil (nom + email)
    $newName = 'upd_' . $suffix;
    $newEmail = 'upd_' . $suffix . '@example.test';
    $users->updateProfile($testId, $newName, $newEmail);
    $afterProfile = $users->byId($testId);
    assertTrue(($afterProfile['name'] ?? '') === $newName, 'Nom mis à jour');
    assertTrue(($afterProfile['email'] ?? '') === $newEmail, 'Email mis à jour');

    // 3. Changement mot de passe : rejet si mot de passe actuel incorrect
    $rejectedWrongCurrent = false;
    try {
        $users->updatePassword($testId, 'MauvaisPass', 'NouveauPass123');
    } catch (DomainException $e) {
        $rejectedWrongCurrent = str_contains($e->getMessage(), 'actuel');
    }
    assertTrue($rejectedWrongCurrent, 'Mot de passe actuel invalide rejeté');

    // 4. Changement mot de passe valide
    $users->updatePassword($testId, 'InitialPass123', 'NouveauPass123');
    $afterPw = $users->byEmail($newEmail);
    assertTrue(password_verify('NouveauPass123', (string) ($afterPw['password_hash'] ?? '')), 'Nouveau mot de passe vérifié');

    // 5. Avatar : upload, lecture binaire, puis suppression
    $tinyPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', true);
    assertTrue($tinyPng !== false, 'PNG 1x1 valide');
    $users->updateAvatar($testId, ['mime' => 'image/png', 'bytes' => $tinyPng]);
    $afterAvatar = $users->byId($testId);
    assertTrue((int) ($afterAvatar['has_avatar'] ?? 0) === 1, 'has_avatar = 1 après upload');
    $stored = $users->avatar($testId);
    assertTrue($stored !== null && $stored['mime'] === 'image/png' && $stored['bytes'] === $tinyPng, 'Lecture binaire avatar identique');

    $users->updateAvatar($testId, null);
    $afterRemove = $users->byId($testId);
    assertTrue((int) ($afterRemove['has_avatar'] ?? 0) === 0, 'has_avatar = 0 après suppression');

    // 6. Langue persistée en base
    $users->updateLanguage($testId, 'en');
    assertTrue(($users->byId($testId)['preferred_lang'] ?? '') === 'en', 'Langue persistée = en');
    $users->updateLanguage($testId, 'fr');
    assertTrue(($users->byId($testId)['preferred_lang'] ?? '') === 'fr', 'Langue repassée = fr');
} finally {
    if ($testId > 0) {
        $db->prepare('DELETE FROM users WHERE id = ?')->execute([$testId]);
    }
}

// 7. Moteur de traduction HTML FR -> EN
$sampleHtml = <<<'HTML'
<!doctype html>
<html lang="fr">
<head><title>Plans d'irrigation · AgriGreen</title></head>
<body>
  <header>
    <a href="index.php?page=parametres" title="Paramètres du compte">Paramètres du compte</a>
    <span class="material-symbols-outlined">water_drop</span>
  </header>
  <main>
    <h1>Tableau de bord agriculteur</h1>
    <p>En retard de 3 j (prévu le 2026-12-01)</p>
    <p>2 parcelle(s) et 4 culture(s) actives.</p>
    <form method="post" data-confirm-message="Supprimer votre photo de profil ?">
      <input type="hidden" name="csrf" value="abc123token">
      <input type="text" placeholder="Rechercher par titre…">
      <select name="statut">
        <option value="Actif">Actif</option>
        <option value="Inactif">Inactif</option>
      </select>
      <select name="methode">
        <option value="Goutte-à-goutte">Goutte-à-goutte</option>
      </select>
      <button type="submit">Enregistrer le profil</button>
    </form>
  </main>
  <script>const statut = "Actif"; console.log("Tableau de bord");</script>
</body>
</html>
HTML;

$translated = ag_translate_html($sampleHtml);
assertTrue(str_contains($translated, '<html lang="en">'), 'Balise html lang="en"');
assertTrue(str_contains($translated, '<title>Irrigation plans · AgriGreen</title>'), 'Titre de page traduit');
assertTrue(str_contains($translated, 'title="Account Settings"'), 'Attribut title traduit');
assertTrue(str_contains($translated, '>Account Settings</a>'), 'Lien Paramètres traduit');
assertTrue(str_contains($translated, '>water_drop</span>'), 'Icône Material Symbols intacte');
assertTrue(str_contains($translated, '<h1>Farmer Dashboard</h1>'), 'H1 traduit');
assertTrue(str_contains($translated, 'Overdue by 3 d (due 2026-12-01)'), 'Badge dynamique irrigation traduit');
assertTrue(str_contains($translated, '2 active plot(s) and 4 crop(s).'), 'Résumé dynamique dashboard traduit');
assertTrue(str_contains($translated, 'data-confirm-message="Remove your profile picture?"'), 'Attribut data-confirm-message traduit');
assertTrue(str_contains($translated, 'name="csrf" value="abc123token"'), 'Token CSRF intact');
assertTrue(str_contains($translated, 'placeholder="Search by title…"'), 'Placeholder traduit');
assertTrue(str_contains($translated, '<option value="Actif">Active</option>'), 'Option value FR intact + label EN traduit');
assertTrue(str_contains($translated, '<option value="Goutte-à-goutte">Drip irrigation</option>'), 'Méthode value FR intact + label EN traduit');
assertTrue(str_contains($translated, '>Save profile</button>'), 'Bouton traduit');
assertTrue(str_contains($translated, 'const statut = "Actif"; console.log("Tableau de bord");'), 'Bloc <script> 100% intact');

// 8. Garde binaire sur ag_translate_output_buffer
$_SESSION['lang'] = 'en';
$fakePng = "\x89PNG\r\n\x1a\nTableau de bord";
assertTrue(ag_translate_output_buffer($fakePng) === $fakePng, 'Sortie binaire ignorée par le buffer i18n');
assertTrue(ag_translate_output_buffer('{"status":"Actif"}') === '{"status":"Actif"}', 'Sortie JSON ignorée par le buffer i18n');

echo "Settings & i18n tests: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
