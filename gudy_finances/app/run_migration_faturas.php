<?php
require_once __DIR__ . '/config/database.php';

$db = Database::getInstance();

$sqlFile = __DIR__ . '/database/migration_add_faturas_cartao.sql';
if (!file_exists($sqlFile)) {
    echo "Arquivo de migration não encontrado: {$sqlFile}\n";
    exit(1);
}

$sql = file_get_contents($sqlFile);

try {
    $commands = explode(';', $sql);
    foreach ($commands as $command) {
        $command = trim($command);
        if (!empty($command)) {
            $db->query($command);
            echo "✓ Executado: " . substr($command, 0, 80) . "...\n";
        }
    }

    echo "\n✅ Migration de faturas executada com sucesso!\n";
} catch (Exception $e) {
    echo "❌ Erro ao executar migration de faturas: " . $e->getMessage() . "\n";
    exit(1);
}
