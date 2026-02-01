<div class="bg-white p-4 rounded shadow">
    <h2 class="font-bold mb-4">Busca</h2>
    <form method="GET" action="/?route=search" class="mb-4">
        <input name="q" value="<?=htmlspecialchars($q)?>" placeholder="Buscar descrição" class="border p-2 rounded" />
        <button class="bg-gray-200 px-3 rounded">Pesquisar</button>
    </form>
    <?php if(empty($results)): ?><div class="text-sm">Nenhum resultado</div><?php else: ?>
        <table class="w-full text-left"><thead><tr><th>Data</th><th>Descrição</th><th>Valor</th><th></th></tr></thead><tbody>
        <?php foreach($results as $r): ?><tr><td><?=$r['data']?></td><td><?=$r['descricao']?></td><td>R$ <?=number_format($r['valor'],2,',','.')?></td><td></td></tr><?php endforeach; ?>
        </tbody></table>
    <?php endif; ?>
</div>