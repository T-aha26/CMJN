<h1>Produits</h1>

<?php if (aRole('gestionnaire', 'admin')): ?>
    <p><a href="/produits/nouveau">Nouveau produit</a></p>
<?php endif; ?>

<?php if (empty($produits)): ?>
        <p>
        Aucun produit pour le moment.
        <?php if (aRole('gestionnaire', 'admin')): ?>
            <a href="/produits/nouveau">Créer le premier produit</a>.
        <?php else: ?>
            Un gestionnaire doit d'abord ajouter des produits au catalogue.
        <?php endif; ?>
    </p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>Produit</th><th>Catégorie</th><th>Unité</th><th>Prix unitaire (Ar)</th><th>État</th></tr>
        </thead>
        <tbody>
        <?php foreach ($produits as $p): ?>
            <tr>
                <td><a href="/produits/<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a></td>
                <td><?= e($p['category_name']) ?></td>
                <td><?= e(UNITES_PRODUIT[$p['unit']] ?? $p['unit']) ?></td>
                <td><?= ar((int) $p['unit_price']) ?></td>
                <td><?= $p['is_active'] ? 'Actif' : 'Inactif' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <nav>
        <?php if ($page > 1): ?>
            <a href="/produits?page=<?= $page - 1 ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= $page ?> / <?= $pages ?></span>
        <?php if ($page < $pages): ?>
            <a href="/produits?page=<?= $page + 1 ?>">Suivant</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>