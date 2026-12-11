
<h1>Gestion des utilisateurs</h1>

<p>Seuls les administrateurs peuvent modifier les rôles.</p>

<div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>Nom</th>
                <th>E-mail</th>
                <th>Rôle actuel</th>
                <th>Modifier le rôle</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($utilisateurs as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['role']) ?></td>
                    <td>
                        <form method="post"
                              action="/admin/utilisateurs/<?= (int) $u['id'] ?>/role">
                            <select name="role" aria-label="Nouveau rôle pour <?= e($u['name']) ?>">
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= e($role) ?>"
                                        <?= $u['role'] === $role ? 'selected' : '' ?>>
                                        <?= e($role) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit">Enregistrer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
