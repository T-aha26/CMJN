<?= filAriane(['Produits' => urlListe('produits'), $produit['name'] => '/produits/' . (int) $produit['id'], 'Supprimer' => null]) ?>
<h1>Supprimer le produit</h1>

<p>Voulez-vous vraiment supprimer <strong><?= e($produit['name']) ?></strong> ?</p>
<p>Le produit disparaîtra du catalogue et des nouvelles commandes. Les commandes existantes gardent leurs lignes et leurs prix. Un administrateur peut le restaurer depuis la corbeille.</p>

<form method="post" action="/produits/<?= (int) $produit['id'] ?>/supprimer">
    <button type="submit">Oui, supprimer</button>
    <a href="/produits/<?= (int) $produit['id'] ?>">Annuler</a>
</form>