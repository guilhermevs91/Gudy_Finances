<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
    <h1 class="text-2xl font-bold mb-6">Orçamentos por Categoria</h1>

    <!-- Período -->
    <form method="GET" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-6 flex flex-wrap gap-2 items-center">
        <input type="hidden" name="route" value="budgets">
        <label class="text-sm font-semibold mr-2">Período:</label>
        <select name="month" class="px-2 py-1 border rounded dark:bg-gray-600 dark:border-gray-500">
            <?php for ($m = 1; $m <= 12; $m++): ?>
                <option value="<?= $m ?>" <?= ($m == $month ? 'selected' : '') ?>><?= str_pad($m, 2, '0', STR_PAD_LEFT) ?></option>
            <?php endfor; ?>
        </select>
        <select name="year" class="px-2 py-1 border rounded dark:bg-gray-600 dark:border-gray-500">
            <?php for ($y = date('Y') - 3; $y <= date('Y') + 2; $y++): ?>
                <option value="<?= $y ?>" <?= ($y == $year ? 'selected' : '') ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
        <button type="submit" class="btn btn-primary ml-2 text-sm">Ir</button>
    </form>

    <!-- Formulário -->
    <div class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg mb-6">
        <h2 class="font-bold mb-4">Definir Orçamento</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="ano" value="<?= $year ?>">
            <input type="hidden" name="mes" value="<?= $month ?>">

            <div>
                <label class="block text-sm font-medium mb-1">Categoria *</label>
                <select name="categoria_id" required class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                    <option value="">Selecione...</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>">
                            <?= htmlspecialchars($c['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Valor Máximo (R$) *</label>
                <input type="number" name="valor" step="0.01" required
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Projeção</label>
                <div class="flex items-center gap-2">
                    <input type="checkbox" name="projetar_meses" id="projetar_meses" value="1" class="mr-1">
                    <label for="projetar_meses" class="text-sm">Aplicar para os próximos</label>
                    <input type="number" name="num_meses" min="1" max="24" value="1" class="w-16 px-2 py-1 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                    <span class="text-sm">meses</span>
                </div>
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary w-full font-semibold">
                    ✓ Salvar Orçamento
                </button>
            </div>
        </form>
    </div>

    <!-- Lista de Orçamentos -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (empty($currentBudgets)): ?>
            <p class="text-center text-gray-600 dark:text-gray-400 col-span-full py-8">
                Nenhum orçamento definido para este mês
            </p>
        <?php else: ?>
            <?php foreach ($categories as $cat): ?>
                <?php $budget = $currentBudgets[$cat['id']] ?? null; ?>
                <div class="p-4 border dark:border-gray-700 rounded-lg">
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center gap-2">
                               <div class="w-6 h-6 rounded" 
                                   style="background-color: <?= htmlspecialchars(!empty($cat['cor']) ? $cat['cor'] : '#3b82f6') ?>"></div>
                            <p class="font-semibold"><?= htmlspecialchars($cat['nome']) ?></p>
                        </div>
                    </div>

                    <?php if ($budget): ?>
                        <div class="mb-4">
                            <p class="text-sm text-gray-600 dark:text-gray-400 mb-1">
                                Limite: <span class="font-semibold">R$ <?= number_format($budget['valor'], 2, ',', '.') ?></span>
                            </p>

                            <div class="flex gap-2 items-center">
                                <!-- Form para alterar valor do orçamento -->
                                <form method="POST" class="flex gap-2 items-center">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                    <input type="hidden" name="categoria_id" value="<?= $cat['id'] ?>">
                                    <input type="hidden" name="ano" value="<?= $year ?>">
                                    <input type="hidden" name="mes" value="<?= $month ?>">
                                    <input type="number" name="valor" step="0.01" value="<?= number_format($budget['valor'], 2, '.', '') ?>"
                                           class="px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded w-32 text-sm">
                                    <button type="submit" class="btn btn-secondary text-sm">
                                        ✎ Alterar
                                    </button>
                                </form>

                                <!-- Botão de remoção separado -->
                                <form method="POST" class="ml-auto">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                    <input type="hidden" name="delete" value="<?= $cat['id'] ?>">
                                    <input type="hidden" name="ano" value="<?= $year ?>">
                                    <input type="hidden" name="mes" value="<?= $month ?>">
                                    <button type="submit" onclick="return confirm('Remover orçamento?')"
                                            class="px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded">
                                        🗑️ Remover
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Nenhum orçamento definido
                        </p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
