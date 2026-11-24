<?php
declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/app/Controllers/BaseController.php';
require $root . '/app/Controllers/ResiduController.php';
require $root . '/config/database.php';

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) {
        throw new RuntimeException($label);
    }
    ++$checks;
}

$controller = new ResiduController();
$validate = static function (array $post, string $method, array $args = []) use ($controller) {
    $_POST = $post;
    $validator = new ReflectionMethod($controller, $method);
    try {
        return $validator->invokeArgs($controller, $args);
    } catch (InvalidArgumentException $error) {
        return false;
    }
};

foreach (['0' => false, '-1' => false, '1e2' => false, '0,001' => '0.001',
    '999999999.999' => '999999999.999', '1000000000' => false, '0.0001' => false, '' => false] as $input => $expected) {
    check($validate(['quantite' => (string) $input], 'quantite') === $expected, "Quantité $input");
}
check($validate([], 'quantite', [true]) === null, 'Quantité facultative');
check($validate(['quantite' => ['1']], 'quantite', [true]) === false, 'Quantité non scalaire');
foreach (['1' => 1, '2147483647' => 2147483647, '2147483648' => false, '01' => false, '+1' => false, '0' => false] as $input => $expected) {
    check($validate(['id' => (string) $input], 'id') === $expected, "ID $input");
}
check($validate(['id' => ['1']], 'id') === false, 'ID non scalaire');
$demande = new DemandeResidu(1, 42, 3, null, '', 'en_attente', new DateTimeImmutable(), null);
check($demande->getAnnonceId() === 42 && $demande->getIdAnnonce() === 42, 'Compatibilité UML de la demande');
foreach (['titre' => 150, 'type' => 100, 'localisation' => 150, 'unite' => 20, 'message' => 2000] as $field => $max) {
    $required = $field !== 'message';
    $args = [$field, $max, $field, $required];
    $valid = str_repeat('é', $max);
    check($validate([$field => $valid], 'validateText', $args) === $valid, "$field lim.");
    check($validate([$field => $valid . 'é'], 'validateText', $args) === false, "$field trop long");
    check($validate([$field => '   '], 'validateText', $args) === ($required ? false : ''), "$field vide");
    check($validate([$field => ['texte']], 'validateText', $args) === false, "$field non scalaire");
}

echo "$checks contrôles PHP sans base réussis.\n";

if (in_array('--schema-read-only', $argv, true)) {
    try {
        $db = database();
        foreach ([
            'users' => 'id, username, email, password, role, session_version',
            'annonces_residus' => 'idAnnonce, idAgriculteur, titre, typeResidu, localisation, quantite, unite, statut, masquee, datePublication',
            'demandes_residus' => 'idDemande, idAnnonce, idAgriculteur, quantiteSouhaitee, message, statut, dateEnvoi, dateReponse',
        ] as $table => $columns) {
            $db->query("SELECT $columns FROM $table LIMIT 0");
            echo "$table : table et colonnes accessibles.\n";
        }
    } catch (PDOException $error) {
        fwrite(STDERR, 'Contrôle du schéma bloqué, SQLSTATE ' . $error->getCode() . ' / '
            . ($error->errorInfo[1] ?? '?') . PHP_EOL);
        exit(1);
    }
}
