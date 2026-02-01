
<?php
/**
 * Model para gerenciar orçamentos por categoria
 */

require_once __DIR__ . '/../../config/database.php';

class BudgetModel
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    /**
     * Define ou atualiza orçamento para vários meses
     */
    public function setMultipleMonths($data, $numMonths)
    {
        $year = (int)$data['ano'];
        $month = (int)$data['mes'];
        for ($i = 0; $i < $numMonths; $i++) {
            $targetYear = $year + intval(floor(($month - 1 + $i) / 12));
            $targetMonth = (($month - 1 + $i) % 12) + 1;
            $this->set([
                'usuario_id' => $data['usuario_id'],
                'categoria_id' => $data['categoria_id'],
                'ano' => $targetYear,
                'mes' => $targetMonth,
                'valor' => $data['valor']
            ]);
        }
    }

    /**
     * Busca orçamento por categoria e período
     */
    public function getByCategory($userId, $categoryId, $year, $month)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM orcamentos_categoria 
             WHERE usuario_id = :uid AND categoria_id = :cid AND ano = :ano AND mes = :mes'
        );
        $stmt->execute([
            'uid' => $userId,
            'cid' => $categoryId,
            'ano' => $year,
            'mes' => $month
        ]);
        return $stmt->fetch();
    }

    /**
     * Define ou atualiza orçamento
     */
    public function set($data)
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO orcamentos_categoria (usuario_id, categoria_id, ano, mes, valor) 
             VALUES (:usuario_id, :categoria_id, :ano, :mes, :valor) 
             ON CONFLICT (usuario_id, categoria_id, ano, mes) 
             DO UPDATE SET valor = EXCLUDED.valor'
        );
        return $stmt->execute([
            'usuario_id' => $data['usuario_id'],
            'categoria_id' => $data['categoria_id'],
            'ano' => $data['ano'],
            'mes' => $data['mes'],
            'valor' => $data['valor']
        ]);
    }

    /**
     * Lista orçamentos do usuário para um mês
     */
    public function getMonthlyForUser($userId, $year, $month)
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM orcamentos_categoria 
             WHERE usuario_id = :uid AND ano = :ano AND mes = :mes'
        );
        $stmt->execute([
            'uid' => $userId,
            'ano' => $year,
            'mes' => $month
        ]);
        
        $rows = $stmt->fetchAll();
        $out = [];
        foreach ($rows as $r) {
            $out[$r['categoria_id']] = $r;
        }
        return $out;
    }

    /**
     * Deleta orçamento
     */
    public function delete($userId, $categoryId, $year, $month)
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM orcamentos_categoria 
             WHERE usuario_id = :uid AND categoria_id = :cid AND ano = :ano AND mes = :mes'
        );
        return $stmt->execute([
            'uid' => $userId,
            'cid' => $categoryId,
            'ano' => $year,
            'mes' => $month
        ]);
    }

    /**
     * Retorna alertas de orçamento estourado
     */
    public function getAlerts($userId, $year, $month)
    {
        $stmt = $this->pdo->prepare(
            'SELECT oc.*, SUM(d.valor) as gasto
             FROM orcamentos_categoria oc
             LEFT JOIN despesas d ON oc.categoria_id = d.categoria_id 
                AND d.usuario_id = oc.usuario_id
                AND EXTRACT(YEAR FROM d.data) = :year
                AND EXTRACT(MONTH FROM d.data) = :month
             WHERE oc.usuario_id = :uid AND oc.ano = :ano AND oc.mes = :mes
             GROUP BY oc.id
             HAVING SUM(d.valor) > oc.valor'
        );
        
        $stmt->execute([
            'uid' => $userId,
            'ano' => $year,
            'mes' => $month,
            'year' => $year,
            'month' => $month
        ]);
        
        return $stmt->fetchAll();
    }

    /**
     * Deleta todos os orçamentos de um usuário
     */
    public function deleteAllByUser($userId)
    {
        $stmt = $this->pdo->prepare('DELETE FROM orcamentos_categoria WHERE usuario_id = :uid');
        $stmt->execute(['uid' => $userId]);
    }
}
