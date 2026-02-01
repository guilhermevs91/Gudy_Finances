<?php

require_once __DIR__ . '/../Database.php';

class UserModel
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    public function create($name, $email, $password, $is_admin = false)
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare('INSERT INTO usuarios (nome, email, senha, is_admin) VALUES (:nome, :email, :senha, :is_admin) RETURNING id');
        $stmt->execute(['nome' => $name, 'email' => $email, 'senha' => $hash, 'is_admin' => $is_admin]);
        return $stmt->fetchColumn();
    }

    public function findById($id)
    {
        $stmt = $this->pdo->prepare('SELECT id, nome, email, is_admin FROM usuarios WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function all()
    {
        $stmt = $this->pdo->query('SELECT id, nome, email, is_admin, criado_em FROM usuarios ORDER BY id');
        return $stmt->fetchAll();
    }

    public function setAdmin($id, $isAdmin)
    {
        $stmt = $this->pdo->prepare('UPDATE usuarios SET is_admin = :is_admin WHERE id = :id');
        return $stmt->execute(['is_admin' => $isAdmin ? true : false, 'id' => $id]);
    }
}
