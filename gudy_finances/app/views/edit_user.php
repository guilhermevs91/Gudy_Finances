<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6 max-w-lg mx-auto">
    <h1 class="text-2xl font-bold mb-6">Editar Usuário</h1>
    <p class="mb-4"><b>ID:</b> <?= $user['id'] ?> <br> <b>Nome:</b> <?= htmlspecialchars($user['nome']) ?> <br> <b>Email:</b> <?= htmlspecialchars($user['email']) ?></p>
    <form method="POST" class="space-y-4">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="edit_user_id" value="<?= $user['id'] ?>">
        <div class="border-t pt-4 mt-4">
            <h2 class="font-semibold mb-2">Limpar dados do usuário</h2>
            <button name="clear_expenses" value="1" type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700 mr-2">Limpar Despesas</button>
            <button name="clear_receives" value="1" type="submit" class="px-4 py-2 bg-orange-600 text-white rounded hover:bg-orange-700 mr-2">Limpar Receitas</button>
            <button name="clear_categories" value="1" type="submit" class="px-4 py-2 bg-yellow-600 text-white rounded hover:bg-yellow-700 mr-2">Limpar Categorias</button>
            <button name="clear_budgets" value="1" type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Limpar Orçamentos</button>
        </div>
    </form>
    <div class="mt-6">
        <a href="/?route=users" class="text-blue-600 dark:text-blue-400 hover:underline">← Voltar para usuários</a>
    </div>
</div>
