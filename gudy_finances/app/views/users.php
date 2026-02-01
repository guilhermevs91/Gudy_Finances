<div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
    <h1 class="text-2xl font-bold mb-6">👥 Gerenciar Usuários</h1>

    <div class="overflow-x-auto">
        <?php if (empty($users)): ?>
            <p class="text-center text-gray-600 dark:text-gray-400 py-8">Nenhum usuário cadastrado</p>
        <?php else: ?>
            <table class="w-full">
                <thead class="bg-gray-100 dark:bg-gray-700 border-b dark:border-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">ID</th>
                        <th class="px-4 py-3 text-left">Nome</th>
                        <th class="px-4 py-3 text-left">Email</th>
                        <th class="px-4 py-3 text-center">Admin</th>
                        <th class="px-4 py-3 text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-4 py-3"><?= $user['id'] ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars($user['nome']) ?></td>
                            <td class="px-4 py-3"><?= htmlspecialchars($user['email']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-1 rounded text-sm font-semibold <?= $user['is_admin'] ? 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-400' ?>">
                                    <?= $user['is_admin'] ? '✓ Sim' : '— Não' ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center space-x-2">
                                <?php /* Permitir edição para todos, inclusive o próprio usuário */ ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                        <input type="hidden" name="toggle_admin" value="<?= $user['id'] ?>">
                                        <button type="submit" class="text-sm text-blue-600 dark:text-blue-400 hover:underline">
                                            <?= $user['is_admin'] ? 'Remover Admin' : 'Tornar Admin' ?>
                                        </button>
                                    </form>
                                    <span class="text-gray-300 dark:text-gray-600">|</span>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                                        <input type="hidden" name="delete_user" value="<?= $user['id'] ?>">
                                        <button type="submit" onclick="return confirm('Deletar este usuário?')"
                                                class="text-sm text-red-600 dark:text-red-400 hover:underline">
                                            Deletar
                                        </button>
                                    </form>
                                    <span class="text-gray-300 dark:text-gray-600">|</span>
                                    <a href="/?route=edit_user&id=<?= $user['id'] ?>" class="text-sm text-green-600 dark:text-green-400 hover:underline">Editar</a>
                                    <?php if ($user['id'] === Auth::userId()): ?>
                                        <span class="text-sm text-gray-600 dark:text-gray-400">(Você)</span>
                                    <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
