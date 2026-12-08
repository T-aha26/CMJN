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
    | <a href="/clients">Retour à la liste</a>
</p>

<h2>Commandes</h2>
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
                <td><?= (int) $c['id'] ?></td>
                <td><?= e($c['status']) ?></td>
                <td><?= e($c['due_date']) ?></td>
                <td><?= (int) $c['total'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>