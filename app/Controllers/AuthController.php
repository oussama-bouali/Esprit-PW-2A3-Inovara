<?php
declare(strict_types=1);
require_once __DIR__ . '/../Models/UserModel.php';
class AuthController {
    private UserModel $users;
    public function __construct(){ $this->users=new UserModel(); }
    public static function check(): bool { return isset($_SESSION['user_id'],$_SESSION['role']); }
    public static function role(): string { return (string)($_SESSION['role'] ?? 'visiteur'); }
    public static function requireLogin(): void { if (!self::check()) { header('Location: index.php?page=login'); exit; } }
    public static function requireRole(string ...$roles): void {
        self::requireLogin(); if (!in_array(self::role(),$roles,true)) { http_response_code(403); require __DIR__.'/../Views/auth/forbidden.php'; exit; }
    }
    public static function csrf(): string { if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32)); return $_SESSION['csrf_token']; }
    public static function verifyCsrf(): bool { return isset($_POST['csrf_token'],$_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'],(string)$_POST['csrf_token']); }
    public function register(array $post): array {
        $errors=[]; $u=trim((string)($post['username']??'')); $e=strtolower(trim((string)($post['email']??''))); $p=(string)($post['password']??'');
        if (!self::verifyCsrf()) $errors[]='Session de formulaire invalide. Rechargez la page.';
        if (!preg_match('/^[\p{L}0-9_-]{3,50}$/u',$u)) $errors[]='Le nom doit contenir 3 à 50 caractères (lettres, chiffres, _ ou -).';
        if (!filter_var($e,FILTER_VALIDATE_EMAIL)) $errors[]='Adresse email invalide.';
        if (strlen($p)<8) $errors[]='Le mot de passe doit contenir au moins 8 caractères.';
        if (!$errors && $this->users->findByEmail($e)) $errors[]='Cette adresse email existe déjà.';
        if (!$errors && $this->users->findByUsername($u)) $errors[]='Ce nom d’utilisateur est déjà utilisé.';
        if (!$errors) { $id=$this->users->create($u,$e,$p,'agriculteur'); session_regenerate_id(true); $_SESSION['user_id']=$id; $_SESSION['username']=$u; $_SESSION['role']='agriculteur'; header('Location: index.php?page=agriculteur'); exit; }
        return $errors;
    }
    public function login(array $post): array {
        $errors=[]; $e=strtolower(trim((string)($post['email']??''))); $p=(string)($post['password']??'');
        if (!self::verifyCsrf()) $errors[]='Session de formulaire invalide. Rechargez la page.';
        if (!filter_var($e,FILTER_VALIDATE_EMAIL) || $p==='') $errors[]='Email ou mot de passe invalide.';
        $user=null; if (!$errors) $user=$this->users->findByEmail($e);
        if (!$errors && (!$user || !password_verify($p,$user['password']))) $errors[]='Email ou mot de passe incorrect.';
        if (!$errors) { session_regenerate_id(true); $_SESSION['user_id']=(int)$user['id']; $_SESSION['username']=$user['username']; $_SESSION['role']=$user['role']; header('Location: index.php?page='.($user['role']==='admin'?'admin':'agriculteur')); exit; }
        return $errors;
    }
    public function logout(): void { $_SESSION=[]; if (ini_get('session.use_cookies')) { $p=session_get_cookie_params(); setcookie(session_name(),'',(int)(time()-42000),$p['path'],$p['domain'],$p['secure'],$p['httponly']); } session_destroy(); header('Location: index.php?page=accueil'); exit; }
}
