<h1>Clients</h1>

<?php if (empty($clients)): ?>
    <p>Aucun client pour le moment.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Nom</th><th>Type</th><th>Téléphone</th><th>E-mail</th></tr>
        </thead>
        <tbody>
        <?php foreach ($clients as $c): ?>
            <tr>
                <td><?= htmlspecialchars($c['name']) ?></td>
                <td><?= htmlspecialchars($c['type']) ?></td>
                <td><?= htmlspecialchars($c['phone'] ?? '') ?></td>
                <td><?= htmlspecialchars($c['email'] ?? '') ?></td>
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