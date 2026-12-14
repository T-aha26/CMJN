<?php

const PERIODES = [
    'jour' => "Aujourd'hui",
    '7j'   => '7 derniers jours',
    '30j'  => '30 derniers jours',
    'mois' => 'Ce mois-ci',
];

$connecteTab = exigerConnexion();

// Premier et dernier jour (AAAA-MM-JJ, heure locale) d'une période choisie
function joursPeriode(string $periode): array
{
    $aujourdhui = new DateTime('today');
    $debut = clone $aujourdhui;
    if ($periode === '7j') {
        $debut->modify('-6 days');
    } elseif ($periode === '30j') {
        $debut->modify('-29 days');
    } elseif ($periode === 'mois') {
        $debut->modify('first day of this month');
    }
    return [$debut->format('Y-m-d'), $aujourdhui->format('Y-m-d')];
}

Flight::route('GET /tableau-de-bord', function () {
    $choix   = Flight::request()->query['periode'] ?? '30j';
    $periode = (is_string($choix) && isset(PERIODES[$choix])) ? $choix : '30j';
    [$du, $au] = joursPeriode($periode);
    $aujourdhui = date('Y-m-d');

    $db = Flight::db();
    [$portee, $params] = portee();   // même règle de visibilité que la liste des commandes

    // 1. Commandes du jour (créées aujourd'hui, tous statuts)
    [$debutJour, $finJour] = bornesPeriode($aujourdhui, $aujourdhui);
    $stmt = $db->prepare("SELECT COUNT(*) FROM commandes o WHERE $portee AND o.created_at >= :debut AND o.created_at < :fin");
    $stmt->execute($params + [':debut' => $debutJour, ':fin' => $finJour]);
    $duJour = (int) $stmt->fetchColumn();

    // 2. Commandes en attente (état actuel, quelle que soit la période)
    $stmt = $db->prepare("SELECT COUNT(*) FROM commandes o WHERE $portee AND o.status = 'en_attente'");
    $stmt->execute($params);
    $enAttente = (int) $stmt->fetchColumn();
    // 3. Commandes en retard (échéance dépassée, non livrées et non annulées)
    $stmt = $db->prepare(
    "SELECT COUNT(*)
     FROM commandes o
     WHERE $portee
       AND o.due_date IS NOT NULL
       AND o.due_date < :aujourdhui
       AND o.status NOT IN ('livree', 'annulee')"
        );
    $stmt->execute($params + [':aujourdhui' => $aujourdhui]);
    $enRetard = (int) $stmt->fetchColumn();
    
   // Produits dont le stock est inférieur ou égal à 5
$stmt = $db->query(
    "SELECT id, name, stock
     FROM produits
     WHERE deleted_at IS NULL
       AND is_active = 1
       AND stock <= 5
     ORDER BY stock ASC, name ASC"
);

$produitsStockBas = $stmt->fetchAll();
$stockBas = count($produitsStockBas);
    // 3. Chiffre d'affaires par jour sur la période (commandes confirmées uniquement)
    $debut = bornesPeriode($du, $du)[0];
    $fin   = bornesPeriode($au, $au)[1];
    $decalage = sprintf('%+d seconds', (new DateTime('now'))->getOffset());   // UTC vers heure locale

    $stmt = $db->prepare(
        "SELECT date(o.created_at, :decalage) AS jour, COUNT(*) AS nb, COALESCE(SUM(o.total), 0) AS ca
         FROM commandes o
         WHERE $portee
           AND o.status IN ('" . implode("','", STATUTS_CONFIRMES) . "')
           AND o.created_at >= :debut AND o.created_at < :fin
         GROUP BY jour
         ORDER BY jour"
    );
    $stmt->execute($params + [':decalage' => $decalage, ':debut' => $debut, ':fin' => $fin]);
    $parJour = [];
    foreach ($stmt->fetchAll() as $ligne) {
        $parJour[$ligne['jour']] = $ligne;
    }

    // On remplit les jours sans commande (valeur 0) pour que l'axe du graphique soit continu
    $serie = [];
    $caTotal = 0;
    $nbConfirmees = 0;
    for ($d = new DateTime($du); $d->format('Y-m-d') <= $au; $d->modify('+1 day')) {
        $cle = $d->format('Y-m-d');
        $ca  = (int) ($parJour[$cle]['ca'] ?? 0);
        $nb  = (int) ($parJour[$cle]['nb'] ?? 0);
        $serie[] = ['jour' => $cle, 'ca' => $ca, 'nb' => $nb];
        $caTotal += $ca;
        $nbConfirmees += $nb;
    }

    Flight::render('tableau/accueil', [
        'periode'      => $periode,
        'du'           => $du,
        'au'           => $au,
        'aujourdhui'   => $aujourdhui,
        'duJour'       => $duJour,
        'enAttente'    => $enAttente,
        'enRetard'     => $enRetard,
        'stockBas' => $stockBas,
        'produitsStockBas' => $produitsStockBas,
        'caTotal'      => $caTotal,
        'nbConfirmees' => $nbConfirmees,
        'serie'        => $serie,
    ], 'content');
    Flight::render('layout', ['title' => 'Tableau de bord']);
})->addMiddleware($connecteTab);