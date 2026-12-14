<?php
$utilisateur = utilisateurCourant();
$preferencesLangue = $utilisateur
    ? preferencesUtilisateur((int) $utilisateur['id'])
    : ['language' => 'fr'];

$anglais = ($preferencesLangue['language'] ?? 'fr') === 'en';

$libelles = [
    'titre' => $anglais ? 'Dashboard' : 'Tableau de bord',
    'stock_bas' => $anglais ? 'Low-stock products' : 'Produits en stock bas',
    'stock_description' => $anglais
        ? 'The following products have 5 units or fewer:'
        : 'Les produits suivants ont un stock inférieur ou égal à 5 :',
    'voir_produit' => $anglais ? 'View product' : 'Voir le produit',
    'aucun_stock' => $anglais ? 'No products have low stock.' : 'Aucun produit en stock bas.',
    'attention' => $anglais ? 'Warning!' : 'Attention !',
    'commandes_retard' => $anglais ? 'overdue order(s).' : 'commande(s) en retard.',
    'voir_retard' => $anglais ? 'View overdue orders' : 'Voir les commandes en retard',
    'aucun_retard' => $anglais
        ? 'No overdue orders. Everything is up to date!'
        : 'Aucune commande en retard. Tout est à jour !',
    'periode' => $anglais ? 'Period' : 'Période',
    'afficher' => $anglais ? 'Display' : 'Afficher',
    'du' => $anglais ? 'from' : 'du',
    'au' => $anglais ? 'to' : 'au',
    'chiffres' => $anglais ? 'Key figures' : 'Chiffres clés',
    'commandes_jour' => $anglais ? 'orders today' : 'commande(s) du jour',
    'voir_liste' => $anglais ? 'view list' : 'voir la liste',
    'ca' => $anglais ? 'Revenue' : "Chiffre d'affaires",
    'commandes_confirmees' => $anglais ? 'confirmed order(s)' : 'commande(s) confirmée(s)',
    'commandes_attente' => $anglais ? 'pending order(s)' : 'commande(s) en attente',
    'explication_ca' => $anglais
        ? 'Revenue includes pending, in production, ready and delivered orders. Draft and cancelled orders are excluded.'
        : 'Le chiffre d’affaires compte les commandes « en attente », « en production », « prête » et « livrée » ; les brouillons et les commandes annulées sont exclus.',
    'ca_jour' => $anglais ? 'Daily revenue' : "Chiffre d'affaires par jour",
    'aucune_confirmee' => $anglais
        ? 'No confirmed orders during this period.'
        : 'Aucune commande confirmée sur cette période.',
    'voir_tableau' => $anglais ? 'View data as a table' : 'Voir les données sous forme de tableau',
    'jour' => $anglais ? 'Day' : 'Jour',
    'total' => $anglais ? 'Total' : 'Total',
    'commandes_tableau' => $anglais ? 'Confirmed orders' : 'Commandes confirmées',
    'revenu_tableau' => $anglais ? 'Revenue (Ar)' : "Chiffre d'affaires (Ar)",
    'revenu_graphique' => $anglais ? 'Revenue (Ar)' : "Chiffre d'affaires (Ar)",
    'ariary' => 'Ariary',
    'periode_jour' => $anglais ? 'Today' : "Aujourd'hui",
    'periode_7j' => $anglais ? 'Last 7 days' : '7 derniers jours',
    'periode_30j' => $anglais ? 'Last 30 days' : '30 derniers jours',
    'periode_mois' => $anglais ? 'This month' : 'Ce mois-ci',
];
?><h1><?= e($libelles['titre']) ?></h1>

<?php if ($stockBas > 0): ?>
    <section class="message message-attention" role="alert">
        <h2>⚠ <?= e($libelles['stock_bas']) ?> (<?= (int) $stockBas ?>)</h2>
        <p><?= e($libelles['stock_description']) ?></p>

        <ul>
            <?php foreach ($produitsStockBas as $p): ?>
                <li>
                    <strong><?= e($p['name']) ?></strong>
                    — Stock : <?= (int) $p['stock'] ?>
                    <a href="/produits/<?= (int) $p['id'] ?>"><?= e($libelles['voir_produit']) ?></a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php else: ?>
    <div class="message message-succes" role="status">
        ✓ <?= e($libelles['aucun_stock']) ?>
    </div>
