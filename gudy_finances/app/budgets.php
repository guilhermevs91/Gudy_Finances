<div class="bg-white p-4 rounded shadow">
    <h2 class="font-bold mb-4">Orçamentos por Categoria - <?=$year?>/<?=$month?></h2>
    <form method="POST" class="grid grid-cols-1 gap-2 mb-4">
        <input type="hidden" name="ano" value="<?=$year?>" />
        <input type="hidden" name="mes" value="<?=$month?>" />
        <select name="categoria_id" class="border p-2 rounded">
            <?php foreach($cats as $c) echo "<option value=\"{$c['id']}\">{$c['nome']}</option>"; ?>
        </select>
        <input name="valor" placeholder="Valor mensal (ex: 500.00)" class="border p-2 rounded" />
        <div><button class="bg-blue-600 text-white px-3 py-2 rounded">Salvar orçamento</button></div>
    </form>

    <h3 class="font-semibold">Orçamentos atuais</h3>
    <ul>
        <?php foreach($current as $cid => $b): ?>
            <li><?php $cname = null; foreach($cats as $c) if($c['id']==$cid) $cname=$c['nome']; echo ($cname?:$cid) . ': R$ ' . number_format($b['valor'],2,',','.'); ?></li>
        <?php endforeach; ?>
    </ul>
</div>
