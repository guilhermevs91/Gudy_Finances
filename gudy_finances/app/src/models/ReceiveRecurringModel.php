<?php
/**
 * Model para gerenciar receitas recorrentes
 */

require_once __DIR__ . '/../../config/database.php';

class ReceiveRecurringModel
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Cria receita recorrente
     */
    public function create($data)
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO receitas_recorrentes 
             (usuario_id, descricao, valor, dia, categoria_id, observacao, meses) 
             VALUES 
             (:usuario_id, :descricao, :valor, :dia, :categoria_id, :observacao, :meses)
             RETURNING id'
        );
        
        $stmt->execute([
            'usuario_id' => $data['usuario_id'],
            'descricao' => $data['descricao'],
            'valor' => $data['valor'],
            'dia' => $data['dia'],
            'categoria_id' => $data['categoria_id'] ?? null,
            'observacao' => $data['observacao'] ?? null,
            'meses' => $data['meses'] ?? 12
        ]);
        
        return $stmt->fetchColumn();
    }

    /**
     * Lista receitas recorrentes do usuário
     */
    public function all($userId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM receitas_recorrentes WHERE usuario_id = :uid ORDER BY descricao'
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Busca receita recorrente por ID
     */
    public function findById($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM receitas_recorrentes WHERE id = :id AND usuario_id = :uid'
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Atualiza receita recorrente
     */
    public function update($id, $userId, $data)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE receitas_recorrentes 
             SET descricao = :descricao, valor = :valor, dia = :dia, 
                 categoria_id = :categoria_id, observacao = :observacao, meses = :meses
             WHERE id = :id AND usuario_id = :uid'
        );
        
        return $stmt->execute([
            'id' => $id,
            'uid' => $userId,
            'descricao' => $data['descricao'],
            'valor' => $data['valor'],
            'dia' => $data['dia'],
            'categoria_id' => $data['categoria_id'] ?? null,
            'observacao' => $data['observacao'] ?? null,
            'meses' => $data['meses'] ?? 12
        ]);
    }

    /**
     * Deleta receita recorrente
     */
    public function delete($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM receitas_recorrentes WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }
}
