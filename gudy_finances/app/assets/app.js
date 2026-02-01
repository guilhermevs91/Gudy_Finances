document.addEventListener('DOMContentLoaded', function () {
	// Utilitário para formatar número como moeda BR
	function formatCurrencyBR(value) {
		const n = isNaN(value) ? 0 : value;
		return n.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
	}

	// Soma selecionados em uma tabela (genérico)
	function setupSelectionSum(rowSelector, selectAllSelector, totalSelector) {
		const rows = Array.from(document.querySelectorAll(rowSelector));
		if (!rows.length) return;

		const selectAll = document.querySelector(selectAllSelector);
		const totalEl = document.querySelector(totalSelector);
		if (!totalEl) return;

		function recalc() {
			let sum = 0;
			rows.forEach(cb => {
				if (cb.checked) {
					const amount = parseFloat(cb.getAttribute('data-amount') || '0');
					if (!isNaN(amount)) sum += amount;
				}
			});
			totalEl.textContent = 'R$ ' + formatCurrencyBR(sum);
		}

		rows.forEach(cb => {
			cb.addEventListener('change', function () {
				// Atualizar "selecionar todos" (se existir)
				if (selectAll) {
					const allChecked = rows.every(r => r.checked);
					const anyChecked = rows.some(r => r.checked);
					selectAll.indeterminate = !allChecked && anyChecked;
					selectAll.checked = allChecked;
				}
				recalc();
			});
		});

		if (selectAll) {
			selectAll.addEventListener('change', function () {
				rows.forEach(cb => { cb.checked = selectAll.checked; });
				selectAll.indeterminate = false;
				recalc();
			});
		}

		// Inicializa com zero
		recalc();
	}

	// Despesas
	setupSelectionSum('.expense-select-row', '#expenses-select-all', '#expenses-selected-total');

	// Receitas
	setupSelectionSum('.receive-select-row', '#receives-select-all', '#receives-selected-total');
});

