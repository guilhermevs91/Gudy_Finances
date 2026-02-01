<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Faturas de Cartão</h1>
    </div>

    <!-- Seleção de Cartão e filtros de data -->
    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-6">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
            <input type="hidden" name="route" value="card_invoices">
            <div class="flex-1">
                <label class="block text-sm font-medium mb-1">Cartão</label>
                <select name="cartao_id" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                    <option value="">Todos os cartões</option>
                    <?php foreach ($cards as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($selectedCardId ?? '') == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nome']) ?><?= $c['final'] ? ' • ' . htmlspecialchars($c['final']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Vencimento de</label>
                <input type="date" name="start" value="<?= htmlspecialchars($filterStart ?? '') ?>" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Vencimento até</label>
                <input type="date" name="end" value="<?= htmlspecialchars($filterEnd ?? '') ?>" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
            </div>
            <div>
                <button type="submit" class="btn btn-primary w-full text-sm mt-5 md:mt-0">Filtrar</button>
            </div>
        </form>
    </div>

    <!-- Formulário para criar novas faturas (permite selecionar um ou mais cartões) -->
    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-6">
        <h2 class="font-semibold mb-3 text-sm">Nova Fatura</h2>
        <form method="POST" id="new-invoices-form" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <input type="hidden" name="extra_months" id="invoice-extra-months" value="0">

            <div>
                <label class="block text-xs font-medium mb-1">Período Início *</label>
                <input type="date" name="periodo_inicio" required class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Período Fim (Fechamento) *</label>
                <input type="date" name="periodo_fim" required class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Vencimento *</label>
                <input type="date" name="data_vencimento" required class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Cartões (selecione um ou mais) *</label>
                <select name="cartoes_ids[]" multiple required class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm h-24">
                    <?php foreach ($cards as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($selectedCardId ?? null) === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['nome']) ?><?= $c['final'] ? ' • ' . htmlspecialchars($c['final']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-300">Use Ctrl (ou Cmd no Mac) para selecionar vários cartões.</p>
            </div>
            <div class="md:col-span-4 flex justify-end">
                <button type="submit" class="btn btn-primary text-sm font-semibold">➕ Criar Faturas</button>
            </div>
        </form>
    </div>

    <?php if (!empty($editInvoice)): ?>
        <!-- Formulário para editar fatura existente -->
        <div class="bg-yellow-50 dark:bg-yellow-900/30 p-4 rounded-lg mb-6 border border-yellow-200 dark:border-yellow-700">
            <h2 class="font-semibold mb-3 text-sm">Editar Fatura #<?= (int)$editInvoice['id'] ?></h2>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="editar_fatura_id" value="<?= (int)$editInvoice['id'] ?>">

                <div>
                    <label class="block text-xs font-medium mb-1">Período Início *</label>
                    <input type="date" name="periodo_inicio" required value="<?= htmlspecialchars($editInvoice['periodo_inicio']) ?>" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Período Fim (Fechamento) *</label>
                    <input type="date" name="periodo_fim" required value="<?= htmlspecialchars($editInvoice['periodo_fim']) ?>" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Vencimento *</label>
                    <input type="date" name="data_vencimento" required value="<?= htmlspecialchars($editInvoice['data_vencimento']) ?>" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium mb-1">Descrição (opcional)</label>
                    <input type="text" name="descricao" value="<?= htmlspecialchars($editInvoice['descricao'] ?? '') ?>" class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded text-sm">
                </div>
                <div class="md:col-span-4 flex justify-between items-center gap-3">
                    <a href="/?route=card_invoices&amp;cartao_id=<?= $selectedCardId ?>" class="text-xs text-gray-600 dark:text-gray-300 underline">Cancelar edição</a>
                    <button type="submit" class="btn btn-primary text-sm font-semibold">Salvar Alterações</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Lista de Faturas -->
    <div class="overflow-x-auto">
        <?php if (empty($invoices)): ?>
            <p class="text-center text-gray-600 dark:text-gray-400 py-6 text-sm">
                Nenhuma fatura cadastrada<?= $selectedCardId ? ' para este cartão.' : '.' ?>
            </p>
        <?php else: ?>
            <table class="w-full text-sm">
                    <thead class="bg-gray-100 dark:bg-gray-700 border-b dark:border-gray-600">
                        <tr>
                            <th class="px-4 py-3 text-left">Cartão</th>
                            <th class="px-4 py-3 text-left">Período</th>
                            <th class="px-4 py-3 text-left">Vencimento</th>
                            <th class="px-4 py-3 text-right">Total</th>
                            <th class="px-4 py-3 text-right">Pago</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($invoices as $inv): ?>
                            <tr class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-4 py-3">
                                    <?= htmlspecialchars($inv['cartao_nome'] ?? '—') ?>
                                    <?php if (!empty($inv['cartao_final'])): ?>
                                        <span class="text-xs text-gray-500 dark:text-gray-400">• <?= htmlspecialchars($inv['cartao_final']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?= date('d/m/Y', strtotime($inv['periodo_inicio'])) ?>
                                    —
                                    <?= date('d/m/Y', strtotime($inv['periodo_fim'])) ?>
                                    <?php if (!empty($inv['descricao'])): ?>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            <?= htmlspecialchars($inv['descricao']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <?= date('d/m/Y', strtotime($inv['data_vencimento'])) ?>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">
                                    R$ <?= number_format($inv['total'], 2, ',', '.') ?>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    R$ <?= number_format($inv['total_pago'], 2, ',', '.') ?>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <?php if ($inv['pago']): ?>
                                        <span class="px-2 py-1 rounded text-xs font-semibold bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">✓ Paga</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 rounded text-xs font-semibold bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400">⏳ Aberta</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <?php if (!$inv['pago'] && $inv['total'] > 0): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                                <input type="hidden" name="pagar_fatura_id" value="<?= $inv['id'] ?>">
                                                <button type="submit" class="btn btn-primary btn-sm text-xs font-semibold" onclick="return confirm('Marcar fatura como paga e quitar todas as despesas deste período?');">
                                                    💰 Pagar
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (!$inv['pago']): ?>
                                            <a href="/?route=card_invoices&amp;cartao_id=<?= $selectedCardId ?: $inv['cartao_id'] ?>&amp;edit_fatura_id=<?= $inv['id'] ?>"
                                               class="btn btn-secondary btn-sm text-xs font-semibold">
                                                ✏️ Editar
                                            </a>

                                            <form method="POST" style="display:inline;" onsubmit="return confirm('Excluir esta fatura? As despesas associadas continuarão registradas, apenas sem vínculo de fatura.');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                                <input type="hidden" name="delete_fatura_id" value="<?= $inv['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-sm text-xs font-semibold">
                                                    🗑 Excluir
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if ($inv['pago']): ?>
                                            <form method="POST" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                                <input type="hidden" name="reabrir_fatura_id" value="<?= $inv['id'] ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm text-xs font-semibold" onclick="return confirm('Reabrir esta fatura? As despesas voltarão a ficar em aberto.');">
                                                    🔓 Reabrir
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (!$inv['pago'] && $inv['total'] == 0): ?>
                                            <span class="text-xs text-gray-400">—</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
        <?php endif; ?>
    </div>
</div>

<div id="invoice-multi-modal" class="soft-modal hidden fixed inset-0 flex items-center justify-center z-50">
    <div class="soft-modal-card bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700 shadow-2xl p-6 w-full max-w-md">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center">📅</div>
            <h3 class="text-lg font-bold">Criar próximas faturas automaticamente</h3>
        </div>
        <p class="text-sm text-gray-600 dark:text-gray-300 mb-3">
            Deseja que o sistema crie também as próximas faturas mensais com base neste período e vencimento?
        </p>
        <p id="invoice-next-example" class="text-xs text-gray-500 dark:text-gray-400 mb-4 hidden"></p>
        <div class="mb-4">
            <label class="block text-xs font-medium mb-1">Quantidade de meses adicionais</label>
            <input type="number" id="invoice-extra-months-input" min="0" max="24" value="11" class="w-full px-3 py-2 border dark:bg-gray-700 dark:border-gray-600 rounded text-sm">
            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">Ex: 1 cria só a próxima fatura, 11 cria um ano inteiro.</p>
        </div>
        <div class="flex gap-3">
            <button type="button" id="invoice-multi-cancel" class="btn btn-secondary w-full">Só esta fatura</button>
            <button type="button" id="invoice-multi-confirm" class="btn btn-primary w-full">Criar próximas também</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('new-invoices-form');
    const extraHidden = document.getElementById('invoice-extra-months');
    const modal = document.getElementById('invoice-multi-modal');
    const nextExample = document.getElementById('invoice-next-example');
    const extraInput = document.getElementById('invoice-extra-months-input');
    const btnCancel = document.getElementById('invoice-multi-cancel');
    const btnConfirm = document.getElementById('invoice-multi-confirm');

    if (!form || !extraHidden || !modal || !extraInput || !btnCancel || !btnConfirm) return;

    const inicioInput = form.querySelector('input[name="periodo_inicio"]');
    const fimInput = form.querySelector('input[name="periodo_fim"]');
    const vencInput = form.querySelector('input[name="data_vencimento"]');

    let handled = false;

    function formatDateBR(d) {
        const dd = String(d.getDate()).padStart(2, '0');
        const mm = String(d.getMonth() + 1).padStart(2, '0');
        const yyyy = d.getFullYear();
        return dd + '/' + mm + '/' + yyyy;
    }

    function addMonths(d, n) {
        return new Date(d.getFullYear(), d.getMonth() + n, d.getDate());
    }

    form.addEventListener('submit', function (e) {
        if (handled) return;
        e.preventDefault();

        // Montar exemplo da próxima fatura, se datas válidas
        if (inicioInput && fimInput && vencInput && inicioInput.value && fimInput.value && vencInput.value) {
            const start = new Date(inicioInput.value + 'T00:00:00');
            const end = new Date(fimInput.value + 'T00:00:00');
            const due = new Date(vencInput.value + 'T00:00:00');

            if (!isNaN(start) && !isNaN(end) && !isNaN(due)) {
                const nextStart = addMonths(start, 1);
                const nextEnd = addMonths(end, 1);
                const nextDue = addMonths(due, 1);
                nextExample.textContent = 'Exemplo da próxima: ' +
                    formatDateBR(nextStart) + ' até ' + formatDateBR(nextEnd) +
                    ' com vencimento em ' + formatDateBR(nextDue) + '.';
                nextExample.classList.remove('hidden');
            } else {
                nextExample.classList.add('hidden');
            }
        } else {
            nextExample.classList.add('hidden');
        }

        modal.classList.remove('hidden');
    });

    btnCancel.addEventListener('click', function () {
        extraHidden.value = '0';
        handled = true;
        modal.classList.add('hidden');
        form.submit();
    });

    btnConfirm.addEventListener('click', function () {
        let extras = parseInt(extraInput.value, 10);
        if (isNaN(extras) || extras < 1) extras = 1;
        if (extras > 24) extras = 24;
        extraHidden.value = String(extras);
        handled = true;
        modal.classList.add('hidden');
        form.submit();
    });
});
</script>
