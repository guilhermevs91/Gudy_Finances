<div class="bg-white p-4 rounded shadow">
    <h2 class="font-bold mb-4">Despesas</h2>
    <form method="GET" class="flex gap-2 mb-4">
        <input type="date" name="start" class="border p-2 rounded" />
        <input type="date" name="end" class="border p-2 rounded" />
        <select name="categoria_id" class="border p-2 rounded">
            <option value="">Todas categorias</option>
            <?php foreach($cats as $c) echo "<option value=\"{$c['id']}\">{$c['nome']}</option>"; ?>
        </select>
        <select name="cartao_id" class="border p-2 rounded">
            <option value="">Todos cartões</option>
            <?php foreach($cards as $c) echo "<option value=\"{$c['id']}\">{$c['nome']}</option>"; ?>
        </select>
        <button class="bg-gray-200 px-3 rounded">Filtrar</button>
    </form>

    <form method="POST" class="grid grid-cols-2 gap-2 mb-4">
        <input name="descricao" placeholder="Descrição" class="border p-2 rounded" required />
        <input name="valor" placeholder="Valor" class="border p-2 rounded" required />
        <input type="date" name="data" class="border p-2 rounded" required />
        <select name="categoria_id" class="border p-2 rounded">
            <option value="">Sem categoria</option>
            <?php foreach($cats as $c) echo "<option value=\"{$c['id']}\">{$c['nome']}</option>"; ?>
        </select>
        <select name="cartao_id" class="border p-2 rounded">
            <option value="">Sem cartão</option>
            <?php foreach($cards as $c) echo "<option value=\"{$c['id']}\">{$c['nome']}</option>"; ?>
        </select>
        <input name="observacao" placeholder="Observação" class="border p-2 rounded" />
        <label class="flex items-center"><input type="checkbox" name="recorrente" value="1" class="mr-2">Recorrente</label>
        <label class="flex items-center"><input type="checkbox" name="pago" value="1" class="mr-2">Pago</label>
        <div><button class="bg-green-600 text-white px-3 py-2 rounded">Adicionar</button></div>
    </form>

    <table class="w-full text-left">
        <thead><tr><th>Data</th><th>Descrição</th><th>Categoria</th><th>Valor</th><th>Pago</th><th></th></tr></thead>
        <tbody>
            <?php foreach($expenses as $e): ?>
                <tr>
                    <td><?=$e['data']?></td>
                    <td><?=$e['descricao']?></td>
                    <td><?=$e['categoria_nome']?></td>
                    <td>R$ <?=number_format($e['valor'],2,',','.')?></td>
                    <td><?= $e['pago'] ? 'Sim' : 'Não' ?> <a href="/?route=expenses&toggle_paid=<?=$e['id']?>" class="ml-2 text-sm text-blue-600">[mudar]</a></td>
                    <td>
                        <a href="/?route=expenses&delete=<?=$e['id']?>" class="text-red-600">Excluir</a>
                        <?php if(!empty($e['recorrente_id'])): ?> |
                            <a href="/?route=recurring_delete&rid=<?=$e['recorrente_id']?>" class="text-sm text-yellow-600">Excluir série</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>