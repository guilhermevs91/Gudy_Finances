<div class="max-w-lg mx-auto">
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-8">
        <div class="flex justify-center mb-4">
            <img src="/img/logo-gudy-money.png.png" alt="Gudy Money" class="h-16 w-auto">
        </div>
        <p class="text-center text-gray-600 dark:text-gray-400 mb-8">Faça login na sua conta</p>

        <?php if (isset($success)): ?>
            <div class="mb-4 p-4 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="mb-4 p-4 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

            <div>
                <label class="block text-sm font-medium mb-1">Email</label>
                <input type="email" name="email" required 
                       class="w-full px-4 py-2 border dark:bg-gray-700 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Senha</label>
                <input type="password" name="senha" required 
                       class="w-full px-4 py-2 border dark:bg-gray-700 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
            </div>

            <button type="submit" class="btn btn-primary w-full font-semibold">
                Entrar
            </button>
        </form>

        <p class="text-center text-sm text-gray-600 dark:text-gray-400 mt-6">
            Não tem conta? <a href="/?route=setup" class="text-indigo-600 dark:text-indigo-400 hover:underline">Crie uma agora</a>
        </p>
    </div>
</div>
