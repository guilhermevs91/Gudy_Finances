<?php
/**
 * Model para gerenciar faturas de cartão de crédito
 */

require_once __DIR__ . '/../../config/database.php';

class CardInvoiceModel
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Cria nova fatura
     */
    public function create($data)
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO cartao_faturas 
             (usuario_id, cartao_id, periodo_inicio, periodo_fim, data_vencimento, descricao, pago) 
             VALUES 
             (:usuario_id, :cartao_id, :periodo_inicio, :periodo_fim, :data_vencimento, :descricao, :pago)
             RETURNING id'
        );

        $stmt->execute([
            'usuario_id' => $data['usuario_id'],
            'cartao_id' => $data['cartao_id'],
            'periodo_inicio' => $data['periodo_inicio'],
            'periodo_fim' => $data['periodo_fim'],
            'data_vencimento' => $data['data_vencimento'],
            'descricao' => $data['descricao'] ?? null,
            'pago' => $data['pago'] ?? 0,
        ]);

        return $stmt->fetchColumn();
    }

    /**
     * Busca fatura por ID do usuário
     */
    public function findById($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM cartao_faturas WHERE id = :id AND usuario_id = :uid'
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Lista faturas de um cartão com totais agregados
     */
    public function getByCardWithTotals($userId, $cardId, $start = null, $end = null)
    {
        $sql = 'SELECT f.*, 
                       c.nome AS cartao_nome,
                       c.final AS cartao_final,
                       COALESCE(SUM(d.valor), 0) AS total,
                       COALESCE(SUM(CASE WHEN d.pago THEN d.valor ELSE 0 END), 0) AS total_pago
                FROM cartao_faturas f
                LEFT JOIN cartoes c ON c.id = f.cartao_id AND c.usuario_id = f.usuario_id
                LEFT JOIN despesas d ON d.fatura_id = f.id AND d.usuario_id = :uid
                WHERE f.usuario_id = :uid AND f.cartao_id = :card_id';

        $params = ['uid' => $userId, 'card_id' => $cardId];

        if (!empty($start)) {
            $sql .= ' AND f.data_vencimento >= :start';
            $params['start'] = $start;
        }
        if (!empty($end)) {
            $sql .= ' AND f.data_vencimento <= :end';
            $params['end'] = $end;
        }

        $sql .= ' GROUP BY f.id, c.nome, c.final ORDER BY f.data_vencimento ASC, f.periodo_inicio ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Lista todas as faturas do usuário com totais agregados (todos os cartões)
     */
    public function getAllWithTotals($userId, $start = null, $end = null)
    {
        $sql = 'SELECT f.*, 
                       c.nome AS cartao_nome,
                       c.final AS cartao_final,
                       COALESCE(SUM(d.valor), 0) AS total,
                       COALESCE(SUM(CASE WHEN d.pago THEN d.valor ELSE 0 END), 0) AS total_pago
                FROM cartao_faturas f
                LEFT JOIN cartoes c ON c.id = f.cartao_id AND c.usuario_id = f.usuario_id
                LEFT JOIN despesas d ON d.fatura_id = f.id AND d.usuario_id = :uid
                WHERE f.usuario_id = :uid';

        $params = ['uid' => $userId];

        if (!empty($start)) {
            $sql .= ' AND f.data_vencimento >= :start';
            $params['start'] = $start;
        }
        if (!empty($end)) {
            $sql .= ' AND f.data_vencimento <= :end';
            $params['end'] = $end;
        }

        $sql .= ' GROUP BY f.id, c.nome, c.final ORDER BY f.data_vencimento ASC, f.periodo_inicio ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Encontra fatura cujo período contém a data da compra
     */
    public function findByDate($userId, $cardId, $date)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM cartao_faturas
             WHERE usuario_id = :uid
               AND cartao_id = :card_id
               AND periodo_inicio <= :date
               AND periodo_fim >= :date
             ORDER BY periodo_inicio DESC
             LIMIT 1'
        );
        $stmt->execute([
            'uid' => $userId,
            'card_id' => $cardId,
            'date' => $date,
        ]);
        return $stmt->fetch();
    }

    /**
     * Marca fatura como paga
     */
    public function markPaid($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE cartao_faturas 
             SET pago = TRUE, atualizado_em = CURRENT_TIMESTAMP
             WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    /**
     * Reabre fatura (marca como não paga)
     */
    public function markUnpaid($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE cartao_faturas 
             SET pago = FALSE, atualizado_em = CURRENT_TIMESTAMP
             WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    /**
     * Atualiza dados básicos da fatura
     */
    public function update($id, $userId, $data)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE cartao_faturas
             SET periodo_inicio = :periodo_inicio,
                 periodo_fim = :periodo_fim,
                 data_vencimento = :data_vencimento,
                 descricao = :descricao,
                 atualizado_em = CURRENT_TIMESTAMP
             WHERE id = :id AND usuario_id = :uid'
        );

        return $stmt->execute([
            'periodo_inicio' => $data['periodo_inicio'],
            'periodo_fim' => $data['periodo_fim'],
            'data_vencimento' => $data['data_vencimento'],
            'descricao' => $data['descricao'] ?? null,
            'id' => $id,
            'uid' => $userId,
        ]);
    }

    /**
     * Exclui fatura (não paga). As despesas associadas devem ser tratadas fora.
     */
    public function delete($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM cartao_faturas WHERE id = :id AND usuario_id = :uid AND pago = FALSE'
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }
}
