<?php
/**
 * Model para gerenciar receitas
 */

require_once __DIR__ . '/../../config/database.php';

class ReceiveModel
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Cria nova receita
     */
    public function create($data)
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO receitas 
             (usuario_id, descricao, valor, data, categoria_id, observacao, recebido, recorrente_id) 
             VALUES 
             (:usuario_id, :descricao, :valor, :data, :categoria_id, :observacao, :recebido, :recorrente_id)
             RETURNING id'
        );
        
        $stmt->execute([
            'usuario_id' => $data['usuario_id'],
            'descricao' => $data['descricao'],
            'valor' => $data['valor'],
            'data' => $data['data'],
            'categoria_id' => $data['categoria_id'] ?? null,
            'observacao' => $data['observacao'] ?? null,
            'recebido' => $data['recebido'] ?? 0,
            'recorrente_id' => $data['recorrente_id'] ?? null
        ]);
        
        return $stmt->fetchColumn();
    }

    /**
     * Lista receitas com filtros
     */
    public function all($userId, $filters = [])
    {
        $query = 'SELECT r.*, cr.nome as categoria_nome
                  FROM receitas r
                  LEFT JOIN categorias_receitas cr ON r.categoria_id = cr.id
                  WHERE r.usuario_id = :uid';
        
        if (!empty($filters['start'])) {
            $query .= ' AND r.data >= :start';
        }
        if (!empty($filters['end'])) {
            $query .= ' AND r.data <= :end';
        }
        if (!empty($filters['categoria_id'])) {
            $query .= ' AND r.categoria_id = :categoria_id';
        }
        
        $query .= ' ORDER BY r.data ASC';
        
        $stmt = $this->pdo->prepare($query);
        
        $params = ['uid' => $userId];
        if (!empty($filters['start'])) $params['start'] = $filters['start'];
        if (!empty($filters['end'])) $params['end'] = $filters['end'];
        if (!empty($filters['categoria_id'])) $params['categoria_id'] = $filters['categoria_id'];
        
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Busca receita por ID
     */
    public function getById($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, cr.nome as categoria_nome
             FROM receitas r
             LEFT JOIN categorias_receitas cr ON r.categoria_id = cr.id
             WHERE r.id = :id AND r.usuario_id = :uid'
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Atualiza receita
     */
    public function update($id, $userId, $data)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE receitas 
             SET descricao = :descricao, valor = :valor, data = :data, 
                 categoria_id = :categoria_id, 
                 observacao = :observacao, recebido = :recebido
             WHERE id = :id AND usuario_id = :uid'
        );
        
        return $stmt->execute([
            'id' => $id,
            'uid' => $userId,
            'descricao' => $data['descricao'],
            'valor' => $data['valor'],
            'data' => $data['data'],
            'categoria_id' => $data['categoria_id'] ?? null,
            'observacao' => $data['observacao'] ?? null,
            'recebido' => $data['recebido'] ?? 0
        ]);
    }

    /**
     * Deleta receita
     */
    public function delete($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM receitas WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    /**
     * Alterna status de recebimento
     */
    public function toggleReceived($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE receitas SET recebido = NOT recebido WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    /**
     * Define explicitamente o status de recebimento (0 ou 1)
     */
    public function setReceivedStatus($id, $userId, $received)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE receitas SET recebido = :recebido WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute(['recebido' => (int)$received, 'id' => $id, 'uid' => $userId]);
    }

    /**
     * Busca receitas por descrição
     */
    public function search($userId, $query)
    {
        $stmt = $this->pdo->prepare(
            'SELECT r.*, cr.nome as categoria_nome
             FROM receitas r
             LEFT JOIN categorias_receitas cr ON r.categoria_id = cr.id
             WHERE r.usuario_id = :uid AND r.descricao ILIKE :q
             ORDER BY r.data DESC
             LIMIT 50'
        );
        
        $stmt->execute(['uid' => $userId, 'q' => '%' . $query . '%']);
        return $stmt->fetchAll();
    }

    /**
     * Soma receitas por categoria
     */
    public function sumByCategory($userId, $year, $month)
    {
        $stmt = $this->pdo->prepare(
            'SELECT categoria_id, SUM(valor) as total
             FROM receitas
             WHERE usuario_id = :uid
             AND EXTRACT(YEAR FROM data) = :year
             AND EXTRACT(MONTH FROM data) = :month
             GROUP BY categoria_id'
        );
        
        $stmt->execute(['uid' => $userId, 'year' => $year, 'month' => $month]);
        $rows = $stmt->fetchAll();
        
        $result = [];
        foreach ($rows as $row) {
            $categoryId = $row['categoria_id'] ?? '';
            $result[$categoryId] = $row['total'];
        }
        return $result;
    }

    /**
     * Retorna soma de receitas no período
     */
    public function getTotal($userId, $startDate, $endDate)
    {
        $stmt = $this->pdo->prepare(
            'SELECT SUM(valor) as total
             FROM receitas
             WHERE usuario_id = :uid AND data BETWEEN :start AND :end'
        );
        
        $stmt->execute(['uid' => $userId, 'start' => $startDate, 'end' => $endDate]);
        $result = $stmt->fetch();
        return (float)($result['total'] ?? 0);
    }

    /**
     * Deleta receita com opção de deletar futuras recorrentes
     */
    public function deleteWithRecurring($id, $userId, $deleteFuture = false)
    {
        $receive = $this->getById($id, $userId);
        if (!$receive) return false;

        if ($deleteFuture && $receive['recorrente_id']) {
            // Deletar esta e todas as futuras
            $stmt = $this->pdo->prepare(
                'DELETE FROM receitas 
                 WHERE recorrente_id = :rec_id AND usuario_id = :uid AND data >= :date'
            );
            return $stmt->execute([
                'rec_id' => $receive['recorrente_id'],
                'uid' => $userId,
                'date' => $receive['data']
            ]);
        } else {
            // Deletar apenas esta
            return $this->delete($id, $userId);
        }
    }

    /**
     * Atualiza receita com opção de atualizar futuras recorrentes
     */
    public function updateWithRecurring($id, $userId, $data, $updateFuture = false)
    {
        $receive = $this->getById($id, $userId);
        if (!$receive) return false;

        if ($updateFuture && $receive['recorrente_id']) {
            // Atualizar esta e todas as futuras
            $stmt = $this->pdo->prepare(
                'UPDATE receitas 
                 SET descricao = :descricao, valor = :valor, 
                     categoria_id = :categoria_id, 
                     observacao = :observacao, recebido = :recebido
                 WHERE recorrente_id = :rec_id AND usuario_id = :uid AND data >= :date'
            );
            return $stmt->execute([
                'rec_id' => $receive['recorrente_id'],
                'uid' => $userId,
                'date' => $receive['data'],
                'descricao' => $data['descricao'],
                'valor' => $data['valor'],
                'categoria_id' => $data['categoria_id'] ?? null,
                'observacao' => $data['observacao'] ?? null,
                'recebido' => $data['recebido'] ?? 0
            ]);
        } else {
            // Atualizar apenas esta
            return $this->update($id, $userId, $data);
        }
    }

    /**
     * Deleta todas as receitas de um usuário
     */
    public function deleteAllByUser($userId)
    {
        $stmt = $this->pdo->prepare('DELETE FROM receitas WHERE usuario_id = :uid');
        $stmt->execute(['uid' => $userId]);
    }
}
