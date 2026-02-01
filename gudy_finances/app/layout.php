<?php
// $name is page filename passed by view(); other variables are extracted
?><!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Gerenciador Financeiro</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/assets/style.css">
</head>
<body class="bg-gray-100 text-gray-900">
<nav class="bg-white shadow p-4 flex justify-between">
    <div class="font-bold">Gerenciador Financeiro</div>
    <div class="space-x-4 flex items-center">
        <form method="GET" action="/?route=search" class="mr-4">
            <input name="q" placeholder="Buscar..." class="border rounded px-2 py-1 text-sm" />
        </form>
        <a href="/?route=dashboard" class="text-sm">Dashboard</a>
        <a href="/?route=expenses" class="text-sm">Despesas</a>
        <a href="/?route=cards" class="text-sm">Cartões</a>
        <a href="/?route=categories" class="text-sm">Categorias</a>
        <a href="/?route=import_csv" class="text-sm">Importar CSV</a>
        <a href="/?route=report_print" class="text-sm">Relatório</a>
        <a href="/?route=logout" class="text-sm text-red-600">Sair</a>
        <button id="dark-toggle" class="ml-4 text-sm bg-gray-200 px-2 py-1 rounded">Modo</button>
    </div>
</nav>
<main class="p-6">
    <div class="container mx-auto">
        <?php include __DIR__ . '/' . $name . '.php'; ?>
    </div>
</main>
<script src="/assets/app.js"></script>
<script>
try{
  document.getElementById('dark-toggle').addEventListener('click', function(e){
      e.preventDefault();
      if (localStorage.getItem('dark') === '1') { localStorage.removeItem('dark'); document.documentElement.classList.remove('dark'); }
      else { localStorage.setItem('dark','1'); document.documentElement.classList.add('dark'); }
  });
}catch(e){}
</script>
</body>
</html>