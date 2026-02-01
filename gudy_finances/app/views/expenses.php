<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Despesas</h1>
        <a href="#form" class="btn btn-primary">
            ➕ Nova Despesa
        </a>
    </div>

    <!-- Modal de Confirmação para Deletar -->
    <?php if (!empty($_GET['delete_confirm']) && !empty($_SESSION['delete_pending'])): ?>
    <div class="soft-modal">
        <div class="soft-modal-card">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center">🗑️</div>
                <h2 class="text-xl font-bold">Deletar Despesa</h2>
            </div>
            <p class="text-gray-600 dark:text-gray-300 mb-6">
                Esta despesa é recorrente. O que você quer fazer?
            </p>
            <div class="space-y-3">
                <form method="POST" style="display:block;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="delete" value="<?= $_SESSION['delete_pending']['id'] ?>">
                    <input type="hidden" name="delete_confirmed" value="1">
                    <button type="submit" class="btn btn-danger w-full">
                        🗑️ Deletar apenas esta
                    </button>
                </form>
                <form method="POST" style="display:block;">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="delete" value="<?= $_SESSION['delete_pending']['id'] ?>">
                    <input type="hidden" name="delete_future" value="1">
                    <input type="hidden" name="delete_confirmed" value="1">
                    <button type="submit" class="btn btn-secondary w-full">
                        🗑️ Deletar esta e as próximas
                    </button>
                </form>
                <a href="/?route=expenses" class="btn btn-secondary w-full text-center">
                    ✕ Cancelar
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>


    <!-- Filtros -->
    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-3">
            <input type="hidden" name="route" value="expenses">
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
                <label class="block text-sm font-medium mb-1">Tipo de data</label>
                <select name="date_mode" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                    <option value="" <?= empty($filterDateMode) ? 'selected' : '' ?>>Data da despesa</option>
                    <option value="invoice" <?= ($filterDateMode ?? '') === 'invoice' ? 'selected' : '' ?>>Mês da fatura (cartão)</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Categoria</label>
                <select name="categoria_id" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                    <option value="">Todas</option>
                    <option value="none" <?= (($filterCategoriaId ?? null) === 'none') ? 'selected' : '' ?>>Sem categoria</option>
                    <?php foreach ($categories as $c): ?>
                        <?php if ($c['tipo'] === 'Despesas' || empty($c['tipo'])): ?>
                            <option value="<?= $c['id'] ?>" <?= (($filterCategoriaId ?? null) === $c['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nome']) ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Cartão</label>
                <select name="cartao_id" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                    <option value="">Todos</option>
                    <option value="others" <?= (($filterCartaoId ?? null) === 'others') ? 'selected' : '' ?>>Outros (sem cartão)</option>
                    <?php foreach ($cards as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (($filterCartaoId ?? null) === $c['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nome']) ?>
                        </option>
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

    <!-- Formulário de Nova/Editar Despesa -->
    <div id="form" class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg mb-6">
        <h2 class="font-bold mb-4"><?= !empty($editingExpense) ? 'Editar Despesa' : 'Adicionar Despesa' ?></h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4" data-editing="<?= !empty($editingExpense) ? '1' : '0' ?>" data-has-card="<?= !empty($editingExpense['cartao_id']) ? '1' : '0' ?>" data-is-recurring="<?= !empty($editingExpense['recorrente_id']) ? '1' : '0' ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="apply_same_category" value="0">
            <input type="hidden" name="usar_parcelamento" value="0">
            <input type="hidden" name="update_confirmed" value="0">
            <input type="hidden" name="update_future" value="0">
            <?php if (!empty($editingExpense)): ?>
                <input type="hidden" name="edit_id" value="<?= $editingExpense['id'] ?>">
            <?php endif; ?>

            <div>
                <label class="block text-sm font-medium mb-1">Descrição *</label>
                <input type="text" name="descricao" required
                       value="<?= htmlspecialchars($editingExpense['descricao'] ?? '') ?>"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Valor *</label>
                <input type="number" name="valor" step="0.01" required oninput="atualizarVisualizacaoParcelas()"
                       value="<?= htmlspecialchars($editingExpense['valor'] ?? '') ?>"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Data *</label>
                <input type="date" name="data" 
                       value="<?= htmlspecialchars($editingExpense['data'] ?? date('Y-m-d')) ?>" required
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Categoria</label>
                <select name="categoria_id" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                    <option value="">Sem categoria</option>
                    <?php foreach ($categories as $c): ?>
                        <?php if ($c['tipo'] === 'Despesas' || empty($c['tipo'])): ?>
                            <option value="<?= $c['id'] ?>" 
                                    <?= ($editingExpense['categoria_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nome']) ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Cartão</label>
                <select name="cartao_id" id="cartao_id" onchange="toggleParcelamento()" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                    <option value="">Sem cartão</option>
                    <?php foreach ($cards as $c): ?>
                        <option value="<?= $c['id'] ?>"
                                <?= ($editingExpense['cartao_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Quantidade de Parcelas -->
            <div id="num_parcelas_container" style="display: none;">
                <label class="block text-sm font-medium mb-1">Qtd Parcelas</label>
                <input type="number" id="num_parcelas" name="num_parcelas" min="1" max="12" value="1"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded"
                       oninput="atualizarVisualizacaoParcelas()">
                <div id="parcelas_preview" class="text-xs text-gray-600 dark:text-gray-400 mt-2"></div>
            </div>

            <div class="md:col-span-3">
                <label class="block text-sm font-medium mb-1">Observação</label>
                <input type="text" name="observacao"
                       value="<?= htmlspecialchars($editingExpense['observacao'] ?? '') ?>"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div class="flex items-end gap-2 md:col-span-3">
                <label class="flex items-center">
                    <input type="checkbox" name="pago" value="1"
                           <?= (!empty($editingExpense) && $editingExpense['pago']) ? 'checked' : '' ?>
                           class="w-4 h-4 rounded mr-2">
                    <span class="text-sm">Pago</span>
                </label>
                <?php if (empty($editingExpense)): ?>
                    <label class="flex items-center">
                        <input type="checkbox" name="recorrente" value="1"
                               class="w-4 h-4 rounded mr-2">
                        <span class="text-sm">Recorrente (12 meses)</span>
                    </label>
                <?php endif; ?>
            </div>

            <div class="flex items-end gap-2 md:col-span-3">
                <button type="submit" class="btn btn-primary w-full font-semibold">
                    ✓ <?= !empty($editingExpense) ? 'Atualizar' : 'Salvar' ?>
                </button>
                <?php if (!empty($editingExpense)): ?>
                    <a href="/?route=expenses" class="btn btn-secondary font-semibold">
                        ✕ Cancelar
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Lista de Despesas -->
    <div class="overflow-x-auto">
        <?php if (empty($expenses)): ?>
            <p class="text-center text-gray-600 dark:text-gray-400 py-8">Nenhuma despesa registrada</p>
        <?php else: ?>
            <div class="flex items-center justify-between mb-2 text-xs text-gray-600 dark:text-gray-300">
                <span>Marque despesas para somar rapidamente.</span>
                <span><strong>Total selecionado:</strong> <span id="expenses-selected-total">R$ 0,00</span></span>
            </div>
            <div id="expenses-bulk-actions" class="flex items-center gap-2 mb-3 text-xs text-gray-800 dark:text-gray-100 bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-700 rounded px-3 py-2 shadow-sm" style="display:none;">
                <span class="font-semibold text-amber-800 dark:text-amber-300">Ações em lote:</span>
                <button type="button" id="expenses-bulk-edit-category" class="btn btn-secondary btn-xs px-3 py-1 border border-amber-200 dark:border-amber-500 rounded-full">Editar categoria</button>
                <button type="submit" form="expenses-bulk-form" name="bulk_action" value="mark_paid" id="expenses-bulk-mark-paid" class="btn btn-primary btn-xs px-3 py-1 border border-amber-200 dark:border-amber-500 rounded-full">Marcar como pago</button>
                <button type="submit" form="expenses-bulk-form" name="bulk_action" value="delete" id="expenses-bulk-delete" class="btn btn-danger btn-xs px-3 py-1 border border-amber-200 dark:border-amber-500 rounded-full">Excluir</button>
            </div>
            <form method="POST" id="expenses-bulk-form" class="hidden">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="bulk_ids" id="expenses-bulk-ids" value="">
                <input type="hidden" name="bulk_category_id" id="expenses-bulk-category-id" value="">
            </form>
            <table class="w-full text-sm">
                <thead class="bg-gray-100 dark:bg-gray-700 border-b dark:border-gray-600">
                    <tr>
                        <th class="px-2 py-3 text-center">
                            <input type="checkbox" id="expenses-select-all" class="w-4 h-4">
                        </th>
                        <th class="px-4 py-3 text-left">Data</th>
                        <th class="px-4 py-3 text-left">Descrição</th>
                        <th class="px-4 py-3 text-left">Categoria</th>
                        <th class="px-4 py-3 text-left">Cartão</th>
                        <th class="px-4 py-3 text-right">Valor</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expenses as $exp): ?>
                        <tr id="exp-<?= $exp['id'] ?>" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-2 py-3 text-center">
                                <input type="checkbox" class="expense-select-row w-4 h-4" data-id="<?= $exp['id'] ?>" data-amount="<?= htmlspecialchars(number_format($exp['valor'], 2, '.', '')) ?>">
                            </td>
                            <td class="px-4 py-3"><?= date('d/m/Y', strtotime($exp['data'])) ?></td>
                            <td class="px-4 py-3">
                                <p class="font-medium"><?= htmlspecialchars($exp['descricao']) ?></p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    <?= htmlspecialchars($exp['observacao'] ?? '') ?>
                                </p>
                            </td>
                            <td class="px-4 py-3"><?= htmlspecialchars($exp['categoria_nome'] ?? '—') ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars($exp['cartao_nome'] ?? '—') ?></td>
                            <td class="px-4 py-3 text-right font-semibold">
                                R$ <?= number_format($exp['valor'], 2, ',', '.') ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <form method="POST" style="display:inline;" class="toggle-paid-form" data-expense-id="<?= $exp['id'] ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                    <input type="hidden" name="toggle_paid" value="<?= $exp['id'] ?>">
                                    <button type="submit" class="px-2 py-1 rounded text-xs font-semibold <?= $exp['pago'] ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400' ?>">
                                        <?= $exp['pago'] ? '✓ Pago' : '⏳ Pendente' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-3 text-center space-x-2">
                                <a href="/?route=expenses&edit=<?= $exp['id'] ?>" 
                                   class="text-blue-600 dark:text-blue-400 hover:underline text-xs">
                                    ✏️ Editar
                                </a>
                                <form method="POST" style="display:inline;" class="expense-delete-form" data-description="<?= htmlspecialchars($exp['descricao']) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                    <input type="hidden" name="delete" value="<?= $exp['id'] ?>">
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
document.addEventListener('DOMContentLoaded', function () {
    const formWrapper = document.querySelector('#form form');
    if (!formWrapper) return;

    const modal = document.getElementById('apply-category-modal');
    const confirmBtn = document.getElementById('apply-category-confirm');
    const cancelBtn = document.getElementById('apply-category-cancel');
    const applyInput = formWrapper.querySelector('input[name="apply_same_category"]');
    const recurringModal = document.getElementById('recurring-update-modal');
    const recurOnlyBtn = document.getElementById('recurring-update-only');
    const recurAllBtn = document.getElementById('recurring-update-all');
    const inputUpdateConfirmed = formWrapper.querySelector('input[name="update_confirmed"]');
    const inputUpdateFuture = formWrapper.querySelector('input[name="update_future"]');

    let recurringHandled = false;
    let categoryHandled = false;

    formWrapper.addEventListener('submit', function (e) {
        const isEditing = formWrapper.dataset.editing === '1';
        if (!isEditing) return;

        const isRecurring = formWrapper.dataset.isRecurring === '1';

        // Primeiro, para despesas recorrentes, perguntar se aplica apenas nesta ou nas próximas
        if (isRecurring && inputUpdateConfirmed && inputUpdateConfirmed.value !== '1' && !recurringHandled) {
            e.preventDefault();
            document.body.classList.add('modal-open');
            recurringModal?.classList.remove('hidden');
            return;
        }

        const categorySelect = formWrapper.querySelector('select[name="categoria_id"]');
        const cardSelect = formWrapper.querySelector('select[name="cartao_id"]');

        const hasCategory = categorySelect && categorySelect.value;
        const hasCard = (formWrapper.dataset.hasCard === '1') || (cardSelect && cardSelect.value);

        // Depois, opcionalmente, perguntar se aplica categoria para lançamentos iguais
        if (hasCategory && hasCard && applyInput && !categoryHandled) {
            e.preventDefault();
            document.body.classList.add('modal-open');
            modal?.classList.remove('hidden');
            return; // Adicionado para evitar conflitos com outras condições
        }
    });

    confirmBtn?.addEventListener('click', function () {
        if (applyInput) applyInput.value = '1';
        categoryHandled = true;
        modal?.classList.add('hidden');
        document.body.classList.remove('modal-open');
        formWrapper.submit();
    });

    cancelBtn?.addEventListener('click', function () {
        if (applyInput) applyInput.value = '0';
        categoryHandled = true;
        modal?.classList.add('hidden');
        document.body.classList.remove('modal-open');
        formWrapper.submit();
    });

    // Controles do popup minimalista para recorrentes
    recurOnlyBtn?.addEventListener('click', function () {
        if (inputUpdateConfirmed) inputUpdateConfirmed.value = '1';
        if (inputUpdateFuture) inputUpdateFuture.value = '0';
        recurringHandled = true;
        recurringModal?.classList.add('hidden');
        document.body.classList.remove('modal-open');
        // Reenvia o formulário para seguir o fluxo normal (incluindo popup de categoria, se aplicável)
        if (formWrapper.requestSubmit) {
            formWrapper.requestSubmit();
        } else {
            formWrapper.submit();
        }
    });

    recurAllBtn?.addEventListener('click', function () {
        if (inputUpdateConfirmed) inputUpdateConfirmed.value = '1';
        if (inputUpdateFuture) inputUpdateFuture.value = '1';
        recurringHandled = true;
        recurringModal?.classList.add('hidden');
        document.body.classList.remove('modal-open');
        if (formWrapper.requestSubmit) {
            formWrapper.requestSubmit();
        } else {
            formWrapper.submit();
        }
    });
});

// Toggle pago via AJAX para não recarregar/rolar a página
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form.toggle-paid-form').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();

            const btn = this.querySelector('button[type="submit"]');
            if (!btn) return;

            const formData = new FormData(this);

            btn.disabled = true;

            fetch(this.action || window.location.href, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(response => {
                if (!response.ok) return;
                return response.json();
            }).then(data => {
                if (!data || !data.success) return;

                // Alternar visualização entre Pago / Pendente
                const isPaidNow = !!data.paid;

                if (isPaidNow) {
                    btn.textContent = '✓ Pago';
                    btn.classList.remove('bg-yellow-100', 'dark:bg-yellow-900/30', 'text-yellow-700', 'dark:text-yellow-400');
                    btn.classList.add('bg-green-100', 'dark:bg-green-900/30', 'text-green-700', 'dark:text-green-400');
                } else {
                    btn.textContent = '⏳ Pendente';
                    btn.classList.remove('bg-green-100', 'dark:bg-green-900/30', 'text-green-700', 'dark:text-green-400');
                    btn.classList.add('bg-yellow-100', 'dark:bg-yellow-900/30', 'text-yellow-700', 'dark:text-yellow-400');
                }
            }).finally(() => {
                btn.disabled = false;
            });
        });
    });
});

