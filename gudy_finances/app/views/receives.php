<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Receitas</h1>
        <a href="#form" class="btn btn-primary">
            ➕ Nova Receita
        </a>
    </div>

    <!-- Modal de Confirmação para Deletar -->
    <?php if (!empty($_GET['delete_confirm']) && !empty($_SESSION['delete_pending'])): ?>
    <div class="soft-modal">
        <div class="soft-modal-card">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center text-lg">🗑️</div>
                <h2 class="text-xl font-bold">Deletar Receita</h2>
            </div>
            <p class="text-gray-700 dark:text-gray-300 mb-6">
                Esta receita é recorrente. O que você quer fazer?
            </p>
            <div class="space-y-3">
                <form method="POST" style="display:block;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="delete" value="<?= $_SESSION['delete_pending']['id'] ?>">
                    <input type="hidden" name="delete_confirmed" value="1">
                    <button type="submit" class="btn btn-danger w-full">
                        Deletar apenas esta
                    </button>
                </form>
                <form method="POST" style="display:block;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="delete" value="<?= $_SESSION['delete_pending']['id'] ?>">
                    <input type="hidden" name="delete_future" value="1">
                    <input type="hidden" name="delete_confirmed" value="1">
                    <button type="submit" class="btn btn-danger w-full opacity-80">
                        Deletar esta e as próximas
                    </button>
                </form>
                <a href="/?route=receives" class="btn btn-secondary w-full text-center">
                    Cancelar
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Modal de Confirmação para Atualizar -->
    <?php if (!empty($_GET['update_confirm']) && !empty($_SESSION['update_pending'])): ?>
    <div class="soft-modal">
        <div class="soft-modal-card">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-lg">♻️</div>
                <h2 class="text-xl font-bold">Atualizar Receita Recorrente</h2>
            </div>
            <p class="text-gray-700 dark:text-gray-300 mb-6">
                Esta receita é recorrente. O que você deseja fazer?
            </p>
            <div class="space-y-3">
                <!-- Botão: Atualizar apenas esta receita -->
                <form method="POST" style="display:block;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="edit_id" value="<?= htmlspecialchars($_SESSION['update_pending']['id']) ?>">
                    <input type="hidden" name="update_confirmed" value="1">
                    <input type="hidden" name="descricao" value="<?= htmlspecialchars($_SESSION['update_pending']['data']['descricao']) ?>">
                    <input type="hidden" name="valor" value="<?= htmlspecialchars($_SESSION['update_pending']['data']['valor']) ?>">
                    <input type="hidden" name="data" value="<?= htmlspecialchars($_SESSION['update_pending']['data']['data']) ?>">
                    <input type="hidden" name="categoria_id" value="<?= htmlspecialchars($_SESSION['update_pending']['data']['categoria_id'] ?? '') ?>">
                    <input type="hidden" name="observacao" value="<?= htmlspecialchars($_SESSION['update_pending']['data']['observacao']) ?>">
                    <?php if (!empty($_SESSION['update_pending']['data']['recebido'])): ?>
                        <input type="hidden" name="recebido" value="1">
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary w-full">
                        Apenas esta
                    </button>
                </form>
                
                <!-- Botão: Atualizar esta e as próximas -->
                <form method="POST" style="display:block;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="edit_id" value="<?= htmlspecialchars($_SESSION['update_pending']['id']) ?>">
                    <input type="hidden" name="update_confirmed" value="1">
                    <input type="hidden" name="update_future" value="1">
                    <input type="hidden" name="descricao" value="<?= htmlspecialchars($_SESSION['update_pending']['data']['descricao']) ?>">
                    <input type="hidden" name="valor" value="<?= htmlspecialchars($_SESSION['update_pending']['data']['valor']) ?>">
                    <input type="hidden" name="data" value="<?= htmlspecialchars($_SESSION['update_pending']['data']['data']) ?>">
                    <input type="hidden" name="categoria_id" value="<?= htmlspecialchars($_SESSION['update_pending']['data']['categoria_id'] ?? '') ?>">
                    <input type="hidden" name="observacao" value="<?= htmlspecialchars($_SESSION['update_pending']['data']['observacao']) ?>">
                    <?php if (!empty($_SESSION['update_pending']['data']['recebido'])): ?>
                        <input type="hidden" name="recebido" value="1">
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary w-full opacity-80">
                        Esta e as próximas
                    </button>
                </form>
                
                <!-- Botão: Cancelar -->
                <a href="/?route=receives&edit=<?= htmlspecialchars($_SESSION['update_pending']['id']) ?>" class="btn btn-secondary w-full text-center">
                    Cancelar
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Filtros -->
    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="hidden" name="route" value="receives">
            <div>
                <label class="block text-sm font-medium mb-1">De</label>
                <input type="date" name="start" value="<?= htmlspecialchars($filterStart ?? '') ?>"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Até</label>
                <input type="date" name="end" value="<?= htmlspecialchars($filterEnd ?? '') ?>"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Categoria</label>
                <select name="categoria_id" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                    <option value="">Todas</option>
                    <?php foreach ($categories as $c): ?>
                        <?php if ($c['tipo'] === 'Receitas'): ?>
                            <option value="<?= $c['id'] ?>" <?= ($_GET['categoria_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nome']) ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="btn btn-primary w-full text-sm">
                    🔍 Filtrar
                </button>
            </div>
        </form>
    </div>

    <!-- Formulário de Nova/Editar Receita -->
    <div id="form" class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg mb-6">
        <h2 class="font-bold mb-4"><?= !empty($editingReceive) ? 'Editar Receita' : 'Adicionar Receita' ?></h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <?php if (!empty($editingReceive)): ?>
                <input type="hidden" name="edit_id" value="<?= $editingReceive['id'] ?>">
            <?php endif; ?>

            <div>
                <label class="block text-sm font-medium mb-1">Descrição *</label>
                <input type="text" name="descricao" required
                       value="<?= htmlspecialchars($editingReceive['descricao'] ?? '') ?>"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Valor *</label>
                <input type="number" name="valor" step="0.01" required
                       value="<?= htmlspecialchars($editingReceive['valor'] ?? '') ?>"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Data *</label>
                <input type="date" name="data" 
                       value="<?= htmlspecialchars($editingReceive['data'] ?? date('Y-m-d')) ?>" required
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Categoria</label>
                <select name="categoria_id" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                    <option value="">Sem categoria</option>
                    <?php foreach ($categories as $c): ?>
                        <?php if ($c['tipo'] === 'Receitas'): ?>
                            <option value="<?= $c['id'] ?>" 
                                    <?= ($editingReceive['categoria_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nome']) ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Observação</label>
                <input type="text" name="observacao"
                       value="<?= htmlspecialchars($editingReceive['observacao'] ?? '') ?>"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div class="flex items-end gap-2">
                <label class="flex items-center">
                    <input type="checkbox" name="recebido" value="1"
                           <?= (!empty($editingReceive) && $editingReceive['recebido']) ? 'checked' : '' ?>
                           class="w-4 h-4 rounded mr-2">
                    <span class="text-sm">Recebido</span>
                </label>
                <?php if (empty($editingReceive)): ?>
                    <label class="flex items-center">
                        <input type="checkbox" name="recorrente" value="1"
                               class="w-4 h-4 rounded mr-2">
                        <span class="text-sm">Recorrente (12 meses)</span>
                    </label>
                <?php endif; ?>
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="btn btn-primary w-full font-semibold">
                    ✓ <?= !empty($editingReceive) ? 'Atualizar' : 'Salvar' ?>
                </button>
                <?php if (!empty($editingReceive)): ?>
                    <a href="/?route=receives" class="btn btn-secondary font-semibold">
                        ✕ Cancelar
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Lista de Receitas -->
    <div class="overflow-x-auto">
        <?php if (empty($receives)): ?>
            <p class="text-center text-gray-600 dark:text-gray-400 py-8">Nenhuma receita registrada</p>
        <?php else: ?>
            <div class="flex items-center justify-between mb-2 text-xs text-gray-600 dark:text-gray-300">
                <span>Marque receitas para somar rapidamente.</span>
                <span><strong>Total selecionado:</strong> <span id="receives-selected-total">R$ 0,00</span></span>
            </div>
            <div id="receives-bulk-actions" class="flex items-center gap-2 mb-3 text-xs text-gray-800 dark:text-gray-100 bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-700 rounded px-3 py-2 shadow-sm" style="display:none;">
                <span class="font-semibold text-amber-800 dark:text-amber-300">Ações em lote:</span>
                <button type="button" id="receives-bulk-edit-category" class="btn btn-secondary btn-xs px-3 py-1 border border-amber-200 dark:border-amber-500 rounded-full">Editar categoria</button>
                <button type="submit" form="receives-bulk-form" name="bulk_action" value="mark_received" id="receives-bulk-mark-received" class="btn btn-primary btn-xs px-3 py-1 border border-amber-200 dark:border-amber-500 rounded-full">Marcar como recebido</button>
                <button type="submit" form="receives-bulk-form" name="bulk_action" value="delete" id="receives-bulk-delete" class="btn btn-danger btn-xs px-3 py-1 border border-amber-200 dark:border-amber-500 rounded-full">Excluir</button>
            </div>
            <form method="POST" id="receives-bulk-form" class="hidden">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="bulk_ids" id="receives-bulk-ids" value="">
                <input type="hidden" name="bulk_category_id" id="receives-bulk-category-id" value="">
            </form>
            <table class="w-full text-sm">
                <thead class="bg-gray-100 dark:bg-gray-700 border-b dark:border-gray-600">
                    <tr>
                        <th class="px-2 py-3 text-center">
                            <input type="checkbox" id="receives-select-all" class="w-4 h-4">
                        </th>
                        <th class="px-4 py-3 text-left">Data</th>
                        <th class="px-4 py-3 text-left">Descrição</th>
                        <th class="px-4 py-3 text-left">Categoria</th>
                        <th class="px-4 py-3 text-right">Valor</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($receives as $rec): ?>
                        <tr class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-2 py-3 text-center">
                                <input type="checkbox" class="receive-select-row w-4 h-4" data-id="<?= $rec['id'] ?>" data-amount="<?= htmlspecialchars(number_format($rec['valor'], 2, '.', '')) ?>">
                            </td>
                            <td class="px-4 py-3"><?= date('d/m/Y', strtotime($rec['data'])) ?></td>
                            <td class="px-4 py-3">
                                <p class="font-medium"><?= htmlspecialchars($rec['descricao']) ?></p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    <?= htmlspecialchars($rec['observacao'] ?? '') ?>
                                </p>
                            </td>
                            <td class="px-4 py-3"><?= htmlspecialchars($rec['categoria_nome'] ?? '—') ?></td>
                            <td class="px-4 py-3 text-right font-semibold">
                                R$ <?= number_format($rec['valor'], 2, ',', '.') ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                    <input type="hidden" name="toggle_received" value="<?= $rec['id'] ?>">
                                    <button type="submit" class="px-2 py-1 rounded text-xs font-semibold <?= $rec['recebido'] ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400' ?>">
                                        <?= $rec['recebido'] ? '✓ Recebido' : '⏳ Pendente' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-center space-x-2">
                                <a href="/?route=receives&edit=<?= $rec['id'] ?>" 
                                   class="text-blue-600 dark:text-blue-400 hover:underline text-xs">
                                    ✏️ Editar
                                </a>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                    <input type="hidden" name="delete" value="<?= $rec['id'] ?>">
                                    <button type="submit" class="text-red-600 dark:text-red-400 hover:underline text-xs">
                                        🗑️ Deletar
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<script>
// Soma rápida de receitas selecionadas e ações em lote
document.addEventListener('DOMContentLoaded', function () {
    const rowCheckboxes = Array.from(document.querySelectorAll('.receive-select-row'));
    const selectAll = document.getElementById('receives-select-all');
    const totalEl = document.getElementById('receives-selected-total');
    const bulkBar = document.getElementById('receives-bulk-actions');
    const bulkIdsInput = document.getElementById('receives-bulk-ids');
    const bulkButtons = document.querySelectorAll('#receives-bulk-actions button');
    const bulkEditCategoryBtn = document.getElementById('receives-bulk-edit-category');
    const bulkCategoryModal = document.getElementById('receives-bulk-category-modal');
    const bulkCategorySelect = document.getElementById('receives-bulk-category-select');
    const bulkCategoryCancel = document.getElementById('receives-bulk-category-cancel');
    const bulkCategoryConfirm = document.getElementById('receives-bulk-category-confirm');
    const bulkCategoryInput = document.getElementById('receives-bulk-category-id');
    const bulkForm = document.getElementById('receives-bulk-form');

    if (!rowCheckboxes.length || !totalEl) return;

    function formatBR(value) {
        const n = isNaN(value) ? 0 : value;
        return n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalc() {
        let sum = 0;
        const selectedIds = [];
        rowCheckboxes.forEach(cb => {
            if (cb.checked) {
                const amount = parseFloat(cb.dataset.amount || '0');
                if (!isNaN(amount)) sum += amount;
                if (cb.dataset.id) selectedIds.push(cb.dataset.id);
            }
        });
        totalEl.textContent = 'R$ ' + formatBR(sum);

        if (bulkIdsInput) {
            bulkIdsInput.value = selectedIds.join(',');
        }

        const hasSelected = selectedIds.length > 0;
        if (bulkBar) {
            bulkBar.style.display = hasSelected ? 'flex' : 'none';
        }
        bulkButtons.forEach(btn => {
            btn.disabled = !hasSelected;
        });
    }

    rowCheckboxes.forEach(cb => {
        cb.addEventListener('change', function () {
            if (selectAll) {
                const allChecked = rowCheckboxes.every(r => r.checked);
                const anyChecked = rowCheckboxes.some(r => r.checked);
                selectAll.indeterminate = !allChecked && anyChecked;
                selectAll.checked = allChecked;
            }
            recalc();
        });
    });

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            rowCheckboxes.forEach(cb => { cb.checked = selectAll.checked; });
            selectAll.indeterminate = false;
            recalc();
        });
    }

    recalc();

    if (bulkEditCategoryBtn && bulkCategoryModal && bulkCategorySelect && bulkCategoryCancel && bulkCategoryConfirm && bulkCategoryInput && bulkForm) {
        bulkEditCategoryBtn.addEventListener('click', function () {
            if (!bulkIdsInput || !bulkIdsInput.value) return;
            bulkCategorySelect.value = '';
            bulkCategoryModal.classList.remove('hidden');
        });

        bulkCategoryCancel.addEventListener('click', function () {
            bulkCategoryModal.classList.add('hidden');
        });

        bulkCategoryConfirm.addEventListener('click', function () {
            const val = bulkCategorySelect.value;
            if (!val) {
                alert('Selecione uma categoria para aplicar.');
                return;
            }
            bulkCategoryInput.value = val;
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'bulk_action';
            actionInput.value = 'edit_category';
            bulkForm.appendChild(actionInput);
            bulkForm.submit();
        });
    }
});
</script>

<div id="receives-bulk-category-modal" class="soft-modal hidden fixed inset-0 flex items-center justify-center z-50">
    <div class="soft-modal-card bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-2xl p-6 w-full max-w-md">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center">🏷️</div>
            <h3 class="text-lg font-bold">Aplicar categoria em lote</h3>
        </div>
        <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
            Selecione a categoria que será aplicada a todas as receitas marcadas.
        </p>
        <select id="receives-bulk-category-select" class="w-full px-3 py-2 border dark:bg-gray-700 dark:border-gray-600 rounded mb-4 text-sm">
            <option value="">Escolha uma categoria...</option>
            <?php foreach ($categories as $c): ?>
                <?php if (($c['tipo'] ?? 'Receitas') === 'Receitas'): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nome']) ?></option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <div class="flex gap-3">
            <button type="button" id="receives-bulk-category-cancel" class="btn btn-secondary w-full">Cancelar</button>
            <button type="button" id="receives-bulk-category-confirm" class="btn btn-primary w-full">Aplicar</button>
        </div>
    </div>
</div>
