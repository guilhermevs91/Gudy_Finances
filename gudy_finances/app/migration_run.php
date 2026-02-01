<?php
require_once 'config/database.php';

$db = Database::getInstance();

$sql = file_get_contents('database/add_tipo_to_categorias.sql');

try {
    // Dividir e executar cada comando SQL
    $commands = explode(';', $sql);
    
    foreach ($commands as $command) {
        $command = trim($command);
        if (!empty($command)) {
            $db->query($command);
            echo "✓ Executado: " . substr($command, 0, 50) . "...\n";
        }
    }
    
    echo "\n✅ Migração concluída com sucesso!\n";
} catch (Exception $e) {
    echo "❌ Erro ao executar migração: " . $e->getMessage() . "\n";
}
?>