<?php endif; ?>

<?php if ($enRetard > 0): ?>
    <div class="message message-attention" role="alert">
        <strong><?= e($libelles['attention']) ?></strong>
        <?= (int) $enRetard ?> <?= e($libelles['commandes_retard']) ?>
        <a href="/commandes?statut=en_retard"><?= e($libelles['voir_retard']) ?></a>
    </div>
<?php else: ?>
    <div class="message message-succes" role="status">
        <?= e($libelles['aucun_retard']) ?>
    </div>
<?php endif; ?>
<form method="get" action="/tableau-de-bord">
    <label><?= e($libelles['periode']) ?>
        <select name="periode" onchange="this.form.submit()">
            <?php foreach (PERIODES as $code => $libelle): $libelle = $libelles['periode_' . $code]; ?>
                <option value="<?= e($code) ?>" <?= $periode === $code ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button type="submit"><?= e($libelles['afficher']) ?></button>
    <span><?= e($libelles['du']) ?> <?= e(dateFr($du)) ?> <?= e($libelles['au']) ?> <?= e(dateFr($au)) ?></span>
</form>

<h2><?= e($libelles['chiffres']) ?></h2>
<ul>
    <li>
        <strong><?= (int) $duJour ?></strong> <?= e($libelles['commandes_jour']) ?>
        (<a href="/commandes?du=<?= e($aujourdhui) ?>&amp;au=<?= e($aujourdhui) ?>"><?= e($libelles['voir_liste']) ?></a>)
    </li>
    <li>
        <?= e($libelles['ca']) ?> : <strong><?= ar($caTotal) ?> Ar</strong>
        <?= $anglais ? 'across' : 'sur' ?> <?= (int) $nbConfirmees ?> <?= e($libelles['commandes_confirmees']) ?>
        (<a href="/commandes?statut=confirmees&amp;du=<?= e($du) ?>&amp;au=<?= e($au) ?>"><?= e($libelles['voir_liste']) ?></a>)
    </li>
    <li>
        <strong><?= (int) $enAttente ?></strong> <?= e($libelles['commandes_attente']) ?>
        (<a href="/commandes?statut=en_attente"><?= e($libelles['voir_liste']) ?></a>)
    </li>
</ul>
<p>
    Le chiffre d'affaires compte les commandes « en attente », « en production », « prête » et « livrée » ;
    les brouillons et les commandes annulées sont exclus.
</p>

<h2><?= e($libelles['ca_jour']) ?></h2>
<?php if ($nbConfirmees === 0): ?>
    <p><?= e($libelles['aucune_confirmee']) ?></p>
<?php else: ?>
    <div style="max-width: 720px">
        <canvas id="graphique" role="img"
                aria-label="Diagramme en barres du chiffre d'affaires par jour, du <?= e(dateFr($du)) ?> au <?= e(dateFr($au)) ?>. Les données sont aussi dans le tableau ci-dessous."></canvas>
    </div>
<?php endif; ?>

<details>
    <summary><?= e($libelles['voir_tableau']) ?></summary>
    <table>
        <thead>
            <tr><th><?= e($libelles['jour']) ?></th><th><?= e($libelles['commandes_tableau']) ?></th><th><?= e($libelles['revenu_tableau']) ?></th></tr>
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
                label: <?= json_encode($libelles['revenu_graphique']) ?>,
                data: donnees.valeurs,
                backgroundColor: '#00AEEF',
                borderColor: '#1A1A1A',
                borderWidth: 1
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, title: { display: true, text: <?= json_encode($libelles['ariary']) ?> } },
                x: { title: { display: true, text: <?= json_encode($libelles['jour']) ?> } }
            }
        }
    });
})();
</script>
<?php endif; ?>
