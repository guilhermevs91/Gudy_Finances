<?php

require_once __DIR__ . '/../../config/database.php';

class UserModel
{
	private $pdo;

	public function __construct()
	{
		$this->pdo = Database::getInstance();
	}

	public function create(string $name, string $email, string $password, bool $isAdmin = false)
	{
		$hash = password_hash($password, PASSWORD_DEFAULT);

		$stmt = $this->pdo->prepare(
			'INSERT INTO usuarios (nome, email, senha, is_admin)
			 VALUES (:nome, :email, :senha, :is_admin)
			 RETURNING id'
		);

		$stmt->execute([
			'nome' => $name,
			'email' => $email,
			'senha' => $hash,
			'is_admin' => $isAdmin,
		]);

		return $stmt->fetchColumn();
	}

	public function findByEmail(string $email)
	{
		$stmt = $this->pdo->prepare(
			'SELECT id, nome, email, is_admin FROM usuarios WHERE email = :email LIMIT 1'
		);
		$stmt->execute(['email' => $email]);
		return $stmt->fetch();
	}

	public function findById(int $id)
	{
		$stmt = $this->pdo->prepare(
			'SELECT id, nome, email, is_admin FROM usuarios WHERE id = :id'
		);
		$stmt->execute(['id' => $id]);
		return $stmt->fetch();
	}

	public function all(): array
	{
		$stmt = $this->pdo->query(
			'SELECT id, nome, email, is_admin, criado_em
			 FROM usuarios
			 ORDER BY id'
		);
		return $stmt->fetchAll();
	}

	public function setAdmin(int $id, bool $isAdmin): bool
	{
		$stmt = $this->pdo->prepare(
			'UPDATE usuarios SET is_admin = :is_admin WHERE id = :id'
		);

		return $stmt->execute([
			'is_admin' => $isAdmin,
			'id' => $id,
		]);
	}

	public function delete(int $id): bool
	{
		$stmt = $this->pdo->prepare('DELETE FROM usuarios WHERE id = :id');
		return $stmt->execute(['id' => $id]);
	}
}

