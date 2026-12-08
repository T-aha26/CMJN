<h1>Commandes</h1>

<p><a href="/commandes/nouveau">Nouvelle commande</a></p>
<form method="get" action="/commandes" role="search">
    <input type="hidden" name="tri" value="<?= e($tri) ?>">
    <input type="hidden" name="sens" value="<?= e($sens) ?>">
    <label>Recherche
        <input type="search" id="recherche" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Client ou n° de commande">
    </label>
    <button type="submit">Rechercher</button>
    <?php if ($q !== ''): ?><a href="/commandes">Réinitialiser</a><?php endif; ?>
</form>

<?php
// Génère un en-tête de colonne cliquable : un clic trie, un second clic inverse le sens
$enTete = function (string $cle, string $libelle) use ($tri, $sens, $q): string {
    $actif   = ($tri === $cle);
    $suivant = ($actif && $sens === 'asc') ? 'desc' : 'asc';
    $fleche  = $actif ? ($sens === 'asc' ? ' ▲' : ' ▼') : '';
    $aria    = $actif ? ($sens === 'asc' ? 'ascending' : 'descending') : 'none';
    return '<th aria-sort="' . $aria . '"><a href="/commandes?tri=' . $cle . '&amp;sens=' . $suivant . '&amp;q=' . urlencode($q) . '">'
         . e($libelle) . $fleche . '</a></th>';
};
?>

<?php if (empty($commandes)): ?>
    <p>Aucune commande pour le moment. <a href="/commandes/nouveau">Créer la première</a></p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <?= $enTete('numero', 'N°') ?>
                <?= $enTete('client', 'Client') ?>
                <?= $enTete('echeance', 'Échéance') ?>
                <?= $enTete('statut', 'Statut') ?>
                <?= $enTete('total', 'Total (Ar)') ?>
                <?php if ($voitTout): ?><th>Saisie par</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($commandes as $c): ?>
            <tr>
                <td><a href="/commandes/<?= (int) $c['id'] ?>">N° <?= (int) $c['id'] ?></a></td>
                <td><?= e($c['customer_name']) ?></td>
                <td>
                    <?= e(dateFr($c['due_date'])) ?>
                    <?php if (estEnRetard($c)): ?><strong>(En retard)</strong><?php endif; ?>
                </td>
                <td><?= e(libelleStatut($c['status'])) ?></td>
                <td><?= ar((int) $c['total']) ?></td>
                <?php if ($voitTout): ?><td><?= e($c['user_name']) ?></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <nav>
        <?php if ($page > 1): ?>
            <a href="/commandes?page=<?= $page - 1 ?>&amp;tri=<?= e($tri) ?>&amp;sens=<?= e($sens) ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= $page ?> / <?= $pages ?></span>
        <?php if ($page < $pages): ?>
            <a href="/commandes?page=<?= $page + 1 ?>&amp;tri=<?= e($tri) ?>&amp;sens=<?= e($sens) ?>">Suivant</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<script>
(function () {
    var champ = document.getElementById('recherche');
    var minuteur;
    if (champ.value !== '') {
        champ.focus();
        champ.setSelectionRange(champ.value.length, champ.value.length);
    }
    champ.addEventListener('input', function () {
        clearTimeout(minuteur);
        minuteur = setTimeout(function () { champ.form.submit(); }, 400);
    });
})();
</script>