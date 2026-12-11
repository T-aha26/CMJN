
<h1>Journal des actions</h1>

<p><?= (int) $total ?> action(s) enregistrée(s).</p>

<form method="get" action="/admin/journal" class="formulaire">
    <label for="action">Action</label>
    <select name="action" id="action">
        <option value="">Toutes les actions</option>
        <?php foreach ($listeActions as $a): ?>
            <option value="<?= e($a) ?>" <?= $filtreAction === $a ? 'selected' : '' ?>>
                <?= e($a) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="user_id">Utilisateur</label>
    <select name="user_id" id="user_id">
        <option value="0">Tous les utilisateurs</option>
        <?php foreach ($utilisateurs as $u): ?>
            <option value="<?= (int) $u['id'] ?>" <?= $filtreUser === (int) $u['id'] ? 'selected' : '' ?>>
                <?= e($u['name']) ?> — <?= e($u['email']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="date">Date</label>
    <input type="date" name="date" id="date" value="<?= e($filtreDate) ?>">

    <button type="submit">Filtrer</button>
    <a href="/admin/journal">Réinitialiser</a>
</form>

<div class="table-responsive">
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Utilisateur</th>
                <th>Action</th>
                <th>Type d'élément</th>
                <th>ID élément</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($actions as $a): ?>
                <tr>
                    <td><?= e($a['created_at']) ?></td>
                    <td>
                        <?php if ($a['user_name']): ?>
                            <?= e($a['user_name']) ?>
                        <?php else: ?>
                            Visiteur non connecté
                        <?php endif; ?>
                    </td>
                    <td><?= e($a['action']) ?></td>
                    <td><?= e($a['entity']) ?></td>
                    <td><?= $a['entity_id'] === null ? '—' : (int) $a['entity_id'] ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$actions): ?>
                <tr><td colspan="5">Aucune action trouvée.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<nav aria-label="Pagination du journal">
    <?php
    $parametres = [
        'action' => $filtreAction,
        'user_id' => $filtreUser,
        'date' => $filtreDate,
    ];
    ?>
    <?php if ($page > 1): ?>
        <a href="/admin/journal?<?= e(http_build_query($parametres + ['page' => $page - 1])) ?>">
            Page précédente
        </a>
    <?php endif; ?>

    <span>Page <?= (int) $page ?> / <?= (int) $pages ?></span>

    <?php if ($page < $pages): ?>
        <a href="/admin/journal?<?= e(http_build_query($parametres + ['page' => $page + 1])) ?>">
            Page suivante
        </a>
    <?php endif; ?>
</nav>
