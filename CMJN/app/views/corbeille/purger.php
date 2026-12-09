<?= filAriane(['Corbeille' => '/corbeille', 'Suppression définitive' => null]) ?>
<h1>Suppression définitive</h1>

<p>Élément : <strong><?= e($element['nom']) ?></strong></p>

<?php if ($blocages > 0): ?>
    <p role="alert">
        <strong>Suppression impossible :</strong>
        <?= (int) $blocages ?> donnée(s) liée(s) (commandes ou lignes, même supprimées) en dépendent.
        Supprimez-les définitivement d'abord.
    </p>
    <p><a href="/corbeille">Retour à la corbeille</a></p>
<?php else: ?>
    <p role="alert"><strong>Attention :</strong> cette action est irréversible. L'élément sera effacé de la base.</p>
    <form method="post" action="/corbeille/<?= e($type) ?>/<?= (int) $element['id'] ?>/purger">
        <button type="submit">Oui, supprimer définitivement</button>
        <a href="/corbeille">Annuler</a>
    </form>
<?php endif; ?>