// Parcelamento
function toggleParcelamento() {
    const cartaoSelect = document.getElementById('cartao_id');
    const numParcContainer = document.getElementById('num_parcelas_container');
    const usarParcelamentoInput = document.querySelector('input[name="usar_parcelamento"]');
    
    if (cartaoSelect.value) {
        numParcContainer.style.display = 'block';
        atualizarVisualizacaoParcelas();
        if (usarParcelamentoInput) {
            usarParcelamentoInput.value = '1';
        }
    } else {
        numParcContainer.style.display = 'none';
        if (usarParcelamentoInput) {
            usarParcelamentoInput.value = '0';
        }
    }
}

function atualizarVisualizacaoParcelas() {
    const valorInput = document.querySelector('input[name="valor"]');
    const numParcelas = parseInt(document.getElementById('num_parcelas').value) || 1;
    const usarParcelamentoInput = document.querySelector('input[name="usar_parcelamento"]');

    // Se o número de parcelas for maior que 1, marcar flag de parcelamento
    if (usarParcelamentoInput) {
        usarParcelamentoInput.value = numParcelas > 1 ? '1' : '0';
    }
    const valorTotal = parseFloat(valorInput.value) || 0;
    
    if (valorTotal <= 0 || numParcelas === 1) {
        document.getElementById('parcelas_preview').textContent = '';
        return;
    }
    
    const valorParcela = Math.floor(valorTotal * 100 / numParcelas) / 100;
    const ultimaParcela = valorTotal - (valorParcela * (numParcelas - 1));
    
    let preview = `<div class="mt-1"><strong>Distribuição:</strong></div>`;
    for (let i = 1; i <= Math.min(numParcelas, 3); i++) {
        const valor = (i === numParcelas) ? ultimaParcela : valorParcela;
        preview += `<div>Parcela ${i}/${numParcelas}: R$ ${valor.toFixed(2)}</div>`;
    }
    if (numParcelas > 3) {
        preview += `<div>... (mais ${numParcelas - 3})</div>`;
    }
    preview += `<div class="mt-1 text-green-600 dark:text-green-400"><strong>Última: R$ ${ultimaParcela.toFixed(2)}</strong></div>`;
    
    document.getElementById('parcelas_preview').innerHTML = preview;
}

