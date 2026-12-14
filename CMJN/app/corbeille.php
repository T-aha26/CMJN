<?php

// Éléments qui peuvent être supprimés logiquement puis définitivement.
// Le type reçu dans l'adresse n'est JAMAIS mis dans le SQL tel quel : il doit être une clé de cette liste.
const ELEMENTS_CORBEILLE = [
    'clients'   => ['libelle' => 'Clients',   'nom' => 'name'],
    'produits'  => ['libelle' => 'Produits',  'nom' => 'name'],
    'commandes' => ['libelle' => 'Commandes', 'nom' => null],
];

$admin = exigerRole('admin');

// ---------- Fonctions utilitaires ----------

// Colonne qui sert de nom affiché (les commandes n'ont pas de nom : on affiche « Commande n° X »)
function expressionNom(string $type): string
{
    $colonne = ELEMENTS_CORBEILLE[$type]['nom'];
    return $colonne ?? "'Commande n° ' || id";
}

function typeCorbeille(string $type): string
{
    if (!isset(ELEMENTS_CORBEILLE[$type])) {
        page404();
    }
    return $type;
}

function elementsSupprimes(string $type): array
{
    $nom = expressionNom($type);
    return Flight::db()->query(
        "SELECT id, $nom AS nom, deleted_at FROM $type WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC"
    )->fetchAll();
}

function trouverSupprime(string $type, int $id): ?array
{
    $nom  = expressionNom($type);
    $stmt = Flight::db()->prepare("SELECT id, $nom AS nom FROM $type WHERE id = :id AND deleted_at IS NOT NULL");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

// Données liées qui empêchent la suppression définitive (comptées même si elles sont dans la corbeille)
function liensBloquants(string $type, int $id): int
{
    $requetes = [
        'clients'  => 'SELECT COUNT(*) FROM commandes WHERE customer_id = :id',
        'produits' => 'SELECT COUNT(*) FROM lignes_commande WHERE product_id = :id',
    ];
    if (!isset($requetes[$type])) {
        return 0;   // une commande : ses lignes partent avec elle (ON DELETE CASCADE)
    }
    $stmt = Flight::db()->prepare($requetes[$type]);
    $stmt->execute([':id' => $id]);
    return (int) $stmt->fetchColumn();
}

function messageBlocage(string $type, int $n): string
{
    return $type === 'clients'
        ? "Suppression définitive impossible : $n commande(s) (même supprimées) sont liées à ce client. Supprimez-les définitivement d'abord."
        : "Suppression définitive impossible : $n ligne(s) de commande utilisent ce produit.";
}

// ---------- Corbeille : administrateur uniquement ----------

Flight::route('GET /corbeille', function () {
    $groupes = [];
    foreach (ELEMENTS_CORBEILLE as $type => $infos) {
        $groupes[$type] = ['libelle' => $infos['libelle'], 'elements' => elementsSupprimes($type)];
    }
    Flight::render('corbeille/liste', ['groupes' => $groupes], 'content');
    Flight::render('layout', ['title' => 'Corbeille']);
})->addMiddleware($admin);

Flight::route('POST /corbeille/@type:[a-z]+/@id:[0-9]+/restaurer', function (string $type, string $id) {
    $type = typeCorbeille($type);
    if (!trouverSupprime($type, (int) $id)) {
        page404();
        return;
    }
    $stmt = Flight::db()->prepare("UPDATE $type SET deleted_at = NULL WHERE id = :id");
    $stmt->execute([':id' => (int) $id]);

    if ($stmt->rowCount() > 0) {
        journaliserAction('restauration', $type, (int) $id);
    }

    $_SESSION['flash'] = 'Élément restauré.';
    Flight::redirect('/corbeille');
})->addMiddleware($admin);

Flight::route('GET /corbeille/@type:[a-z]+/@id:[0-9]+/purger', function (string $type, string $id) {
    $type    = typeCorbeille($type);
    $element = trouverSupprime($type, (int) $id);
    if (!$element) {
        page404();
        return;
    }
    Flight::render('corbeille/purger', [
        'type'     => $type,
        'element'  => $element,
        'blocages' => liensBloquants($type, (int) $id),
    ], 'content');
    Flight::render('layout', ['title' => 'Suppression définitive']);
})->addMiddleware($admin);

Flight::route('POST /corbeille/@type:[a-z]+/@id:[0-9]+/purger', function (string $type, string $id) {
    $type = typeCorbeille($type);
    if (!trouverSupprime($type, (int) $id)) {
        page404();
        return;
    }

    $n = liensBloquants($type, (int) $id);
    if ($n > 0) {
        $_SESSION['flash_erreur'] = messageBlocage($type, $n);
        Flight::redirect('/corbeille');
        return;
    }

    try {
       $stmt = Flight::db()->prepare("DELETE FROM $type WHERE id = :id AND deleted_at IS NOT NULL");
        $stmt->execute([':id' => (int) $id]);

        if ($stmt->rowCount() > 0) {
    journaliserAction('suppression_definitive', $type, (int) $id);
        }
    } catch (PDOException $e) {
        // Filet de sécurité : la clé étrangère (RESTRICT) refuse si un lien nous avait échappé
        if (($e->errorInfo[1] ?? 0) !== 19) {
            throw $e;
        }
        $_SESSION['flash'] = 'Suppression définitive impossible : des données liées existent.';
        Flight::redirect('/corbeille');
        return;
    }

    $_SESSION['flash'] = 'Élément supprimé définitivement.';
    Flight::redirect('/corbeille');
})->addMiddleware($admin);