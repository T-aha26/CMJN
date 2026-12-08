<h1>Commandes</h1>

<p><a href="/commandes/nouveau">Nouvelle commande</a></p>

<?php if (empty($commandes)): ?>
    <p>Aucune commande pour le moment. <a href="/commandes/nouveau">Créer la première</a></p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>N°</th><th>Client</th><th>Échéance</th><th>Statut</th><th>Total (Ar)</th>
                <?php if ($voitTout): ?><th>Saisie par</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($commandes as $c): ?>
            <tr>
                <td><a href="/commandes/<?= (int) $c['id'] ?>">N° <?= (int) $c['id'] ?></a></td>
                <td><?= e($c['customer_name']) ?></td>
                <td>
                    <?= e(dateFr($c['due_date'])) ?>
                    <?php if (estEnRetard($c)): ?><strong>(En retard)</strong><?php endif; ?>
                </td>
                <td><?= e(libelleStatut($c['status'])) ?></td>
                <td><?= ar((int) $c['total']) ?></td>
                <?php if ($voitTout): ?><td><?= e($c['user_name']) ?></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <nav>
        <?php if ($page > 1): ?>
            <a href="/commandes?page=<?= $page - 1 ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= $page ?> / <?= $pages ?></span>
        <?php if ($page < $pages): ?>
            <a href="/commandes?page=<?= $page + 1 ?>">Suivant</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>