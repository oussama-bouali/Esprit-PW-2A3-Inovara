<?php
declare(strict_types=1);
require_once __DIR__ . '/../Models/UserModel.php';
class UserController extends BaseController {
    private UserModel $users;
    public function __construct(){ $this->users=new UserModel(); }
    public function handle(): void {
        AuthController::requireRole('admin');
        $errors=[]; $editing=null;
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            if (!AuthController::verifyCsrf()) $errors[]='Jeton CSRF invalide. Rechargez la page.';
            $action=(string)($_POST['action']??''); $id=(int)($_POST['id']??0);
            if (!$errors && $action==='delete') {
                if ($id===(int)$_SESSION['user_id']) $errors[]='Vous ne pouvez pas supprimer votre propre compte.';
                elseif ($this->users->count()<=1) $errors[]='Impossible de supprimer le dernier compte.';
                else { $this->users->delete($id); $_SESSION['flash']='Utilisateur supprimé.'; header('Location: index.php?page=admin-users'); exit; }
            } elseif (!$errors && in_array($action,['create','update'],true)) {
                $u=trim((string)($_POST['username']??'')); $e=strtolower(trim((string)($_POST['email']??''))); $r=(string)($_POST['role']??'agriculteur'); $p=(string)($_POST['password']??'');
                if (!preg_match('/^[\p{L}0-9_-]{3,50}$/u',$u)) $errors[]='Nom invalide (3 à 50 caractères).';
                if (!filter_var($e,FILTER_VALIDATE_EMAIL)) $errors[]='Email invalide.';
                if (!in_array($r,['agriculteur','admin'],true)) $errors[]='Rôle invalide.';
                if ($action==='create' && strlen($p)<8) $errors[]='Mot de passe : 8 caractères minimum.';
                if ($action==='update' && $p!=='' && strlen($p)<8) $errors[]='Le nouveau mot de passe doit contenir 8 caractères minimum.';
                $existing=$this->users->findByEmail($e);
                if ($existing && (int)$existing['id']!==$id) $errors[]='Cet email est déjà utilisé.';
                $sameName=$this->users->findByUsername($u);
                if ($sameName && (int)$sameName['id']!==$id) $errors[]='Ce nom d’utilisateur est déjà utilisé.';
                if (!$errors) { if ($action==='create') $this->users->create($u,$e,$p,$r); else $this->users->update($id,$u,$e,$r,$p?:null); $_SESSION['flash']='Utilisateur enregistré.'; header('Location: index.php?page=admin-users'); exit; }
            }
        }
        if (isset($_GET['edit'])) $editing=$this->users->findById((int)$_GET['edit']);
        $this->render('back','users','Gestion des utilisateurs','admin-users', ['users'=>$this->users->all(),'editing'=>$editing,'errors'=>$errors,'csrf'=>AuthController::csrf()]);
    }
}
