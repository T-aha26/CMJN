<?= filAriane(['Clients' => urlListe('clients'), $client['name'] => '/clients/' . (int) $client['id'], 'Supprimer' => null]) ?>
<h1>Supprimer le client</h1>

<?php if ($actives > 0): ?>
    <p role="alert">
        <strong>Suppression impossible :</strong> <?= e($client['name']) ?> a
        <?= (int) $actives ?> commande(s) en cours. Livrez-les ou annulez-les d'abord.
    </p>
    <p><a href="/clients/<?= (int) $client['id'] ?>">Retour à la fiche</a></p>
<?php else: ?>
    <p>Voulez-vous vraiment supprimer <strong><?= e($client['name']) ?></strong> ?</p>
    <p>Le client disparaîtra des listes. Ses commandes terminées sont conservées, et un administrateur peut le restaurer depuis la corbeille.</p>

    <form method="post" action="/clients/<?= (int) $client['id'] ?>/supprimer">
        <button type="submit">Oui, supprimer</button>
        <a href="/clients/<?= (int) $client['id'] ?>">Annuler</a>
    </form>
<?php endif; ?>