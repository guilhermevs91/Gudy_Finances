<?php
require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance();
    
    echo "🔧 Corrigindo constraint de chave estrangeira da tabela receitas...\n";
    
    // Remover a constraint atual
    echo "⏳ Removendo constraint atual...\n";
    $pdo->prepare("ALTER TABLE receitas DROP CONSTRAINT receitas_categoria_id_fkey")->execute();
    echo "✅ Constraint removida\n";
    
    // Adicionar a constraint correta
    echo "⏳ Adicionando constraint corrigida...\n";
    $pdo->prepare("ALTER TABLE receitas ADD CONSTRAINT receitas_categoria_id_fkey FOREIGN KEY (categoria_id) REFERENCES categorias(id) ON DELETE SET NULL")->execute();
    echo "✅ Constraint corrigida\n";
    
    echo "\n✨ Migração concluída com sucesso!\n";
    
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    exit(1);
}
?>
