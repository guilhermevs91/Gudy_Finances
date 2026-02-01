<?php

require_once __DIR__ . '/../Database.php';

class BudgetModel
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance();
    }

    public function getByCategory($userId, $categoryId, $year, $month)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orcamentos_categoria WHERE usuario_id = :uid AND categoria_id = :cid AND ano = :ano AND mes = :mes');
        $stmt->execute(['uid' => $userId, 'cid' => $categoryId, 'ano' => $year, 'mes' => $month]);
        return $stmt->fetch();
    }

    public function set($data)
    {
        $stmt = $this->pdo->prepare('INSERT INTO orcamentos_categoria (usuario_id, categoria_id, ano, mes, valor) VALUES (:usuario_id, :categoria_id, :ano, :mes, :valor) ON CONFLICT (usuario_id, categoria_id, ano, mes) DO UPDATE SET valor = EXCLUDED.valor');
        return $stmt->execute($data);
    }

    public function getMonthlyForUser($userId, $year, $month)
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orcamentos_categoria WHERE usuario_id = :uid AND ano = :ano AND mes = :mes');
        $stmt->execute(['uid'=>$userId,'ano'=>$year,'mes'=>$month]);
        $rows = $stmt->fetchAll();
        $out = [];
        foreach($rows as $r) $out[$r['categoria_id']] = $r;
        return $out;
    }
}
