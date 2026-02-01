<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Categorias</h1>
        <a href="#form" class="btn btn-primary">
            ➕ Nova Categoria
        </a>
    </div>

    <!-- Exibir mensagens de erro -->
    <?php if (!empty($_SESSION['error'])): ?>
        <div class="bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-800 dark:text-red-200 px-4 py-3 rounded-lg mb-6" role="alert">
            <strong class="font-bold">❌ Erro:</strong>
            <span class="block sm:inline"><?= htmlspecialchars($_SESSION['error']) ?></span>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    <!-- Filtro de Período -->
    <form method="GET" class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-6 flex flex-wrap gap-2 items-center">
        <input type="hidden" name="route" value="categories">
        <label class="text-sm font-semibold mr-2">📅 Orçamentos do Período:</label>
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
        <select name="tipo" class="px-2 py-1 border rounded dark:bg-gray-600 dark:border-gray-500">
            <option value="">Todos os Tipos</option>
            <option value="Despesas" <?= (isset($_GET['tipo']) && $_GET['tipo'] === 'Despesas' ? 'selected' : '') ?>>Despesas</option>
            <option value="Receitas" <?= (isset($_GET['tipo']) && $_GET['tipo'] === 'Receitas' ? 'selected' : '') ?>>Receitas</option>
        </select>
        <button type="submit" class="btn btn-primary ml-2 text-sm">Filtrar</button>
    </form>
    <!-- Formulário de Nova Categoria -->
    <div id="form" class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg mb-6">
        <h2 class="font-bold mb-4">Adicionar Categoria</h2>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Nome *</label>
                    <input type="text" name="nome" required
                           class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Tipo *</label>
                    <select name="tipo" required class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                        <option value="Despesas">Despesas</option>
                        <option value="Receitas">Receitas</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Descrição</label>
                    <input type="text" name="descricao"
                           class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                </div>
            </div>

            <div class="border-t dark:border-gray-600 pt-4">
                <h3 class="font-semibold mb-3 text-sm">💰 Orçamento (Opcional)</h3>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Mês</label>
                        <select name="orcamento_mes" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?= $m ?>" <?= ($m == date('n') ? 'selected' : '') ?>>
                                    <?= str_pad($m, 2, '0', STR_PAD_LEFT) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Ano</label>
                        <select name="orcamento_ano" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                            <?php for ($y = date('Y') - 1; $y <= date('Y') + 2; $y++): ?>
                                <option value="<?= $y ?>" <?= ($y == date('Y') ? 'selected' : '') ?>>
                                    <?= $y ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Valor Orçado (R$)</label>
                        <input type="number" name="orcamento_valor" step="0.01" min="0"
                               placeholder="Ex: 500.00"
                               class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                    </div>

                    <div class="flex items-end">
                        <button type="submit" class="btn btn-primary w-full font-semibold">
                            ✓ Salvar
                        </button>
                    </div>
                </div>
                
                <!-- Projeção para Múltiplos Meses -->
                <div class="mt-3 flex items-center gap-2 text-sm">
                    <input type="checkbox" name="projetar_meses" id="projetar_meses" value="1" class="mr-1">
                    <label for="projetar_meses">Aplicar para os próximos</label>
                    <input type="number" name="num_meses" min="1" max="24" value="1" 
                           class="w-16 px-2 py-1 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                    <span>meses</span>
                </div>
            </div>
        </form>
    </div>

    <!-- Lista de Categorias -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (empty($categories)): ?>
            <p class="text-center text-gray-600 dark:text-gray-400 col-span-full py-8">
                Nenhuma categoria cadastrada
            </p>
        <?php else: ?>
            <?php foreach ($categories as $cat): ?>
                <?php $budget = $budgets[$cat['id']] ?? null; ?>
                <div class="p-4 border dark:border-gray-700 rounded-lg hover:shadow-md transition">
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-start gap-3">
                               <div class="w-8 h-8 rounded-lg" 
                                   style="background-color: <?= htmlspecialchars(!empty($cat['cor']) ? $cat['cor'] : '#3b82f6') ?>"></div>
                            <div>
                                <p class="font-semibold"><?= htmlspecialchars($cat['nome']) ?></p>
                                <p class="text-xs text-gray-600 dark:text-gray-400">
                                    <?= htmlspecialchars($cat['descricao'] ?? '—') ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Orçamento do Período -->
                    <?php if ($budget): ?>
                        <div class="mb-3 p-2 bg-green-50 dark:bg-green-900/20 rounded">
                            <p class="text-xs text-gray-600 dark:text-gray-400 mb-1">
                                Orçamento <?= str_pad($month, 2, '0', STR_PAD_LEFT) ?>/<?= $year ?>:
                            </p>
                            <p class="text-lg font-bold text-green-600 dark:text-green-400">
                                R$ <?= number_format($budget['valor'], 2, ',', '.') ?>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="mb-3 p-2 bg-gray-50 dark:bg-gray-700/30 rounded">
                            <p class="text-xs text-gray-500 dark:text-gray-500">
                                Sem orçamento definido para <?= str_pad($month, 2, '0', STR_PAD_LEFT) ?>/<?= $year ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <div class="flex gap-2">
                        <button onclick="openEditCategory(<?= htmlspecialchars(json_encode($cat)) ?>, <?= htmlspecialchars(json_encode($budget)) ?>, <?= $month ?>, <?= $year ?>)"
                                class="flex-1 px-3 py-2 text-sm text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/30 rounded font-semibold">
                            ✏️ Editar
                        </button>
                        <form method="POST" style="display:inline-block; flex: 1;" onsubmit="return handleDeleteCategory(event, '<?= htmlspecialchars($cat['nome']) ?>')">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="delete" value="<?= $cat['id'] ?>">
                            <button type="submit"
                                    class="w-full px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/30 rounded font-semibold">
                                🗑️ Deletar
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
function openEditCategory(cat, budget, currentMonth, currentYear) {
    const form = document.getElementById('form');
    const formElement = form.querySelector('form');
    
    // Remover input hidden de id anterior, se existir
    const existingId = formElement.querySelector('input[name="id"]');
    if (existingId) existingId.remove();
    
    // Preencher campos básicos da categoria
    const nomeInput = formElement.querySelector('input[name="nome"]');
    const tipoSelect = formElement.querySelector('select[name="tipo"]');
    const descricaoInput = formElement.querySelector('input[name="descricao"]');
    
    if (nomeInput) nomeInput.value = cat.nome || '';
    if (tipoSelect) tipoSelect.value = cat.tipo || 'Despesas';
    if (descricaoInput) descricaoInput.value = cat.descricao || '';
    
    // Preencher campos de orçamento se existir
    if (budget) {
        const orcamentoMes = formElement.querySelector('select[name="orcamento_mes"]');
        const orcamentoAno = formElement.querySelector('select[name="orcamento_ano"]');
        const orcamentoValor = formElement.querySelector('input[name="orcamento_valor"]');
        
        if (orcamentoMes) orcamentoMes.value = budget.mes || currentMonth;
        if (orcamentoAno) orcamentoAno.value = budget.ano || currentYear;
        if (orcamentoValor) orcamentoValor.value = budget.valor ? parseFloat(budget.valor).toFixed(2) : '';
    }
    
    // Adicionar input hidden com id
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'id';
    input.value = cat.id;
    formElement.appendChild(input);
    
    // Mudar título e botão do formulário
    const h2 = form.querySelector('h2');
    if (h2) h2.textContent = `Editar Categoria: ${cat.nome}`;
    
    const submitBtn = formElement.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.textContent = '✓ Atualizar';
    
    form.scrollIntoView({ behavior: 'smooth' });
}

async function handleDeleteCategory(event, categoryName) {
    event.preventDefault();
    const confirmed = await confirmDelete(`Deseja realmente deletar a categoria "${categoryName}"?`);
    if (confirmed) {
        event.target.submit();
    }
    return false;
}
</script>
