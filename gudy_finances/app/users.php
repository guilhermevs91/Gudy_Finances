<div class="bg-white p-4 rounded shadow">
    <h2 class="font-bold mb-4">Usuários</h2>
    <table class="w-full text-left"><thead><tr><th>ID</th><th>Nome</th><th>Email</th><th>Admin</th><th></th></tr></thead><tbody>
        <?php foreach($users as $u): ?>
            <tr>
                <td><?=$u['id']?></td>
                <td><?=htmlspecialchars($u['nome'])?></td>
                <td><?=htmlspecialchars($u['email'])?></td>
                <td><?= $u['is_admin'] ? 'Sim' : 'Não' ?></td>
                <td>
                    <form method="POST" style="display:inline">
                        <input type="hidden" name="toggle_id" value="<?=$u['id']?>" />
                        <button class="text-sm bg-gray-200 px-2 py-1 rounded">Toggle Admin</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody></table>
</div>
