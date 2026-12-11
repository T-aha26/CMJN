<?= filAriane(['Commandes' => urlListe('commandes'), 'Commande n° ' . (int) $commande['id'] => null]) ?>
<h1>Commande n° <?= (int) $commande['id'] ?></h1>

<dl>
    <dt>Client</dt>
    <dd><a href="/clients/<?= (int) $commande['customer_id'] ?>"><?= e($commande['customer_name']) ?></a></dd>
    <dt>Statut</dt>
    <dd><?= e(libelleStatut($commande['status'])) ?></dd>
    <dt>Échéance</dt>
    <dd>
        <?= e(dateFr($commande['due_date'])) ?>
        <?php if (estEnRetard($commande)): ?><strong>(En retard)</strong><?php endif; ?>
    </dd>
    <dt>Saisie par</dt>
    <dd><?= e($commande['user_name']) ?></dd>
    <dt>Note</dt>
    <dd><?= e($commande['note']) ?: '—' ?></dd>
</dl>

<h2>Lignes</h2>
<table>
    <thead>
        <tr><th>Produit</th><th>Quantité</th><th>Prix unitaire (Ar)</th><th>Total ligne (Ar)</th><th>Option</th></tr>
    </thead>
    <tbody>
    <?php foreach ($lignes as $l): ?>
        <tr>
            <td><?= e($l['product_name']) ?></td>
            <td><?= e(formaterQuantite($l['quantity'])) ?> <?= e(UNITES_PRODUIT[$l['unit']] ?? $l['unit']) ?></td>
            <td><?= ar((int) $l['unit_price']) ?></td>
            <td><?= ar((int) $l['line_total']) ?></td>
            <td><?= e($l['option_note']) ?: '—' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr><th colspan="3">Total</th><th><?= ar((int) $commande['total']) ?> Ar</th><th></th></tr>
    </tfoot>
</table>

<h2>Historique des statuts</h2>

<?php if (empty($historique)): ?>
    <p>Aucun changement de statut enregistré pour cette commande.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>Date et heure</th>
                <th>Ancien statut</th>
                <th>Nouveau statut</th>
                <th>Utilisateur</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($historique as $h): ?>
                <tr>
                    <td><?= e(dateFr($h['created_at'])) ?></td>
                    <td>
                        <?= $h['ancien_statut'] !== null
                            ? e(libelleStatut($h['ancien_statut']))
                            : 'Création' ?>
                    </td>
                    <td><?= e(libelleStatut($h['nouveau_statut'])) ?></td>
                    <td><?= e($h['utilisateur_nom'] ?? 'Utilisateur supprimé') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<h2>Actions</h2>
<p>
    <?php if ($modifiable): ?>
        <a href="/commandes/<?= (int) $commande['id'] ?>/modifier">Modifier</a> |
    <?php endif; ?>
        <?php if (aRole('gestionnaire', 'admin') && in_array($commande['status'], STATUTS_SUPPRIMABLES, true)): ?>
        <a href="/commandes/<?= (int) $commande['id'] ?>/supprimer">Supprimer</a> |
    <?php endif; ?>
   <a href="<?= e(urlListe('commandes')) ?>">Retour à la liste</a>
</p>

<?php if ($suivant): ?>
    <form method="post" action="/commandes/<?= (int) $commande['id'] ?>/statut">
        <input type="hidden" name="status" value="<?= e($suivant) ?>">
        <button type="submit">Passer au statut « <?= e(libelleStatut($suivant)) ?> »</button>
    </form>
<?php endif; ?>

<?php if ($annulable && aRole('gestionnaire', 'admin')): ?>
    <form method="post" action="/commandes/<?= (int) $commande['id'] ?>/annuler"
          onsubmit="return confirm('Annuler cette commande ?');">
        <button type="submit">Annuler la commande</button>
    </form>
<?php endif; ?>