<div class="grid md:grid-cols-3 gap-4">
    <div class="col-span-2 bg-white p-4 rounded shadow">
        <h3 class="font-bold mb-2">Resumo do mês</h3>
        <p>Total de lançamentos: <?=count($totals)?></p>
        <p class="font-semibold mt-2">Gasto no mês: R$ <?=number_format($totalAmount,2,',','.')?> <span class="text-sm text-gray-600">(Mês anterior: R$ <?=number_format($prevAmount,2,',','.')?>)</span></p>
        <div class="mt-4">
            <h4 class="font-semibold">Gastos por categoria</h4>
            <ul>
                <?php
                $byCat = [];
                foreach($totals as $t){ $byCat[$t['categoria_id']] = ($byCat[$t['categoria_id']] ?? 0) + $t['valor']; }
                foreach($cats as $c){
                    $v = $byCat[$c['id']] ?? 0;
                    $budget = $budgets[$c['id']]['valor'] ?? null;
                    $warn = ($budget !== null && $v >= $budget) ? 'text-red-600' : 'text-gray-700';
                    echo "<li class=\"flex justify-between\"><span>{$c['nome']}</span><span class=\"{$warn}\">R$ ".number_format($v,2,',','.')."" . ($budget?" / R$ ".number_format($budget,2,',','.'):'') . "</span></li>";
                }
                ?>
            </ul>
        </div>
        <?php if(!empty($alerts)): ?>
            <div class="mt-4 p-3 bg-red-50 border border-red-100 rounded">
                <h4 class="font-semibold text-red-600">Orçamentos estourados</h4>
                <ul class="text-sm">
                <?php foreach($alerts as $a): ?>
                    <?php $cdata = null; foreach($cats as $cc) if($cc['id']==$a['categoria_id']) $cdata=$cc; ?>
                    <li><?=$cdata?htmlspecialchars($cdata['nome']):'Categoria '.$a['categoria_id']?>: gasto R$ <?=number_format($a['spent'],2,',','.')?> / limite R$ <?=number_format($a['limit'],2,',','.')?></li>
                <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>
    <div class="bg-white p-4 rounded shadow">
        <h3 class="font-bold mb-2">Cartões</h3>
        <ul>
            <?php foreach($cards as $c){ echo "<li class=\"mb-2\"><div class=\"font-semibold\">{$c['nome']}</div><div class=\"text-sm\">Bandeira: {$c['bandeira']} | Limite: R$ ".number_format($c['limite'],2,',','.')."</div></li>"; } ?>
        </ul>
    </div>
</div>