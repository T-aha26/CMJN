<?php

const UNITES_PRODUIT = ['page' => 'page', 'exemplaire' => 'exemplaire', 'm2' => 'm²', 'piece' => 'pièce'];
const PRIX_MAX       = 10000000;   // limite de saisie : 10 millions d'Ar

$lecture  = exigerConnexion();
$ecriture = exigerRole('gestionnaire', 'admin');

// ---------- Fonctions utilitaires ----------

function trouverProduit(int $id): ?array
{
    $stmt = Flight::db()->prepare(
        'SELECT p.*, c.name AS category_name
         FROM produits p
         JOIN categories c ON c.id = p.category_id
         WHERE p.id = :id AND p.deleted_at IS NULL'
    );
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

function listerCategories(): array
{
    return Flight::db()->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
}

function validerProduit(array $in): array
{
    $data = [
        'name'        => trim((string) ($in['name'] ?? '')),
        'category_id' => (string) ($in['category_id'] ?? ''),
        'unit'        => (string) ($in['unit'] ?? ''),
        'unit_price'  => trim((string) ($in['unit_price'] ?? '')),
        'is_active'   => isset($in['is_active']) ? 1 : 0,
        'stock' => trim((string) ($in['stock'] ?? '0')),
    ];

    $erreurs = [];
    if ($data['name'] === '' || mb_strlen($data['name']) > 100) {
        $erreurs['name'] = 'Le nom est obligatoire (100 caractères maximum).';
    }

    // La catégorie doit exister en base (on ne fait pas confiance au formulaire)
    $categorieExiste = false;
    if (ctype_digit($data['category_id'])) {
        $stmt = Flight::db()->prepare('SELECT 1 FROM categories WHERE id = :id');
        $stmt->execute([':id' => (int) $data['category_id']]);
        $categorieExiste = (bool) $stmt->fetchColumn();
    }
    if (!$categorieExiste) {
        $erreurs['category_id'] = 'Choisissez une catégorie valide.';
    }

    if (!array_key_exists($data['unit'], UNITES_PRODUIT)) {
        $erreurs['unit'] = "L'unité est invalide.";
    }

    if (!ctype_digit($data['unit_price']) || (int) $data['unit_price'] > PRIX_MAX) {
        $erreurs['unit_price'] = 'Le prix doit être un nombre entier d\'ariary, entre 0 et 10 000 000.';
    }
    if (!ctype_digit($data['stock'])) {
    $erreurs['stock'] = 'Le stock doit être un nombre entier positif ou nul.';
    }

    return [$data, $erreurs];
}

function paramsProduit(array $d): array
{
    return [
        ':category_id' => (int) $d['category_id'],
        ':name'        => $d['name'],
        ':unit'        => $d['unit'],
        ':unit_price'  => (int) $d['unit_price'],
        ':is_active'   => $d['is_active'],
        ':stock' => (int) $d['stock'],
    ];
}

function pageFormulaireProduit(string $titre, string $action, array $produit, array $erreurs): void
{
    Flight::render('produits/formulaire', [
        'titre'      => $titre,
        'action'     => $action,
        'produit'    => $produit,
        'erreurs'    => $erreurs,
        'categories' => listerCategories(),
    ], 'content');
    Flight::render('layout', ['title' => $titre]);
}

// ---------- Liste : lecture pour tout utilisateur connecté ----------

Flight::route('GET /produits', function () {
    memoriserListe('produits');
    $parPage = 10;
    $db = Flight::db();

    $total = (int) $db->query('SELECT COUNT(*) FROM produits WHERE deleted_at IS NULL')->fetchColumn();
    [$page, $pages, $offset] = paginer($total, $parPage);

    // Une seule requête avec jointure : la catégorie vient avec chaque produit (pas de N+1)
    $stmt = $db->prepare(
        'SELECT p.id, p.name, p.unit, p.unit_price, p.is_active, c.name AS category_name
         FROM produits p
         JOIN categories c ON c.id = p.category_id
         WHERE p.deleted_at IS NULL
         ORDER BY c.name, p.name
         LIMIT :limit OFFSET :offset'
    );
    $stmt->bindValue(':limit', $parPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    Flight::render('produits/liste', [
        'produits' => $stmt->fetchAll(),
        'page'     => $page,
        'pages'    => $pages,
    ], 'content');
    Flight::render('layout', ['title' => 'Produits']);
})->addMiddleware($lecture);

// ---------- Création : gestionnaire et admin ----------

Flight::route('GET /produits/nouveau', function () {
    $vide = ['name' => '', 'category_id' => '', 'unit' => 'page', 'unit_price' => '', 'stock' => '0', 'is_active' => 1];
    pageFormulaireProduit('Nouveau produit', '/produits', $vide, []);
})->addMiddleware($ecriture);

Flight::route('POST /produits', function () {
    [$data, $erreurs] = validerProduit(Flight::request()->data->getData());
    if ($erreurs) {
        pageFormulaireProduit('Nouveau produit', '/produits', $data, $erreurs);
        return;
    }

    $stmt = Flight::db()->prepare(
        'INSERT INTO produits (category_id, name, unit, unit_price, is_active, stock)
        VALUES (:category_id, :name, :unit, :unit_price, :is_active, :stock)'
    );
    $stmt->execute(paramsProduit($data));
    $id = (int) Flight::db()->lastInsertId();

    $_SESSION['flash'] = 'Produit créé avec succès.';
    Flight::redirect('/produits/' . $id);
})->addMiddleware($ecriture);

// ---------- Détail : lecture ----------

Flight::route('GET /produits/@id:[0-9]+', function (string $id) {
    $produit = trouverProduit((int) $id);
    if (!$produit) {
        page404();
        return;
    }
    Flight::render('produits/detail', ['produit' => $produit], 'content');
    Flight::render('layout', ['title' => $produit['name']]);
})->addMiddleware($lecture);

// ---------- Modification : gestionnaire et admin ----------

Flight::route('GET /produits/@id:[0-9]+/modifier', function (string $id) {
    $produit = trouverProduit((int) $id);
    if (!$produit) {
        page404();
        return;
    }
    pageFormulaireProduit('Modifier le produit', "/produits/$id/modifier", $produit, []);
})->addMiddleware($ecriture);

Flight::route('POST /produits/@id:[0-9]+/modifier', function (string $id) {
    if (!trouverProduit((int) $id)) {
        page404();
        return;
    }

    [$data, $erreurs] = validerProduit(Flight::request()->data->getData());
    if ($erreurs) {
        pageFormulaireProduit('Modifier le produit', "/produits/$id/modifier", $data, $erreurs);
        return;
    }

    $stmt = Flight::db()->prepare(
        'UPDATE produits
    SET category_id = :category_id, name = :name, unit = :unit,
     unit_price = :unit_price, is_active = :is_active, stock = :stock
    WHERE id = :id'
    );
    $stmt->execute(paramsProduit($data) + [':id' => (int) $id]);

    $_SESSION['flash'] = 'Produit modifié avec succès.';
    Flight::redirect("/produits/$id");
})->addMiddleware($ecriture);

// ---------- Suppression logique avec confirmation : gestionnaire et admin ----------

Flight::route('GET /produits/@id:[0-9]+/supprimer', function (string $id) {
    $produit = trouverProduit((int) $id);
    if (!$produit) {
        page404();
        return;
    }
    Flight::render('produits/supprimer', ['produit' => $produit], 'content');
    Flight::render('layout', ['title' => 'Supprimer le produit']);
})->addMiddleware($ecriture);

Flight::route('POST /produits/@id:[0-9]+/supprimer', function (string $id) {
    if (!trouverProduit((int) $id)) {
        page404();
        return;
    }

    // Suppression logique : les lignes de commande gardent leur prix copié et leur produit
    $stmt = Flight::db()->prepare("UPDATE produits SET deleted_at = datetime('now') WHERE id = :id");
    $stmt->execute([':id' => (int) $id]);
    journaliserAction('suppression_logique', 'produit', (int) $id);

    $_SESSION['flash'] = 'Produit supprimé.';
    Flight::redirect('/produits');
})->addMiddleware($ecriture);