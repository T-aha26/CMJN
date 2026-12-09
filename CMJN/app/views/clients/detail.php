<?= filAriane(['Clients' => urlListe('clients'), $client['name'] => null]) ?>
<h1><?= e($client['name']) ?></h1>

<dl>
    <dt>Type</dt>       <dd><?= e($client['type']) ?></dd>
    <dt>Téléphone</dt>  <dd><?= e($client['phone']) ?: '—' ?></dd>
    <dt>E-mail</dt>     <dd><?= e($client['email']) ?: '—' ?></dd>
    <dt>Adresse</dt>    <dd><?= e($client['address']) ?: '—' ?></dd>
</dl>

<p>
    <a href="/clients/<?= (int) $client['id'] ?>/modifier">Modifier</a>
    <?php if (aRole('gestionnaire', 'admin')): ?>
        | <a href="/clients/<?= (int) $client['id'] ?>/supprimer">Supprimer</a>
    <?php endif; ?>
    | <a href="<?= e(urlListe('clients')) ?>">Retour à la liste</a>
</p>

<h2>Commandes</h2>
<p><a href="/commandes/nouveau?client=<?= (int) $client['id'] ?>">Nouvelle commande pour ce client</a></p>
<?php if (empty($commandes)): ?>
    <p>Aucune commande pour ce client.</p>
<?php else: ?>
    <table>
        <thead>
            <tr><th>N°</th><th>Statut</th><th>Échéance</th><th>Total (Ar)</th></tr>
        </thead>
        <tbody>
        <?php foreach ($commandes as $c): ?>
            <tr>
                <td><a href="/commandes/<?= (int) $c['id'] ?>">N° <?= (int) $c['id'] ?></a></td>
                <td><?= e(libelleStatut($c['status'])) ?></td>
                <td><?= e(dateFr($c['due_date'])) ?></td>
                <td><?= ar((int) $c['total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>