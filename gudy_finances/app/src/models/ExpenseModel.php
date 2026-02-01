<?php
/**
 * Model para gerenciar despesas
 */

require_once __DIR__ . '/../../config/database.php';

class ExpenseModel
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Normaliza descrição removendo sufixo de parcela (ex: " 2/3")
     */
    public function normalizeDescription($desc)
    {
        return trim(preg_replace('/\s+\d+\/\d+$/', '', $desc));
    }

    /**
     * Atualiza categoria para despesas com mesma descrição (inclui parcelas)
     */
    public function updateCategoryByNormalizedDescription($userId, $description, $categoryId, $cardId = null)
    {
        $base = $this->normalizeDescription($description);
        $pattern = '^' . preg_quote($base, '/') . '(\s\d+\/\d+)?$';

        $sql = 'UPDATE despesas SET categoria_id = :cat
                WHERE usuario_id = :uid
                  AND (descricao = :base OR descricao ~* :pattern)';

        $params = [
            'cat' => $categoryId,
            'uid' => $userId,
            'base' => $base,
            'pattern' => $pattern
        ];

        if (!empty($cardId)) {
            $sql .= ' AND cartao_id = :card_id';
            $params['card_id'] = $cardId;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    /**
     * Busca a categoria mais recente usada para a mesma descrição (ignorando sufixo de parcela)
     */
    public function findCategoryByNormalizedDescription($userId, $description, $cardId = null)
    {
        $base = $this->normalizeDescription($description);
        $pattern = '^' . preg_quote($base, '/') . '(\s\d+\/\d+)?$';

        $sql = 'SELECT categoria_id
                FROM despesas
                WHERE usuario_id = :uid
                  AND categoria_id IS NOT NULL
                  AND (descricao = :base OR descricao ~* :pattern)';

        $params = [
            'uid' => $userId,
            'base' => $base,
            'pattern' => $pattern
        ];

        if (!empty($cardId)) {
            $sql .= ' AND cartao_id = :card_id';
            $params['card_id'] = $cardId;
        }

        $sql .= ' ORDER BY data DESC, id DESC LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row && !empty($row['categoria_id']) ? $row['categoria_id'] : null;
    }

    /**
     * Cria nova despesa
     */
    public function create($data)
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO despesas 
             (usuario_id, descricao, valor, data, categoria_id, cartao_id, observacao, pago, recorrente_id, fatura_id) 
             VALUES 
             (:usuario_id, :descricao, :valor, :data, :categoria_id, :cartao_id, :observacao, :pago, :recorrente_id, :fatura_id)
             RETURNING id'
        );
        
        $stmt->execute([
            'usuario_id' => $data['usuario_id'],
            'descricao' => $data['descricao'],
            'valor' => $data['valor'],
            'data' => $data['data'],
            'categoria_id' => $data['categoria_id'] ?? null,
            'cartao_id' => $data['cartao_id'] ?? null,
            'observacao' => $data['observacao'] ?? null,
            'pago' => $data['pago'] ?? 0,
            'recorrente_id' => $data['recorrente_id'] ?? null,
            'fatura_id' => $data['fatura_id'] ?? null
        ]);
        
        return $stmt->fetchColumn();
    }

    /**
     * Lista despesas com filtros
     */
    public function all($userId, $filters = [])
    {
        // Modo de data:
        // - padrão: usa a data da despesa (d.data)
        // - "invoice": usa o mês da fatura do cartão (f.data_vencimento) quando existir,
        //   caindo para d.data nos demais casos
        $useInvoiceDate = !empty($filters['date_mode']) && $filters['date_mode'] === 'invoice';
        $dateExpr = 'd.data';

        $query = 'SELECT d.*, c.nome as categoria_nome, ca.nome as cartao_nome';
        if ($useInvoiceDate) {
            $query .= ', f.data_vencimento';
            $dateExpr = 'COALESCE(f.data_vencimento, d.data)';
        }

        $query .= ' FROM despesas d
                  LEFT JOIN categorias c ON d.categoria_id = c.id
                  LEFT JOIN cartoes ca ON d.cartao_id = ca.id';

        if ($useInvoiceDate) {
            $query .= ' LEFT JOIN cartao_faturas f ON f.id = d.fatura_id AND f.usuario_id = d.usuario_id';
        }

        $query .= ' WHERE d.usuario_id = :uid';
        
        if (!empty($filters['start'])) {
            $query .= ' AND ' . $dateExpr . ' >= :start';
        }
        if (!empty($filters['end'])) {
            $query .= ' AND ' . $dateExpr . ' <= :end';
        }
        if (!empty($filters['categoria_id'])) {
            $query .= ' AND d.categoria_id = :categoria_id';
        }
        if (!empty($filters['categoria_null'])) {
            $query .= ' AND d.categoria_id IS NULL';
        }
        if (!empty($filters['cartao_id'])) {
            $query .= ' AND d.cartao_id = :cartao_id';
        }
        if (!empty($filters['cartao_null'])) {
            $query .= ' AND d.cartao_id IS NULL';
        }
        
        $query .= ' ORDER BY ' . $dateExpr . ' ASC';
        
        $stmt = $this->pdo->prepare($query);
        
        $params = ['uid' => $userId];
        if (!empty($filters['start'])) $params['start'] = $filters['start'];
        if (!empty($filters['end'])) $params['end'] = $filters['end'];
        if (!empty($filters['categoria_id'])) $params['categoria_id'] = $filters['categoria_id'];
        if (!empty($filters['cartao_id'])) $params['cartao_id'] = $filters['cartao_id'];
        
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Busca despesa por ID
     */
    public function findById($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.*, c.nome as categoria_nome, ca.nome as cartao_nome
             FROM despesas d
             LEFT JOIN categorias c ON d.categoria_id = c.id
             LEFT JOIN cartoes ca ON d.cartao_id = ca.id
             WHERE d.id = :id AND d.usuario_id = :uid'
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Atualiza despesa
     */
    public function update($id, $userId, $data)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE despesas 
             SET descricao = :descricao, valor = :valor, data = :data, 
                 categoria_id = :categoria_id, cartao_id = :cartao_id, 
                 observacao = :observacao, pago = :pago
             WHERE id = :id AND usuario_id = :uid'
        );
        
        return $stmt->execute([
            'id' => $id,
            'uid' => $userId,
            'descricao' => $data['descricao'],
            'valor' => $data['valor'],
            'data' => $data['data'],
            'categoria_id' => $data['categoria_id'] ?? null,
            'cartao_id' => $data['cartao_id'] ?? null,
            'observacao' => $data['observacao'] ?? null,
            'pago' => $data['pago'] ?? 0
        ]);
    }

    /**
     * Deleta despesa
     */
    public function delete($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM despesas WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    /**
     * Alterna status de pagamento
     */
    public function togglePaid($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE despesas SET pago = NOT pago WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    /**
     * Define explicitamente o status de pagamento (0 ou 1)
     */
    public function setPaidStatus($id, $userId, $paid)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE despesas SET pago = :pago WHERE id = :id AND usuario_id = :uid'
        );
        return $stmt->execute(['pago' => (int)$paid, 'id' => $id, 'uid' => $userId]);
    }

    /**
     * Busca despesas por descrição
     */
    public function search($userId, $query)
    {
        $stmt = $this->pdo->prepare(
            'SELECT d.*, c.nome as categoria_nome, ca.nome as cartao_nome
             FROM despesas d
             LEFT JOIN categorias c ON d.categoria_id = c.id
             LEFT JOIN cartoes ca ON d.cartao_id = ca.id
             WHERE d.usuario_id = :uid AND d.descricao ILIKE :q
             ORDER BY d.data DESC
             LIMIT 50'
        );
        
        $stmt->execute(['uid' => $userId, 'q' => '%' . $query . '%']);
        return $stmt->fetchAll();
    }

    /**
     * Soma despesas por categoria
     */
    public function sumByCategory($userId, $year, $month)
    {
        $stmt = $this->pdo->prepare(
            'SELECT categoria_id, SUM(valor) as total
             FROM despesas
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
     * Soma despesas por categoria para a dashboard.
     *
     * Regra:
     * - Despesas SEM cartão (cartao_id NULL): entram no mês da data da despesa
     * - Despesas de cartão COM fatura (fatura_id não NULL): entram no mês do vencimento da fatura
     * - Despesas de cartão SEM fatura (casos antigos/exceções): caem no mês da data da despesa
     */
    public function sumByCategoryForDashboard($userId, $year, $month)
    {
        $result = [];

        // 1) Despesas sem cartão OU sem fatura: usar mês da data da despesa
        $stmt = $this->pdo->prepare(
            'SELECT categoria_id, SUM(valor) AS total
             FROM despesas
             WHERE usuario_id = :uid
               AND (cartao_id IS NULL OR fatura_id IS NULL)
               AND EXTRACT(YEAR FROM data) = :year
               AND EXTRACT(MONTH FROM data) = :month
             GROUP BY categoria_id'
        );
        $stmt->execute(['uid' => $userId, 'year' => $year, 'month' => $month]);
        foreach ($stmt->fetchAll() as $row) {
            $categoryId = $row['categoria_id'] ?? '';
            $result[$categoryId] = ($result[$categoryId] ?? 0) + $row['total'];
        }

        // 2) Despesas de cartão com fatura: usar mês do vencimento da fatura
        $stmt2 = $this->pdo->prepare(
            'SELECT d.categoria_id, SUM(d.valor) AS total
             FROM despesas d
             JOIN cartao_faturas f
               ON f.id = d.fatura_id
              AND f.usuario_id = d.usuario_id
             WHERE d.usuario_id = :uid
               AND d.cartao_id IS NOT NULL
               AND d.fatura_id IS NOT NULL
               AND EXTRACT(YEAR FROM f.data_vencimento) = :year
               AND EXTRACT(MONTH FROM f.data_vencimento) = :month
             GROUP BY d.categoria_id'
        );
        $stmt2->execute(['uid' => $userId, 'year' => $year, 'month' => $month]);
        foreach ($stmt2->fetchAll() as $row) {
            $categoryId = $row['categoria_id'] ?? '';
            $result[$categoryId] = ($result[$categoryId] ?? 0) + $row['total'];
        }

        return $result;
    }

    /**
     * Retorna soma de despesas no período
     */
    public function getTotal($userId, $startDate, $endDate)
    {
        $stmt = $this->pdo->prepare(
            'SELECT SUM(valor) as total
             FROM despesas
             WHERE usuario_id = :uid AND data BETWEEN :start AND :end'
        );
        
        $stmt->execute(['uid' => $userId, 'start' => $startDate, 'end' => $endDate]);
        $result = $stmt->fetch();
        return (float)($result['total'] ?? 0);
    }

    /**
     * Total de despesas para a dashboard, seguindo a mesma regra de
     * sumByCategoryForDashboard (cartão conta no mês do vencimento).
     */
    public function getTotalForDashboard($userId, $year, $month)
    {
        $byCat = $this->sumByCategoryForDashboard($userId, $year, $month);
        return array_sum($byCat);
    }

    /**
     * Totais de despesas para a dashboard separados por tipo:
     * - "cards": DESPESAS DE CARTÃO agrupadas estritamente pelo mês de
     *   vencimento da fatura (data_vencimento da cartao_faturas).
     *   Somente despesas já vinculadas a uma fatura (fatura_id não nulo)
     *   entram nesse total.
     * - "others": demais despesas (sem cartão), agrupadas pelo mês da data.
     */
    public function getTotalsByTypeForDashboard($userId, $year, $month)
    {
        // Despesas "Outros" (sem cartão): usam sempre o mês da data
        $stmt = $this->pdo->prepare(
            'SELECT COALESCE(SUM(valor), 0) AS total
             FROM despesas
             WHERE usuario_id = :uid
               AND cartao_id IS NULL
               AND EXTRACT(YEAR FROM data) = :year
               AND EXTRACT(MONTH FROM data) = :month'
        );
        $stmt->execute(['uid' => $userId, 'year' => $year, 'month' => $month]);
        $rowOthers = $stmt->fetch();
        $othersTotal = (float)($rowOthers['total'] ?? 0);

                // Despesas de cartão: considerar apenas as que já têm fatura, e usar
                // estritamente o mês de vencimento da fatura (data_vencimento)
        $stmt2 = $this->pdo->prepare(
            'SELECT COALESCE(SUM(d.valor), 0) AS total
             FROM despesas d
             LEFT JOIN cartao_faturas f
               ON f.id = d.fatura_id
              AND f.usuario_id = d.usuario_id
             WHERE d.usuario_id = :uid
                             AND d.cartao_id IS NOT NULL
                             AND d.fatura_id IS NOT NULL
                             AND EXTRACT(YEAR FROM f.data_vencimento) = :year
                             AND EXTRACT(MONTH FROM f.data_vencimento) = :month'
        );
        $stmt2->execute(['uid' => $userId, 'year' => $year, 'month' => $month]);
        $rowCards = $stmt2->fetch();
        $cardsTotal = (float)($rowCards['total'] ?? 0);

        return [
            'cards' => $cardsTotal,
            'others' => $othersTotal,
        ];
    }

    /**
     * Soma despesas não pagas de uma fatura específica
     */
    public function sumUnpaidByInvoice($userId, $faturaId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT SUM(valor) as total
             FROM despesas
             WHERE usuario_id = :uid AND fatura_id = :fid AND pago = FALSE'
        );
        $stmt->execute(['uid' => $userId, 'fid' => $faturaId]);
        $result = $stmt->fetch();
        return (float)($result['total'] ?? 0);
    }

    /**
     * Marca todas as despesas de uma fatura como pagas
     */
    public function markAllPaidByInvoice($userId, $faturaId)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE despesas
             SET pago = TRUE
             WHERE usuario_id = :uid AND fatura_id = :fid AND pago = FALSE'
        );
        return $stmt->execute(['uid' => $userId, 'fid' => $faturaId]);
    }

    /**
     * Marca todas as despesas de uma fatura como NÃO pagas
     */
    public function markAllUnpaidByInvoice($userId, $faturaId)
    {
        $stmt = $this->pdo->prepare(
            'UPDATE despesas
             SET pago = FALSE
             WHERE usuario_id = :uid AND fatura_id = :fid AND pago = TRUE'
        );
        return $stmt->execute(['uid' => $userId, 'fid' => $faturaId]);
    }

    /**
     * Obtém despesa por ID
     */
    public function getById($id, $userId)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM despesas WHERE id = :id AND usuario_id = :uid'
        );
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        return $stmt->fetch();
    }

    /**
     * Deleta despesa com opção de deletar futuras recorrentes
     */
    public function deleteWithRecurring($id, $userId, $deleteFuture = false)
    {
        $expense = $this->getById($id, $userId);
        if (!$expense) return false;

        if ($deleteFuture && $expense['recorrente_id']) {
            // Deletar esta e todas as futuras
            $stmt = $this->pdo->prepare(
                'DELETE FROM despesas 
                 WHERE recorrente_id = :rec_id AND usuario_id = :uid AND data >= :date'
            );
            return $stmt->execute([
                'rec_id' => $expense['recorrente_id'],
                'uid' => $userId,
                'date' => $expense['data']
            ]);
        } else {
            // Deletar apenas esta
            return $this->delete($id, $userId);
        }
    }

    /**
     * Atualiza despesa com opção de atualizar futuras recorrentes
     */
    public function updateWithRecurring($id, $userId, $data, $updateFuture = false)
    {
        $expense = $this->getById($id, $userId);
        if (!$expense) return false;

        if ($updateFuture && $expense['recorrente_id']) {
            // Atualizar esta e todas as futuras
            $stmt = $this->pdo->prepare(
                'UPDATE despesas 
                 SET descricao = :descricao, valor = :valor, 
                     categoria_id = :categoria_id, cartao_id = :cartao_id, 
                     observacao = :observacao, pago = :pago
                 WHERE recorrente_id = :rec_id AND usuario_id = :uid AND data >= :date'
            );
            return $stmt->execute([
                'rec_id' => $expense['recorrente_id'],
                'uid' => $userId,
                'date' => $expense['data'],
                'descricao' => $data['descricao'],
                'valor' => $data['valor'],
                'categoria_id' => $data['categoria_id'] ?? null,
                'cartao_id' => $data['cartao_id'] ?? null,
                'observacao' => $data['observacao'] ?? null,
                'pago' => $data['pago'] ?? 0
            ]);
        } else {
            // Atualizar apenas esta
            return $this->update($id, $userId, $data);
        }
    }

    /**
     * Cria despesa com parcelamento automático
     * Distribui o valor igualmente entre as parcelas, com o menor valor na última
     */
    public function createWithInstallments($data, $numParcelas)
    {
        if ($numParcelas <= 1) {
            return $this->create($data);
        }

        $parcelaId = $this->generateParcelaId();
        $valorTotal = floatval($data['valor']);
        $valorParcela = floor($valorTotal * 100 / $numParcelas) / 100;
        $ultimaParcela = $valorTotal - ($valorParcela * ($numParcelas - 1));

        $stmt = $this->pdo->prepare(
            'INSERT INTO despesas 
             (usuario_id, descricao, valor, data, categoria_id, cartao_id, observacao, pago, recorrente_id, num_parcelas, parcela_numero, parcela_id, fatura_id) 
             VALUES 
             (:usuario_id, :descricao, :valor, :data, :categoria_id, :cartao_id, :observacao, :pago, :recorrente_id, :num_parcelas, :parcela_numero, :parcela_id, :fatura_id)
             RETURNING id'
        );

        $createdIds = [];
        for ($i = 1; $i <= $numParcelas; $i++) {
            $valor = ($i === $numParcelas) ? $ultimaParcela : $valorParcela;
            
            // Ajusta descrição com sufixo de parcela
            $desc = $data['descricao'] . " " . $i . "/" . $numParcelas;
            
            // Ajusta data para cada parcela (soma número de meses)
            $dataObj = new DateTime($data['data']);
            $dataObj->add(new DateInterval('P' . ($i - 1) . 'M'));
            $dataFormatada = $dataObj->format('Y-m-d');

            $stmt->execute([
                'usuario_id' => $data['usuario_id'],
                'descricao' => $desc,
                'valor' => $valor,
                'data' => $dataFormatada,
                'categoria_id' => $data['categoria_id'] ?? null,
                'cartao_id' => $data['cartao_id'] ?? null,
                'observacao' => $data['observacao'] ?? null,
                'pago' => $data['pago'] ?? 0,
                'recorrente_id' => $data['recorrente_id'] ?? null,
                'num_parcelas' => $numParcelas,
                'parcela_numero' => $i,
                'parcela_id' => $parcelaId,
                'fatura_id' => $data['fatura_id'] ?? null
            ]);

            $createdIds[] = $stmt->fetchColumn();
        }

        return $createdIds[0]; // Retorna o ID da primeira parcela
    }

    /**
     * Gera um UUID único para agrupar parcelas
     */
    private function generateParcelaId()
    {
        return strtolower(
            sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            )
        );
    }

    /**
     * Deleta todas as despesas de um usuário
     */
    public function deleteAllByUser($userId)
    {
        $stmt = $this->pdo->prepare('DELETE FROM despesas WHERE usuario_id = :uid');
        $stmt->execute(['uid' => $userId]);
    }
}
