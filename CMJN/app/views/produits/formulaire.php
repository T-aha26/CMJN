<h1><?= e($titre) ?></h1>

<?php if ($erreurs): ?>
    <div role="alert">
        <p>Le formulaire contient des erreurs :</p>
        <ul>
            <?php foreach ($erreurs as $message): ?>
                <li><?= e($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (empty($categories)): ?>
    <p>Aucune catégorie n'existe : il faut en créer une avant d'ajouter un produit.</p>
<?php else: ?>
<form method="post" action="<?= e($action) ?>">
    <p>
        <label for="name">Nom *</label><br>
        <input id="name" name="name" type="text" maxlength="100" required
               value="<?= e($produit['name']) ?>">
    </p>
    <p>
        <label for="category_id">Catégorie *</label><br>
        <select id="category_id" name="category_id" required>
            <option value="">— Choisir —</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"
                    <?= (string) $produit['category_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="unit">Unité *</label><br>
        <select id="unit" name="unit">
            <?php foreach (UNITES_PRODUIT as $valeur => $libelle): ?>
                <option value="<?= e($valeur) ?>" <?= $produit['unit'] === $valeur ? 'selected' : '' ?>>
                    <?= e($libelle) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="unit_price">Prix unitaire (Ar) *</label><br>
        <input id="unit_price" name="unit_price" type="text" inputmode="numeric" required
               value="<?= e((string) $produit['unit_price']) ?>">
    </p>
    <p>
        <input id="is_active" name="is_active" type="checkbox" value="1"
               <?= !empty($produit['is_active']) ? 'checked' : '' ?>>
        <label for="is_active">Produit disponible à la vente</label>
    </p>
    <p>
        <button type="submit">Enregistrer</button>
        <a href="/produits">Annuler</a>
    </p>
</form>
<?php endif; ?>