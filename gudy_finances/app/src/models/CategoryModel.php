<?php
/**
 * Model para gerenciar categorias
 */

require_once __DIR__ . '/../../config/database.php';

class CategoryModel
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Cria nova categoria
     */
    /**
     * Cria nova categoria
     */
    public function create($data)
    {
        // Gerar cor aleatória se não for fornecida ou vier vazia
        $cor = !empty($data['cor']) ? $data['cor'] : $this->generateRandomColor();
        
        $stmt = $this->pdo->prepare(
            'INSERT INTO categorias (usuario_id, nome, cor, descricao, tipo) 
             VALUES (:usuario_id, :nome, :cor, :descricao, :tipo)
             RETURNING id'
        );
        $stmt->execute([
            'usuario_id' => $data['usuario_id'],
            'nome' => $data['nome'],
            'cor' => $cor,
            'descricao' => $data['descricao'] ?? null,
            'tipo' => $data['tipo'] ?? 'Despesas'
        ]);
        return $stmt->fetchColumn();
    }

    /**
     * Gera uma cor aleatória em formato hex
     */
    private function generateRandomColor()
    {
        $colors = [
            '#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6',
            '#ec4899', '#06b6d4', '#6366f1', '#14b8a6', '#f97316',
            '#7c3aed', '#d946ef', '#0891b2', '#059669', '#dc2626',
            '#7c2d12', '#4f46e5', '#0d9488', '#ea580c', '#6b21a8'
        ];
        return $colors[array_rand($colors)];
    }

    /**
     * Verifica se já existe uma categoria com o mesmo nome para o usuário
     */
    public function existsByName($userId, $nome, $excludeId = null)
    {
        $query = 'SELECT COUNT(*) FROM categorias WHERE usuario_id = :uid AND LOWER(nome) = LOWER(:nome)';
        $params = ['uid' => $userId, 'nome' => $nome];
        
        if ($excludeId) {
            $query .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }

    /**
     * Lista categorias do usuário
     */
    public function all($userId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM categorias WHERE usuario_id = :uid ORDER BY nome'
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Busca categoria por ID
     */
    public function findById($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM categorias WHERE id = :id AND usuario_id = :uid'
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Atualiza categoria
     */
    public function update($id, $userId, $data)
    {
        // Se a cor vier vazia, manter a cor atual em vez de sobrescrever com NULL/vazio
        $stmt = $this->pdo->prepare(
            'UPDATE categorias 
             SET nome = :nome,
                 cor = COALESCE(NULLIF(:cor, \'\'), cor),
                 descricao = :descricao,
                 tipo = :tipo
             WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute([
            'id' => $id,
            'uid' => $userId,
            'nome' => $data['nome'],
            'cor' => $data['cor'] ?? '',
            'descricao' => $data['descricao'] ?? null,
            'tipo' => $data['tipo'] ?? 'Despesas'
        ]);
    }

    /**
     * Deleta categoria
     */
    public function delete($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM categorias WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    /**
     * Deleta todas as categorias de um usuário
     */
    public function deleteAllByUser($userId)
    {
        $stmt = $this->pdo->prepare('DELETE FROM categorias WHERE usuario_id = :uid');
        $stmt->execute(['uid' => $userId]);
    }

    /**
     * Retorna total gasto por categoria
     */
    public function getTotalByCategory($userId, $startDate = null, $endDate = null)
    {
        $query = 'SELECT categoria_id, SUM(valor) as total 
                  FROM despesas 
                  WHERE usuario_id = :uid';
        
        if ($startDate && $endDate) {
            $query .= ' AND data BETWEEN :start AND :end';
        }
        
        $query .= ' GROUP BY categoria_id';
        
        $stmt = $this->pdo->prepare($query);
        $params = ['uid' => $userId];
        
        if ($startDate && $endDate) {
            $params['start'] = $startDate;
            $params['end'] = $endDate;
        }
        
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
