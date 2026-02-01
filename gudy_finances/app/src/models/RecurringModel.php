<?php

require_once __DIR__ . '/../../config/database.php';

class RecurringModel
{
	private $pdo;

	public function __construct()
	{
		$this->pdo = Database::getInstance();
	}

	/**
	 * Cria um registro de despesa recorrente em despesas_recorrentes
	 */
	public function create(array $data)
	{
		$stmt = $this->pdo->prepare(
			'INSERT INTO despesas_recorrentes
			 (usuario_id, descricao, valor, dia, categoria_id, cartao_id, observacao, meses)
			 VALUES
			 (:usuario_id, :descricao, :valor, :dia, :categoria_id, :cartao_id, :observacao, :meses)
			 RETURNING id'
		);

		$stmt->execute([
			'usuario_id' => $data['usuario_id'],
			'descricao' => $data['descricao'],
			'valor' => $data['valor'],
			'dia' => $data['dia'],
			'categoria_id' => $data['categoria_id'] ?? null,
			'cartao_id' => $data['cartao_id'] ?? null,
			'observacao' => $data['observacao'] ?? null,
			'meses' => $data['meses'] ?? 12,
		]);

		return $stmt->fetchColumn();
	}
}

