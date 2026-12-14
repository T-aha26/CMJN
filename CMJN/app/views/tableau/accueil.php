<h1>Tableau de bord</h1>

<?php if ($stockBas > 0): ?>
    <section class="message message-attention" role="alert">
        <h2>⚠ Produits en stock bas (<?= (int) $stockBas ?>)</h2>
        <p>Les produits suivants ont un stock inférieur ou égal à 5 :</p>

        <ul>
            <?php foreach ($produitsStockBas as $p): ?>
                <li>
                    <strong><?= e($p['name']) ?></strong>
                    — Stock : <?= (int) $p['stock'] ?>
                    <a href="/produits/<?= (int) $p['id'] ?>">Voir le produit</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php else: ?>
    <div class="message message-succes" role="status">
        ✓ Aucun produit en stock bas.
    </div>
<?php endif; ?>

<?php if ($enRetard > 0): ?>
    <div class="message message-attention" role="alert">
        <strong>Attention !</strong>
        <?= (int) $enRetard ?> commande(s) en retard.
        <a href="/commandes?statut=en_retard">Voir les commandes en retard</a>
    </div>
<?php else: ?>
    <div class="message message-succes" role="status">
        Aucune commande en retard. Tout est à jour !
    </div>
<?php endif; ?>
<form method="get" action="/tableau-de-bord">
    <label>Période
        <select name="periode" onchange="this.form.submit()">
            <?php foreach (PERIODES as $code => $libelle): ?>
                <option value="<?= e($code) ?>" <?= $periode === $code ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit">Afficher</button>
    <span>du <?= e(dateFr($du)) ?> au <?= e(dateFr($au)) ?></span>
</form>

<h2>Chiffres clés</h2>
<ul>
    <li>
        <strong><?= (int) $duJour ?></strong> commande(s) du jour
        (<a href="/commandes?du=<?= e($aujourdhui) ?>&amp;au=<?= e($aujourdhui) ?>">voir la liste</a>)
    </li>
    <li>
        Chiffre d'affaires : <strong><?= ar($caTotal) ?> Ar</strong>
        sur <?= (int) $nbConfirmees ?> commande(s) confirmée(s)
        (<a href="/commandes?statut=confirmees&amp;du=<?= e($du) ?>&amp;au=<?= e($au) ?>">voir la liste</a>)
    </li>
    <li>
        <strong><?= (int) $enAttente ?></strong> commande(s) en attente
        (<a href="/commandes?statut=en_attente">voir la liste</a>)
    </li>
</ul>
<p>
    Le chiffre d'affaires compte les commandes « en attente », « en production », « prête » et « livrée » ;
    les brouillons et les commandes annulées sont exclus.
</p>

<h2>Chiffre d'affaires par jour</h2>
<?php if ($nbConfirmees === 0): ?>
    <p>Aucune commande confirmée sur cette période.</p>
<?php else: ?>
    <div style="max-width: 720px">
        <canvas id="graphique" role="img"
                aria-label="Diagramme en barres du chiffre d'affaires par jour, du <?= e(dateFr($du)) ?> au <?= e(dateFr($au)) ?>. Les données sont aussi dans le tableau ci-dessous."></canvas>
    </div>
<?php endif; ?>

<details>
    <summary>Voir les données sous forme de tableau</summary>
    <table>
        <thead>
            <tr><th>Jour</th><th>Commandes confirmées</th><th>Chiffre d'affaires (Ar)</th></tr>
        </thead>
        <tbody>
        <?php foreach ($serie as $l): ?>
            <tr>
                <td><?= e(dateFr($l['jour'])) ?></td>
                <td><?= (int) $l['nb'] ?></td>
                <td><?= ar($l['ca']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><th>Total</th><th><?= (int) $nbConfirmees ?></th><th><?= ar($caTotal) ?></th></tr>
        </tfoot>
    </table>
</details>

<?php if ($nbConfirmees > 0): ?>
<script type="application/json" id="donnees-graphique"><?= json_encode([
    'labels'  => array_map(fn($l) => dateFr($l['jour']), $serie),
    'valeurs' => array_column($serie, 'ca'),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.js"></script>
<script>
// Si la bibliothèque ne se charge pas (hors ligne), le tableau de données reste disponible
(function () {
    if (typeof Chart === 'undefined') { return; }
    var donnees = JSON.parse(document.getElementById('donnees-graphique').textContent);
    new Chart(document.getElementById('graphique'), {
        type: 'bar',
        data: {
            labels: donnees.labels,
            datasets: [{
                label: "Chiffre d'affaires (Ar)",
                data: donnees.valeurs,
                backgroundColor: '#00AEEF',
                borderColor: '#1A1A1A',
                borderWidth: 1
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, title: { display: true, text: 'Ariary' } },
                x: { title: { display: true, text: 'Jour' } }
            }
        }
    });
})();
</script>
<?php endif; ?>