<?= filAriane(['Commandes' => urlListe('commandes'), $titre => null]) ?>
<h1>Supprimer la commande n° <?= (int) $commande['id'] ?></h1>

<p>Voulez-vous vraiment supprimer la commande n° <?= (int) $commande['id'] ?> de <strong><?= e($commande['customer_name']) ?></strong> (<?= ar((int) $commande['total']) ?> Ar) ?</p>
<p>Elle disparaîtra des listes. Un administrateur peut la restaurer depuis la corbeille.</p>

<form method="post" action="/commandes/<?= (int) $commande['id'] ?>/supprimer">
    <button type="submit">Oui, supprimer</button>
    <a href="/commandes/<?= (int) $commande['id'] ?>">Annuler</a>
</form>