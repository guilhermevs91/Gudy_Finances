<div class="max-w-lg mx-auto">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-8">
        <h1 class="text-3xl font-bold text-center mb-2">💰 Gestor Financeiro</h1>
        <p class="text-center text-gray-600 dark:text-gray-400 mb-8">Crie sua conta</p>

        <?php if (isset($error)): ?>
            <div class="mb-4 p-4 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

            <div>
                <label class="block text-sm font-medium mb-1">Nome Completo</label>
                <input type="text" name="nome" required 
                       class="w-full px-4 py-2 border dark:bg-gray-700 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Email</label>
                <input type="email" name="email" required 
                       class="w-full px-4 py-2 border dark:bg-gray-700 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Senha</label>
                <input type="password" name="senha" required minlength="6"
                       class="w-full px-4 py-2 border dark:bg-gray-700 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">Mínimo 6 caracteres</p>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Confirmar Senha</label>
                <input type="password" name="senha_confirmacao" required minlength="6"
                       class="w-full px-4 py-2 border dark:bg-gray-700 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <button type="submit" class="btn btn-primary w-full font-semibold">
                Criar Conta
            </button>
        </form>

        <p class="text-center text-sm text-gray-600 dark:text-gray-400 mt-6">
            Já tem conta? <a href="/?route=login" class="text-indigo-600 dark:text-indigo-400 hover:underline">Faça login</a>
        </p>
    </div>
</div>
