<?php

const TYPES_CLIENT = ['particulier', 'etudiant', 'entreprise'];

$connecte     = exigerConnexion();
$gestionnaire = exigerRole('gestionnaire', 'admin');

// ---------- Fonctions utilitaires ----------

function trouverClient(int $id): ?array
{
    $stmt = Flight::db()->prepare('SELECT * FROM clients WHERE id = :id AND deleted_at IS NULL');
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

// Nettoie et valide les données du formulaire (validation côté serveur)
function validerClient(array $in): array
{
    $data = [
        'name'    => trim((string) ($in['name'] ?? '')),
        'type'    => (string) ($in['type'] ?? ''),
        'phone'   => trim((string) ($in['phone'] ?? '')),
        'email'   => trim((string) ($in['email'] ?? '')),
        'address' => trim((string) ($in['address'] ?? '')),
    ];

    $erreurs = [];
    if ($data['name'] === '' || mb_strlen($data['name']) > 100) {
        $erreurs['name'] = 'Le nom est obligatoire (100 caractères maximum).';
    }
    if (!in_array($data['type'], TYPES_CLIENT, true)) {
        $erreurs['type'] = 'Le type de client est invalide.';
    }
    if ($data['email'] !== '' && (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 150)) {
        $erreurs['email'] = "L'adresse e-mail est invalide.";
    }
    if ($data['phone'] !== '' && !preg_match('/^[0-9 +().-]{6,20}$/', $data['phone'])) {
        $erreurs['phone'] = 'Le numéro de téléphone est invalide.';
    }
    if (mb_strlen($data['address']) > 200) {
        $erreurs['address'] = "L'adresse est limitée à 200 caractères.";
    }
    return [$data, $erreurs];
}

// Prépare les paramètres SQL (une valeur vide devient NULL)
function donneesSql(array $d): array
{
    return [
        ':name'    => $d['name'],
        ':type'    => $d['type'],
        ':phone'   => $d['phone'] !== '' ? $d['phone'] : null,
        ':email'   => $d['email'] !== '' ? $d['email'] : null,
        ':address' => $d['address'] !== '' ? $d['address'] : null,
    ];
}

// Nombre de commandes « en cours » du client (ni livrées, ni annulées, ni supprimées)
function commandesActivesClient(int $id): int
{
    $stmt = Flight::db()->prepare(
        "SELECT COUNT(*) FROM commandes
         WHERE customer_id = :id AND deleted_at IS NULL AND status NOT IN ('livree', 'annulee')"
    );
    $stmt->execute([':id' => $id]);
    return (int) $stmt->fetchColumn();
}

function pageFormulaire(string $titre, string $action, array $client, array $erreurs): void
{
    Flight::render('clients/formulaire', [
        'titre'   => $titre,
        'action'  => $action,
        'client'  => $client,
        'erreurs' => $erreurs,
    ], 'content');
    Flight::render('layout', ['title' => $titre]);
}

// ---------- Liste (fonctions 1 et 2) ----------

Flight::route('GET /clients', function () {
    memoriserListe('clients');
    $parPage = 10; // 3 pour tester avec 4 clients, passez à 10 ensuite
    $db = Flight::db();

    $total = (int) $db->query('SELECT COUNT(*) FROM clients WHERE deleted_at IS NULL')->fetchColumn();
    $pages = max(1, (int) ceil($total / $parPage));
    $page  = (int) (Flight::request()->query['page'] ?? 1);
    $page  = min(max(1, $page), $pages);

    $stmt = $db->prepare(
        'SELECT id, name, type, phone, email
         FROM clients
         WHERE deleted_at IS NULL
         ORDER BY name
         LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':limit', $parPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', ($page - 1) * $parPage, PDO::PARAM_INT);
    $stmt->execute();

    Flight::render('clients/liste', [
        'clients' => $stmt->fetchAll(),
        'page'    => $page,
        'pages'   => $pages,
    ], 'content');
    Flight::render('layout', ['title' => 'Clients']);
})->addMiddleware($connecte);

// ---------- Création (fonction 5) ----------

Flight::route('GET /clients/nouveau', function () {
    $vide = ['name' => '', 'type' => 'particulier', 'phone' => '', 'email' => '', 'address' => ''];
    pageFormulaire('Nouveau client', '/clients', $vide, []);
})->addMiddleware($connecte);

Flight::route('POST /clients', function () {
    [$data, $erreurs] = validerClient(Flight::request()->data->getData());

    if ($erreurs) {
        pageFormulaire('Nouveau client', '/clients', $data, $erreurs);
        return;
    }

    $stmt = Flight::db()->prepare(
        'INSERT INTO clients (name, type, phone, email, address)
         VALUES (:name, :type, :phone, :email, :address)'
    );
    $stmt->execute(donneesSql($data));
    $id = (int) Flight::db()->lastInsertId();

    $_SESSION['flash'] = 'Client créé avec succès.';
    Flight::redirect('/clients/' . $id);   // Post/Redirect/Get : évite le double envoi
})->addMiddleware($connecte);

// ---------- Détail (fonctions 3 et 4) ----------

Flight::route('GET /clients/@id:[0-9]+', function (string $id) {
    $client = trouverClient((int) $id);
    if (!$client) {
        page404();
        return;
    }
         // Un utilisateur ne voit que ses propres commandes de ce client
    $voitTout = aRole('gestionnaire', 'admin');
    $sql = 'SELECT id, status, due_date, total
            FROM commandes
            WHERE customer_id = :id AND deleted_at IS NULL'
         . ($voitTout ? '' : ' AND user_id = :uid')
         . ' ORDER BY created_at DESC';
    $params = [':id' => $client['id']];
    if (!$voitTout) {
        $params[':uid'] = (int) utilisateurCourant()['id'];
    }
    $stmt = Flight::db()->prepare($sql);
    $stmt->execute($params);
    // Une seule requête pour toutes les commandes du client (pas de N+1)
    // $stmt = Flight::db()->prepare(
    //     'SELECT id, status, due_date, total
    //      FROM commandes
    //      WHERE customer_id = :id AND deleted_at IS NULL
    //      ORDER BY created_at DESC'
    // );
    // $stmt->execute([':id' => $client['id']]);

    Flight::render('clients/detail', [
        'client'    => $client,
        'commandes' => $stmt->fetchAll(),
    ], 'content');
    Flight::render('layout', ['title' => $client['name']]);
})->addMiddleware($connecte);

// ---------- Modification (fonction 6) ----------

Flight::route('GET /clients/@id:[0-9]+/modifier', function (string $id) {
    $client = trouverClient((int) $id);
    if (!$client) {
        page404();
        return;
    }
    pageFormulaire('Modifier le client', "/clients/$id/modifier", $client, []);
})->addMiddleware($connecte);

Flight::route('POST /clients/@id:[0-9]+/modifier', function (string $id) {
    if (!trouverClient((int) $id)) {
        page404();
        return;
    }

    [$data, $erreurs] = validerClient(Flight::request()->data->getData());
    if ($erreurs) {
        pageFormulaire('Modifier le client', "/clients/$id/modifier", $data, $erreurs);
        return;
    }

    $stmt = Flight::db()->prepare(
        'UPDATE clients
         SET name = :name, type = :type, phone = :phone, email = :email, address = :address
         WHERE id = :id'
    );
    $stmt->execute(donneesSql($data) + [':id' => (int) $id]);

    $_SESSION['flash'] = 'Client modifié avec succès.';
    Flight::redirect("/clients/$id");
})->addMiddleware($connecte);

// ---------- Suppression avec confirmation (fonction 7) : gestionnaire et admin ----------

Flight::route('GET /clients/@id:[0-9]+/supprimer', function (string $id) {
    $client = trouverClient((int) $id);
    if (!$client) {
        page404();
        return;
    }
        Flight::render('clients/supprimer', [
        'client'  => $client,
        'actives' => commandesActivesClient((int) $id),
    ], 'content');
    Flight::render('layout', ['title' => 'Supprimer le client']);
})->addMiddleware($gestionnaire);

Flight::route('POST /clients/@id:[0-9]+/supprimer', function (string $id) {
    if (!trouverClient((int) $id)) {
        page404();
        return;
    }
        // Règle : on ne supprime pas un client qui a des commandes en cours
    if (commandesActivesClient((int) $id) > 0) {
        $_SESSION['flash'] = 'Suppression impossible : ce client a des commandes en cours.';
        Flight::redirect("/clients/$id");
        return;
    }

    // Suppression logique : la ligne reste en base
    $stmt = Flight::db()->prepare("UPDATE clients SET deleted_at = datetime('now') WHERE id = :id");
    $stmt->execute([':id' => (int) $id]);
    journaliserAction('suppression_logique', 'client', (int) $id);

    $_SESSION['flash'] = 'Client supprimé.';
    Flight::redirect('/clients');
})->addMiddleware($gestionnaire);