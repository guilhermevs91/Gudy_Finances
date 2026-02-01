<?php
/**
 * Script para corrigir a constraint de chave estrangeira em receitas_recorrentes
 * O problema: receitas_recorrentes_categoria_id_fkey aponta para categorias_receitas
 * A solução: mudar para apontar para categorias
 */

require_once 'config/database.php';

$pdo = Database::getInstance();

try {
    echo "Iniciando correção da constraint em receitas_recorrentes...\n";
    
    // Drop da constraint antiga
    $stmt = $pdo->prepare("ALTER TABLE receitas_recorrentes DROP CONSTRAINT receitas_recorrentes_categoria_id_fkey");
    $stmt->execute();
    echo "✓ Constraint antiga removida\n";
    
    // Add da constraint correta
    $stmt = $pdo->prepare("ALTER TABLE receitas_recorrentes ADD CONSTRAINT receitas_recorrentes_categoria_id_fkey FOREIGN KEY (categoria_id) REFERENCES categorias(id)");
    $stmt->execute();
    echo "✓ Constraint corrigida - agora aponta para tabela 'categorias'\n";
    
    echo "\n✅ Correção concluída com sucesso!\n";
    
} catch (PDOException $e) {
    echo "❌ Erro ao corrigir constraint: " . $e->getMessage() . "\n";
    exit(1);
}
?>
