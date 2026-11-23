<?php
// À exécuter en ligne de commande depuis la racine : php scripts/create_admin.php
require_once __DIR__ . '/../app/Config/database.php';
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI uniquement.\n"); }
$name=trim((string)readline('Nom administrateur: ')); $email=strtolower(trim((string)readline('Email administrateur: ')));
$password=(string)readline('Mot de passe (8 caractères minimum): ');
if (!preg_match('/^[\p{L}0-9_-]{3,50}$/u',$name) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password)<8) exit("Données invalides.\n");
$db=Database::connection(); $check=$db->prepare('SELECT id FROM users WHERE email=?'); $check->execute([$email]);
if ($check->fetch()) exit("Cet email existe déjà.\n");
$stmt=$db->prepare("INSERT INTO users(username,email,password,role) VALUES(?,?,?,'admin')"); $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
echo "Compte administrateur créé. Connectez-vous via index.php?page=login.\n";
