<h1>Corbeille</h1>
<p>Éléments supprimés. Vous pouvez les restaurer ou les supprimer définitivement (action irréversible).</p>

<?php foreach ($groupes as $type => $groupe): ?>
    <h2><?= e($groupe['libelle']) ?></h2>
    <?php if (empty($groupe['elements'])): ?>
        <p>Aucun élément supprimé.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Élément</th><th>Supprimé le</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($groupe['elements'] as $el): ?>
                <tr>
                    <td><?= e($el['nom']) ?></td>
                    <td><?= e(dateFr($el['deleted_at'])) ?></td>
                    <td>
                        <form method="post" action="/corbeille/<?= e($type) ?>/<?= (int) $el['id'] ?>/restaurer" style="display:inline">
                            <button type="submit">Restaurer</button>
                        </form>
                        <a href="/corbeille/<?= e($type) ?>/<?= (int) $el['id'] ?>/purger">Supprimer définitivement</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endforeach; ?>