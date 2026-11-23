<?php
declare(strict_types=1);
require_once __DIR__ . '/../Config/database.php';
class UserModel {
    private PDO $db;
    public function __construct() { $this->db = Database::connection(); }
    public function findByEmail(string $email): ?array {
        $s=$this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1'); $s->execute(['email'=>$email]);
        return $s->fetch() ?: null;
    }
    public function findByUsername(string $username): ?array {
        $s=$this->db->prepare('SELECT id FROM users WHERE username = :username LIMIT 1'); $s->execute(['username'=>$username]);
        return $s->fetch() ?: null;
    }
    public function findById(int $id): ?array {
        $s=$this->db->prepare('SELECT id, username, email, role, created_at FROM users WHERE id=:id'); $s->execute(['id'=>$id]);
        return $s->fetch() ?: null;
    }
    public function all(): array { return $this->db->query('SELECT id,username,email,role,created_at FROM users ORDER BY created_at DESC')->fetchAll(); }
    public function count(): int { return (int)$this->db->query('SELECT COUNT(*) FROM users')->fetchColumn(); }
    public function create(string $username,string $email,string $password,string $role='agriculteur'): int {
        $s=$this->db->prepare('INSERT INTO users(username,email,password,role) VALUES(:u,:e,:p,:r)');
        $s->execute(['u'=>$username,'e'=>$email,'p'=>password_hash($password,PASSWORD_DEFAULT),'r'=>$role]); return (int)$this->db->lastInsertId();
    }
    public function update(int $id,string $username,string $email,string $role,?string $password=null): void {
        if ($password !== null && $password !== '') {
            $s=$this->db->prepare('UPDATE users SET username=:u,email=:e,role=:r,password=:p WHERE id=:id');
            $s->execute(['u'=>$username,'e'=>$email,'r'=>$role,'p'=>password_hash($password,PASSWORD_DEFAULT),'id'=>$id]);
        } else {
            $s=$this->db->prepare('UPDATE users SET username=:u,email=:e,role=:r WHERE id=:id');
            $s->execute(['u'=>$username,'e'=>$email,'r'=>$role,'id'=>$id]);
        }
    }
    public function delete(int $id): void { $s=$this->db->prepare('DELETE FROM users WHERE id=:id'); $s->execute(['id'=>$id]); }
}