// Inicializar parcelamento ao carregar
document.addEventListener('DOMContentLoaded', function() {
    toggleParcelamento();
});

// Confirmação visual de exclusão (somente na tela de Despesas)
let currentDeleteForm = null;

document.addEventListener('DOMContentLoaded', function() {
    const deleteModal = document.getElementById('expense-delete-modal');
    const messageEl = document.getElementById('expense-delete-message');
    const confirmBtn = document.getElementById('expense-delete-confirm');
    const cancelBtn = document.getElementById('expense-delete-cancel');

    if (!deleteModal || !confirmBtn || !cancelBtn) return;

    document.querySelectorAll('form.expense-delete-form').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            currentDeleteForm = this;

            const desc = this.getAttribute('data-description') || '';
            if (messageEl) {
                messageEl.textContent = desc
                    ? `Deseja deletar a despesa "${desc}"?`
                    : 'Deseja deletar esta despesa?';
            }
            document.body.classList.add('modal-open');
            deleteModal.classList.remove('hidden');
        });
    });

    confirmBtn.addEventListener('click', function () {
        if (currentDeleteForm) {
            document.body.classList.remove('modal-open');
            deleteModal.classList.add('hidden');
            currentDeleteForm.submit();
            currentDeleteForm = null;
        }
    });

    cancelBtn.addEventListener('click', function () {
        document.body.classList.remove('modal-open');
        deleteModal.classList.add('hidden');
        currentDeleteForm = null;
    });
});
</script>

