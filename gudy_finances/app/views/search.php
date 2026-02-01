<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
    <h1 class="text-2xl font-bold mb-6">🔍 Buscar Despesas</h1>

    <form method="GET" class="mb-6">
        <input type="hidden" name="route" value="search">
        <div class="flex gap-3">
            <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Digite um termo..."
                   class="flex-1 px-4 py-2 border dark:bg-gray-700 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500">
            <button type="submit" class="btn btn-primary font-semibold">
                Buscar
            </button>
        </div>
    </form>

    <?php if (strlen($q) < 2 && $q !== ''): ?>
        <div class="p-4 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-lg">
            Digite pelo menos 2 caracteres para buscar
        </div>
    <?php elseif (empty($results)): ?>
        <div class="p-4 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 rounded-lg">
            <?= $q ? 'Nenhum resultado encontrado' : 'Nenhuma busca realizada' ?>
        </div>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-100 dark:bg-gray-700 border-b dark:border-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Data</th>
                        <th class="px-4 py-3 text-left">Descrição</th>
                        <th class="px-4 py-3 text-left">Categoria</th>
                        <th class="px-4 py-3 text-left">Cartão</th>
                        <th class="px-4 py-3 text-right">Valor</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results as $result): ?>
                        <tr class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-4 py-3"><?= date('d/m/Y', strtotime($result['data'])) ?></td>
                            <td class="px-4 py-3">
                                <p class="font-medium"><?= htmlspecialchars($result['descricao']) ?></p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    <?= htmlspecialchars($result['observacao'] ?? '') ?>
                                </p>
                            </td>
                            <td class="px-4 py-3"><?= htmlspecialchars($result['categoria_nome'] ?? '—') ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars($result['cartao_nome'] ?? '—') ?></td>
                            <td class="px-4 py-3 text-right font-semibold">
                                R$ <?= number_format($result['valor'], 2, ',', '.') ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-1 rounded text-xs font-semibold <?= $result['pago'] ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400' ?>">
                                    <?= $result['pago'] ? '✓ Pago' : '⏳ Pendente' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="text-sm text-gray-600 dark:text-gray-400 mt-4">
            <?= count($results) ?> resultado(s) encontrado(s)
        </p>
    <?php endif; ?>
</div>
