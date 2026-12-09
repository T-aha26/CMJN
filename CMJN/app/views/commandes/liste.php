<h1>Commandes</h1>

<p><a href="/commandes/nouveau">Nouvelle commande</a></p>

<form method="get" action="/commandes" role="search">
    <input type="hidden" name="tri" value="<?= e($tri) ?>">
    <input type="hidden" name="sens" value="<?= e($sens) ?>">
    <label>Recherche
        <input type="search" id="recherche" name="q" value="<?= e($q) ?>" maxlength="100" placeholder="Client ou n° de commande">
    </label>
    <label>Statut
        <select name="statut" onchange="this.form.submit()">
            <option value="">Tous</option>
                        <option value="confirmees" <?= $statut === 'confirmees' ? 'selected' : '' ?>>Confirmées (hors brouillon et annulées)</option>
            <?php foreach (STATUTS_COMMANDE as $code => $libelle): ?>
                <option value="<?= e($code) ?>" <?= $statut === $code ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Catégorie
        <select name="categorie" onchange="this.form.submit()">
            <option value="">Toutes</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Du
    <input type="date" name="du" value="<?= e($du) ?>">
    </label>
    <label>Au
    <input type="date" name="au" value="<?= e($au) ?>">
    </label>
    <button type="submit">Rechercher</button>
    <?php if ($q !== '' || $statut !== '' || $cat > 0 || $du !== '' || $au !== ''): ?>
        <a href="/commandes">Réinitialiser</a>
    <?php endif; ?>
</form>

<?php
// Paramètres à conserver dans les liens de tri et de pagination
$suite = '&amp;q=' . urlencode($q) . '&amp;statut=' . urlencode($statut) . '&amp;categorie=' . ($cat > 0 ? $cat : '')
       . '&amp;du=' . urlencode($du) . '&amp;au=' . urlencode($au);

// Génère un en-tête de colonne cliquable : un clic trie, un second clic inverse le sens
$enTete = function (string $cle, string $libelle) use ($tri, $sens, $suite): string {
    $actif   = ($tri === $cle);
    $suivant = ($actif && $sens === 'asc') ? 'desc' : 'asc';
    $fleche  = $actif ? ($sens === 'asc' ? ' ▲' : ' ▼') : '';
    $aria    = $actif ? ($sens === 'asc' ? 'ascending' : 'descending') : 'none';
    return '<th aria-sort="' . $aria . '"><a href="/commandes?tri=' . $cle . '&amp;sens=' . $suivant . $suite . '">'
         . e($libelle) . $fleche . '</a></th>';
};
?>

<?php if (empty($commandes)): ?>

    <?php if ($q !== '' || $statut !== '' || $cat > 0): ?>

        <p>
            Aucun résultat ne correspond à votre recherche
            ou aux filtres sélectionnés.
        </p>

        <p>
            <a href="/commandes">Réinitialiser les filtres</a>
        </p>

    <?php else: ?>

        <p>Aucune commande pour le moment.</p>

        <p>
            <a href="/commandes/nouveau">Créer la première commande</a>
        </p>
            <p>
        <strong><?= (int) $resume['nb'] ?></strong> commande(s) · total :
        <strong><?= ar((int) $resume['somme']) ?> Ar</strong> (toutes pages)
        </p>

    <?php endif; ?>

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
            <a href="/commandes?page=<?= $page - 1 ?>&amp;tri=<?= e($tri) ?>&amp;sens=<?= e($sens) ?><?= $suite ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= $page ?> / <?= $pages ?></span>
        <?php if ($page < $pages): ?>
            <a href="/commandes?page=<?= $page + 1 ?>&amp;tri=<?= e($tri) ?>&amp;sens=<?= e($sens) ?><?= $suite ?>">Suivant</a>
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