<div id="apply-category-modal" class="soft-modal hidden fixed inset-0 flex items-center justify-center z-50">
    <div class="soft-modal-card bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-2xl p-6 w-full max-w-md">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center">💡</div>
            <h3 class="text-lg font-bold">Aplicar categoria em lançamentos iguais</h3>
        </div>
        <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
            Deseja aplicar a mesma categoria para todas as despesas com a mesma descrição (incluindo parcelas), em qualquer cartão?
        </p>
        <div class="flex gap-3">
            <button id="apply-category-confirm" type="button" class="btn btn-primary w-full">
                Sim, aplicar
            </button>
            <button id="apply-category-cancel" type="button" class="btn btn-secondary w-full">
                Não, apenas esta
            </button>
        </div>
    </div>
</div>

<div id="recurring-update-modal" class="soft-modal hidden fixed inset-0 flex items-center justify-center z-50">
    <div class="soft-modal-card bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-2xl p-6 w-full max-w-md">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center">♻️</div>
            <h3 class="text-lg font-bold">Atualizar despesa recorrente</h3>
        </div>
        <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
            Esta despesa é recorrente. O que você deseja atualizar?
        </p>
        <div class="flex gap-3">
            <button id="recurring-update-only" type="button" class="btn btn-secondary w-full">
                Apenas esta
            </button>
            <button id="recurring-update-all" type="button" class="btn btn-primary w-full">
                Esta e as próximas
            </button>
        </div>
    </div>
