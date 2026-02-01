<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title><?=htmlspecialchars($title)?></title>
    <style>body{font-family:Arial,Helvetica,sans-serif}table{width:100%;border-collapse:collapse}th,td{padding:6px;border:1px solid #ddd}</style>
</head>
<body>
    <h1><?=htmlspecialchars($title)?></h1>
    <table>
        <thead><tr><th>Data</th><th>Descrição</th><th>Categoria</th><th>Valor</th><th>Pago</th></tr></thead>
        <tbody>
        <?php foreach($rows as $r): ?>
            <tr>
                <td><?=$r['data']?></td>
                <td><?=htmlspecialchars($r['descricao'])?></td>
                <td><?=$r['categoria_nome']?></td>
                <td><?=number_format($r['valor'],2,',','.')?></td>
                <td><?=$r['pago']? 'Sim':'Não'?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>