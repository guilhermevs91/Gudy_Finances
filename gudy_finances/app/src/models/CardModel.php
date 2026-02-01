<?php
/**
 * Model para gerenciar cartões
 */

require_once __DIR__ . '/../../config/database.php';

class CardModel
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Cria novo cartão
     */
    public function create($data)
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO cartoes (usuario_id, nome, final, bandeira, limite, dia_fechamento, dia_vencimento, cartao_adicional_id) 
             VALUES (:usuario_id, :nome, :final, :bandeira, :limite, :dia_fechamento, :dia_vencimento, :cartao_adicional_id)
             RETURNING id'
        );
        $stmt->execute([
            'usuario_id' => $data['usuario_id'],
            'nome' => $data['nome'],
            'final' => $data['final'],
            'bandeira' => $data['bandeira'] ?? null,
            'limite' => $data['limite'] ?? 0,
            'dia_fechamento' => $data['dia_fechamento'] ?? null,
            'dia_vencimento' => $data['dia_vencimento'] ?? null,
            'cartao_adicional_id' => $data['cartao_adicional_id'] ?? null
        ]);
        return $stmt->fetchColumn();
    }

    /**
     * Lista cartões do usuário
     */
    public function all($userId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM cartoes WHERE usuario_id = :uid ORDER BY nome'
        );
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Busca cartão por ID
     */
    public function findById($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM cartoes WHERE id = :id AND usuario_id = :uid'
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Busca cartão pelo nome para um usuário
     */
    public function findByNameAndFinal($nome, $final, $userId)
    {
        // Usa nome + final para diferenciar cartões (principal x adicionais)
        $stmt = $this->pdo->prepare('SELECT * FROM cartoes WHERE usuario_id = :uid AND nome = :nome AND final = :final LIMIT 1');
        $stmt->execute([
            'uid' => $userId,
            'nome' => $nome,
            'final' => $final,
        ]);
        return $stmt->fetch();
    }

    /**
     * Busca cartão apenas pelo final (4 dígitos), ignorando nome
     * Útil para casar cartões criados manualmente com extratos dos bancos
     */
    public function findByFinal($final, $userId)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM cartoes WHERE usuario_id = :uid AND final = :final LIMIT 1');
        $stmt->execute([
            'uid' => $userId,
            'final' => $final,
        ]);
        return $stmt->fetch();
    }

    /**
     * Atualiza cartão
     */
    public function update($id, $userId, $data)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE cartoes 
             SET nome = :nome, final = :final, bandeira = :bandeira, limite = :limite, 
                 dia_fechamento = :dia_fechamento, dia_vencimento = :dia_vencimento, cartao_adicional_id = :cartao_adicional_id
             WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute([
            'id' => $id,
            'uid' => $userId,
            'nome' => $data['nome'],
            'final' => $data['final'],
            'bandeira' => $data['bandeira'] ?? null,
            'limite' => $data['limite'] ?? 0,
            'dia_fechamento' => $data['dia_fechamento'] ?? null,
            'dia_vencimento' => $data['dia_vencimento'] ?? null,
            'cartao_adicional_id' => $data['cartao_adicional_id'] ?? null
        ]);
    }

    /**
     * Deleta cartão
     */
    public function delete($id, $userId)
    {
        // Primeiro, remove a vinculação das despesas com este cartão
        $stmt = $this->pdo->prepare(
            'UPDATE despesas SET cartao_id = NULL WHERE cartao_id = :id AND usuario_id = :uid'
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        
        // Agora deleta o cartão
        $stmt = $this->pdo->prepare(
            'DELETE FROM cartoes WHERE id = :id AND usuario_id = :uid'
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        
        // Retorna se alguma linha foi deletada
        return $stmt->rowCount() > 0;
    }

    /**
     * Retorna total gasto por cartão no período (incluindo cartões adicionais)
     */
    public function getTotalByCard($userId, $startDate = null, $endDate = null)
    {
        $query = 'SELECT COALESCE(c.cartao_adicional_id, d.cartao_id) as cartao_id, SUM(d.valor) as total 
                  FROM despesas d
                  LEFT JOIN cartoes c ON d.cartao_id = c.id
                  WHERE d.usuario_id = :uid AND d.cartao_id IS NOT NULL';
        
        if ($startDate && $endDate) {
            $query .= ' AND d.data BETWEEN :start AND :end';
        }
        
        $query .= ' GROUP BY cartao_id';
        
        $stmt = $this->pdo->prepare($query);
        $params = ['uid' => $userId];
        
        if ($startDate && $endDate) {
            $params['start'] = $startDate;
            $params['end'] = $endDate;
        }
        
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Consome limite do cartão (quando despesa é criada/atualizada)
     * Se o cartão é adicional, consome do cartão principal
     */
    public function consumeLimit($id, $userId, $amount)
    {
        // Verifica se este cartão é um cartão adicional
        $stmt = $this->pdo->prepare('SELECT cartao_adicional_id FROM cartoes WHERE id = :id AND usuario_id = :uid');
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $card = $stmt->fetch();
        
        // Se é cartão adicional, consome do cartão principal
        $targetCardId = ($card && $card['cartao_adicional_id']) ? $card['cartao_adicional_id'] : $id;
        
        $stmt = $this->pdo->prepare(
            'UPDATE cartoes SET limite = limite - :amount WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute([
            'id' => $targetCardId,
            'uid' => $userId,
            'amount' => $amount
        ]);
    }

    /**
     * Libera limite do cartão (quando despesa é paga ou deletada)
     * Se o cartão é adicional, libera do cartão principal
     */
    public function releaseLimit($id, $userId, $amount)
    {
        // Verifica se este cartão é um cartão adicional
        $stmt = $this->pdo->prepare('SELECT cartao_adicional_id FROM cartoes WHERE id = :id AND usuario_id = :uid');
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $card = $stmt->fetch();
        
        // Se é cartão adicional, libera do cartão principal
        $targetCardId = ($card && $card['cartao_adicional_id']) ? $card['cartao_adicional_id'] : $id;
        
        $stmt = $this->pdo->prepare(
            'UPDATE cartoes SET limite = limite + :amount WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute([
            'id' => $targetCardId,
            'uid' => $userId,
            'amount' => $amount
        ]);
    }

    /**
     * Retorna o ID do cartão "principal" para efeitos de fatura/limite
     * Se o cartão é adicional, retorna o cartao_adicional_id; caso contrário, o próprio id.
     */
    public function getRootCardId($id, $userId)
    {
        $stmt = $this->pdo->prepare('SELECT cartao_adicional_id FROM cartoes WHERE id = :id AND usuario_id = :uid');
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $card = $stmt->fetch();

        if ($card && !empty($card['cartao_adicional_id'])) {
            return (int)$card['cartao_adicional_id'];
        }

        return (int)$id;
    }
}
