<?php
// Debug para verificar se a despesa é recorrente
session_start();

// Carregar modelos
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/Auth.php';
require_once __DIR__ . '/src/models/ExpenseModel.php';

Auth::start();
$userId = Auth::userId();

if (!$userId) {
    die('Não autenticado');
}

$expModel = new ExpenseModel();

// Pega o ID de uma despesa da URL
$expId = $_GET['id'] ?? 1;

$expense = $expModel->getById(intval($expId), $userId);

echo "<pre>";
echo "Despesa ID: " . $expId . "\n";
echo "Dados da despesa:\n";
var_dump($expense);
echo "\nrecorrente_id: " . ($expense['recorrente_id'] ?? 'NULL') . "\n";
echo "!empty(recorrente_id): " . (!empty($expense['recorrente_id']) ? 'true' : 'false') . "\n";
echo "</pre>";
?>
