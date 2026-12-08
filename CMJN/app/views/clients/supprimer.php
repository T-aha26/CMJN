<h1>Supprimer le client</h1>

<p>Voulez-vous vraiment supprimer <strong><?= e($client['name']) ?></strong> ?</p>
<p>Le client disparaîtra de la liste. Ses commandes restent conservées.</p>

<form method="post" action="/clients/<?= (int) $client['id'] ?>/supprimer">
    <button type="submit">Oui, supprimer</button>
    <a href="/clients/<?= (int) $client['id'] ?>">Annuler</a>
</form>