<?php
require_once __DIR__ . '/config/database.php';

try {
    $pdo = Database::getInstance();
    
    echo "🎨 Normalizando cores das categorias (evitar repetidas por usuário)...\n";
    
    $colors = [
        '#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6',
        '#ec4899', '#06b6d4', '#6366f1', '#14b8a6', '#f97316',
        '#7c3aed', '#d946ef', '#0891b2', '#059669', '#dc2626',
        '#7c2d12', '#4f46e5', '#0d9488', '#ea580c', '#6b21a8'
    ];
    
    // Buscar todas as categorias, agrupadas por usuário, para evitar cores repetidas por usuário
    $stmt = $pdo->query("SELECT id, usuario_id, cor FROM categorias ORDER BY usuario_id, id");
    $categories = $stmt->fetchAll();

    $updated = 0;
    $usedByUser = [];

    foreach ($categories as $cat) {
        $userId = (int)$cat['usuario_id'];
        $currentColor = $cat['cor'] ?? '';

        if (!isset($usedByUser[$userId])) {
            $usedByUser[$userId] = [];
        }

        // Se não tem cor, está vazia ou já foi usada por esse usuário, sorteia uma nova
        $needsNew = empty($currentColor) || in_array($currentColor, $usedByUser[$userId], true);

        if ($needsNew) {
            // Tenta escolher uma cor ainda não usada por esse usuário; se esgotar, pega qualquer uma
            $available = array_values(array_diff($colors, $usedByUser[$userId]));
            $pool = !empty($available) ? $available : $colors;
            $newColor = $pool[array_rand($pool)];

            $updateStmt = $pdo->prepare('UPDATE categorias SET cor = :cor WHERE id = :id');
            $updateStmt->execute([
                'cor' => $newColor,
                'id' => $cat['id']
            ]);
            $usedByUser[$userId][] = $newColor;
            $updated++;
        } else {
            // Cor existente, ainda não usada por esse usuário: apenas registra
            $usedByUser[$userId][] = $currentColor;
        }
    }

    echo "✅ {$updated} categorias tiveram a cor ajustada para evitar repetições por usuário.\n";
    echo "✨ As categorias de cada usuário agora utilizam cores variadas sempre que possível.\n";
    
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "\n";
    exit(1);
}
?>
