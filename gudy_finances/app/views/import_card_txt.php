<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 max-w-xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">Importar Fatura Cartão (TXT Bradesco)</h1>
    <form method="POST" enctype="multipart/form-data" class="mb-6">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Arquivo TXT exportado do Bradesco *</label>
            <input type="file" name="txt" accept=".txt,.csv,text/plain" required class="w-full px-3 py-2 border rounded dark:bg-gray-600 dark:border-gray-500">
        </div>
        <button type="submit" class="btn btn-primary font-semibold">Importar</button>
    </form>

    <?php if (!empty($errors)): ?>
        <div class="bg-red-100 text-red-800 p-3 rounded mb-4">
            <?= implode('<br>', $errors) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($imported)): ?>
        <div class="bg-green-100 text-green-800 p-3 rounded mb-4">
            <b>Importação realizada:</b><br>
            <pre><?= htmlspecialchars(print_r($imported, true)) ?></pre>
        </div>
    <?php endif; ?>
</div>
