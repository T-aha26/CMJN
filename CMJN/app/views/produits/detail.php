<?= filAriane(['Produits' => urlListe('produits'), $produit['name'] => null]) ?>
<h1><?= e($produit['name']) ?></h1>

<dl>
    <dt>Catégorie</dt>      <dd><?= e($produit['category_name']) ?></dd>
    <dt>Unité</dt>          <dd><?= e(UNITES_PRODUIT[$produit['unit']] ?? $produit['unit']) ?></dd>
    <dt>Prix unitaire</dt>  <dd><?= ar((int) $produit['unit_price']) ?> Ar</dd>
    <dt>État</dt>           <dd><?= $produit['is_active'] ? 'Actif' : 'Inactif' ?></dd>
    <dt>Stock disponible</dt>
<dd><?= (int) $produit['stock'] ?></dd>
</dl>

<p>
    <?php if (aRole('gestionnaire', 'admin')): ?>
        <a href="/produits/<?= (int) $produit['id'] ?>/modifier">Modifier</a> |
                <a href="/produits/<?= (int) $produit['id'] ?>/supprimer">Supprimer</a> |
    <?php endif; ?>
    <a href="<?= e(urlListe('produits')) ?>">Retour à la liste</a>
</p>