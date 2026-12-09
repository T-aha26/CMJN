<h1>Clients</h1>
<p><a href="/clients/nouveau">Nouveau client</a></p>

<?php if (empty($clients)): ?>
        <p>Aucun client pour le moment. <a href="/clients/nouveau">Créer le premier client</a>.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Nom</th><th>Type</th><th>Téléphone</th><th>E-mail</th></tr>
        </thead>
        <tbody>
        <?php foreach ($clients as $c): ?>
            <tr>
                <td><a href="/clients/<?= (int) $c['id'] ?>"><?= e($c['name']) ?></a></td>
                <td><?= e($c['type']) ?></td>
                <td><?= e($c['phone'] ?? '') ?></td>
                <td><?= e($c['email'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <nav>
        <?php if ($page > 1): ?>
            <a href="/clients?page=<?= $page - 1 ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= $page ?> / <?= $pages ?></span>
        <?php if ($page < $pages): ?>
            <a href="/clients?page=<?= $page + 1 ?>">Suivant</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>