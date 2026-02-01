<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
    <h1 class="text-2xl font-bold mb-6">📥 Importar Despesas (CSV)</h1>

    <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg mb-6">
        <h3 class="font-semibold mb-2">Formato do Arquivo CSV:</h3>
        <p class="text-sm text-gray-700 dark:text-gray-300 font-mono mb-3">
            descricao,valor,data,categoria,cartao,observacao,pago
        </p>
        <p class="text-sm text-gray-700 dark:text-gray-300">
            Exemplo:
        </p>
        <pre class="text-sm bg-gray-100 dark:bg-gray-700 p-3 rounded mt-2 overflow-x-auto">Mercado,150.50,2026-01-05,Alimentação,Visa Gold,Supermercado,Sim
Uber,25.00,2026-01-06,Transporte,Visa Gold,Ida ao trabalho,Sim
Netflix,49.90,2026-01-10,Entretenimento,,Assinatura mensal,Sim</pre>
    </div>

    <form method="POST" enctype="multipart/form-data" class="bg-gray-50 dark:bg-gray-700 p-6 rounded-lg">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

        <div class="mb-6">
            <label class="block text-sm font-medium mb-2">Selecione o arquivo CSV *</label>
            <input type="file" name="csv" accept=".csv" required
                   class="w-full px-4 py-3 border-2 border-dashed dark:bg-gray-700 dark:border-gray-600 rounded-lg cursor-pointer hover:border-blue-500">
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-2">
                Tamanho máximo: 5MB
            </p>
        </div>

        <button type="submit" class="btn btn-primary w-full font-semibold text-lg">
            ✓ Importar Despesas
        </button>
    </form>

    <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="p-4 bg-green-50 dark:bg-green-900/30 border-l-4 border-green-600 rounded">
            <h4 class="font-semibold text-green-700 dark:text-green-400 mb-2">✓ Nomes de Categorias</h4>
            <p class="text-sm text-green-700 dark:text-green-400">
                Use os mesmos nomes cadastrados no sistema
            </p>
        </div>
        <div class="p-4 bg-green-50 dark:bg-green-900/30 border-l-4 border-green-600 rounded">
            <h4 class="font-semibold text-green-700 dark:text-green-400 mb-2">✓ Nomes de Cartões</h4>
            <p class="text-sm text-green-700 dark:text-green-400">
                Deixe em branco se a despesa não foi com cartão
            </p>
        </div>
    </div>

    <div class="mt-8 p-4 bg-gray-100 dark:bg-gray-700 rounded">
        <h3 class="font-semibold mb-2">Dicas:</h3>
        <ul class="text-sm text-gray-700 dark:text-gray-300 space-y-1">
            <li>• Datas devem estar no formato YYYY-MM-DD (2026-01-15)</li>
            <li>• Valores podem usar ponto (150.50) ou vírgula (150,50)</li>
            <li>• Coluna "pago" aceita Sim/Não, 1/0 ou True/False</li>
            <li>• Colunas opcionais podem ficar vazias (apenas com vírgula)</li>
            <li>• Máximo 5MB de arquivo</li>
        </ul>
    </div>
</div>
