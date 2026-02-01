<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
    <div class="flex justify-between items-center mb-6">
        <h1 class="text-2xl font-bold">Cartões</h1>
        <a href="#form" class="btn btn-primary">
            ➕ Novo Cartão
        </a>
    </div>

    <!-- Formulário de Novo Cartão -->
    <div id="form" class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg mb-6">
        <h2 class="font-bold mb-4">Adicionar Cartão</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

            <div>
                <label class="block text-sm font-medium mb-1">Nome *</label>
                <input type="text" name="nome" required
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Final (4 dígitos)</label>
                <input type="text" name="final" maxlength="4" pattern="\d{4}" placeholder="1234"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Bandeira</label>
                <input type="text" name="bandeira" placeholder="VISA, Mastercard, Elo..."
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Limite (R$)</label>
                <input type="number" name="limite" step="0.01"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Dia Fechamento</label>
                <input type="number" name="dia_fechamento" min="1" max="31"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Dia Vencimento</label>
                <input type="number" name="dia_vencimento" min="1" max="31"
                       class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
            </div>

            <div class="flex items-end gap-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" id="isAdicional" onchange="toggleCartaoAdicionalSelect()"
                           class="w-4 h-4 rounded border-gray-300">
                    <span class="text-sm font-medium">Cartão Adicional</span>
                </label>
            </div>

            <div id="cartaoAdicionalSelect" style="display: none;">
                <label class="block text-sm font-medium mb-1">Cartão Principal</label>
                <select name="cartao_adicional_id" 
                        class="w-full px-3 py-2 border dark:bg-gray-600 dark:border-gray-500 rounded">
                    <option value="">Selecione o cartão principal...</option>
                </select>
            </div>

            <div class="flex items-end">
                <button type="submit" class="btn btn-primary w-full font-semibold">
                    ✓ Salvar
                </button>
            </div>
        </form>
    </div>

    <!-- Lista de Cartões -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php if (empty($cards)): ?>
            <p class="text-center text-gray-600 dark:text-gray-400 col-span-full py-8">
                Nenhum cartão cadastrado
            </p>
        <?php else: ?>
            <?php foreach ($cards as $card): ?>
                <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 text-white rounded-lg p-6 shadow-lg">
                    <div class="flex justify-between items-start mb-4">
                        <div>
                            <p class="text-sm opacity-90"><?= htmlspecialchars($card['bandeira'] ?? 'Cartão') ?></p>
                            <p class="text-xl font-bold"><?= htmlspecialchars($card['nome']) ?></p>
                            <?php if ($card['cartao_adicional_id']): ?>
                                <p class="text-xs opacity-75 mt-1">📎 Cartão Adicional</p>
                            <?php endif; ?>
                        </div>
                        <span class="text-2xl">💳</span>
                    </div>

                    <div class="mb-6">
                        <p class="text-sm opacity-90">Limite</p>
                        <p class="text-2xl font-bold">R$ <?= number_format($card['limite'], 2, ',', '.') ?></p>
                    </div>

                    <div class="grid grid-cols-2 gap-4 text-sm mb-6 border-t border-white border-opacity-30 pt-4">
                        <div>
                            <p class="opacity-90">Fechamento</p>
                            <p class="font-semibold"><?= $card['dia_fechamento'] ?? '—' ?></p>
                        </div>
                        <div>
                            <p class="opacity-90">Vencimento</p>
                            <p class="font-semibold"><?= $card['dia_vencimento'] ?? '—' ?></p>
                        </div>
                        <div>
                            <p class="opacity-90">Final</p>
                            <p class="font-semibold"><?= htmlspecialchars($card['final'] ?? '—') ?></p>
                        </div>
                    </div>

                    <div class="flex gap-2">
                        <button onclick="openEditCard(<?= htmlspecialchars(json_encode($card)) ?>)" 
                            class="flex-1 px-3 py-2 bg-white text-indigo-600 rounded text-sm font-semibold hover:bg-indigo-50">
                            ✏️ Editar
                        </button>
                        <form method="POST" style="display:inline-block; flex: 1;">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="delete" value="<?= $card['id'] ?>">
                                <button type="submit" onclick="return confirmDelete('Deletar cartão?')"
                                    class="btn btn-danger w-full text-sm font-semibold">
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
// All cards from the server
const allCards = <?= json_encode(array_map(fn($c) => ['id' => $c['id'], 'nome' => $c['nome'], 'final' => $c['final']], $cards)) ?>;

function openEditCard(card) {
    const form = document.getElementById('form');
    const inputs = form.querySelectorAll('input[type="text"], input[type="number"]');
    inputs[0].value = card.nome;
    inputs[1].value = card.final || '';
    inputs[2].value = card.bandeira || '';
    inputs[3].value = card.limite || 0;
    inputs[4].value = card.dia_fechamento || '';
    inputs[5].value = card.dia_vencimento || '';

    // Handle additional card checkbox
    const isAdicional = form.querySelector('#isAdicional');
    const cartaoAdicionalSelect = form.querySelector('select[name="cartao_adicional_id"]');
    if (card.cartao_adicional_id) {
        isAdicional.checked = true;
        cartaoAdicionalSelect.value = card.cartao_adicional_id;
        document.getElementById('cartaoAdicionalSelect').style.display = 'block';
    } else {
        isAdicional.checked = false;
        cartaoAdicionalSelect.value = '';
        document.getElementById('cartaoAdicionalSelect').style.display = 'none';
    }

    // Remove input id antigo se existir
    let oldId = form.querySelector('input[name="id"]');
    if (oldId) oldId.remove();
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'id';
    input.value = card.id;
    form.querySelector('form').appendChild(input);

    // Update available options for parent card
    updateCardSelectOptions(card.id);

    form.scrollIntoView({ behavior: 'smooth' });
}

function toggleCartaoAdicionalSelect() {
    const select = document.getElementById('cartaoAdicionalSelect');
    const isChecked = document.getElementById('isAdicional').checked;
    select.style.display = isChecked ? 'block' : 'none';
    
    if (!isChecked) {
        document.querySelector('select[name="cartao_adicional_id"]').value = '';
    }
}

function updateCardSelectOptions(currentCardId) {
    const cardSelect = document.querySelector('select[name="cartao_adicional_id"]');
    
    // Clear existing options except the first one
    while (cardSelect.options.length > 1) {
        cardSelect.remove(1);
    }
    
    // Add all available cards
    allCards.forEach(card => {
        // Don't show the same card as an option
        if (currentCardId && parseInt(currentCardId) === parseInt(card.id)) {
            return;
        }
        
        const option = document.createElement('option');
        option.value = card.id;
        option.textContent = `${card.nome} (${card.final})`;
        cardSelect.appendChild(option);
    });
}

// Initialize select options on page load
document.addEventListener('DOMContentLoaded', function() {
    updateCardSelectOptions(null);
});
</script>