</div>

<div id="expense-delete-modal" class="soft-modal hidden fixed inset-0 flex items-center justify-center z-50">
    <div class="soft-modal-card bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-2xl p-6 w-full max-w-md">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center">🗑️</div>
            <h3 class="text-lg font-bold">Deletar despesa</h3>
        </div>
        <p id="expense-delete-message" class="text-sm text-gray-600 dark:text-gray-300 mb-6">
            Deseja deletar esta despesa?
        </p>
        <div class="flex gap-3">
            <button id="expense-delete-cancel" type="button" class="btn btn-secondary w-full">
                Cancelar
            </button>
            <button id="expense-delete-confirm" type="button" class="btn btn-danger w-full">
                Deletar
            </button>
        </div>
    </div>
</div>

<script>
// Soma rápida de despesas selecionadas na lista
document.addEventListener('DOMContentLoaded', function () {
    const rowCheckboxes = Array.from(document.querySelectorAll('.expense-select-row'));
    const selectAll = document.getElementById('expenses-select-all');
    const totalEl = document.getElementById('expenses-selected-total');
    const bulkBar = document.getElementById('expenses-bulk-actions');
    const bulkIdsInput = document.getElementById('expenses-bulk-ids');
    const bulkButtons = document.querySelectorAll('#expenses-bulk-actions button');
    const bulkEditCategoryBtn = document.getElementById('expenses-bulk-edit-category');
    const bulkCategoryModal = document.getElementById('expenses-bulk-category-modal');
    const bulkCategorySelect = document.getElementById('expenses-bulk-category-select');
    const bulkCategoryCancel = document.getElementById('expenses-bulk-category-cancel');
    const bulkCategoryConfirm = document.getElementById('expenses-bulk-category-confirm');
    const bulkCategoryInput = document.getElementById('expenses-bulk-category-id');
    const bulkForm = document.getElementById('expenses-bulk-form');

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

<div id="expenses-bulk-category-modal" class="soft-modal hidden fixed inset-0 flex items-center justify-center z-50">
    <div class="soft-modal-card bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-2xl p-6 w-full max-w-md">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center">🏷️</div>
            <h3 class="text-lg font-bold">Aplicar categoria em lote</h3>
        </div>
        <p class="text-sm text-gray-600 dark:text-gray-300 mb-4">
            Selecione a categoria que será aplicada a todas as despesas marcadas.
        </p>
        <select id="expenses-bulk-category-select" class="w-full px-3 py-2 border dark:bg-gray-700 dark:border-gray-600 rounded mb-4 text-sm">
            <option value="">Escolha uma categoria...</option>
            <?php foreach ($categories as $c): ?>
                <?php if (($c['tipo'] ?? 'Despesas') === 'Despesas'): ?>
                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['nome']) ?></option>
                <?php endif; ?>
            <?php endforeach; ?>
        </select>
        <div class="flex gap-3">
            <button type="button" id="expenses-bulk-category-cancel" class="btn btn-secondary w-full">Cancelar</button>
            <button type="button" id="expenses-bulk-category-confirm" class="btn btn-primary w-full">Aplicar</button>
        </div>
    </div>
</div>
