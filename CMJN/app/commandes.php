<?php

const STATUTS_COMMANDE = [
    'brouillon'     => 'Brouillon',
    'en_attente'    => 'En attente',
    'en_production' => 'En production',
    'prete'         => 'Prête',
    'livree'        => 'Livrée',
    'annulee'       => 'Annulée',
];
const TRANSITIONS_COMMANDE = [
    'brouillon'     => ['en_attente'],
    'en_attente'    => ['en_production'],
    'en_production' => ['prete'],
    'prete'         => ['livree'],
    'livree'        => [],
    'annulee'       => [],
];
const STATUTS_MODIFIABLES = ['brouillon', 'en_attente'];
const STATUTS_ANNULABLES  = ['brouillon', 'en_attente', 'en_production', 'prete'];
const LIGNES_MAX          = 50;
const STATUTS_SUPPRIMABLES = ['brouillon', 'annulee'];
const STATUTS_CONFIRMES   = ['en_attente', 'en_production', 'prete', 'livree'];   // comptent dans le chiffre d'affaires


$connecteCmd = exigerConnexion();
$gestionCmd  = exigerRole('gestionnaire', 'admin');

// ---------- Fonctions utilitaires ----------
// Commandes visibles par l'utilisateur connecté. Les listes ET le tableau de bord utilisent cette
// même condition : c'est ce qui garantit des totaux identiques.
function portee(): array
{
    if (aRole('gestionnaire', 'admin')) {
        return ['o.deleted_at IS NULL', []];
    }
    return ['o.deleted_at IS NULL AND o.user_id = :uid', [':uid' => (int) utilisateurCourant()['id']]];
}

// Date AAAA-MM-JJ valide, sinon chaîne vide
function dateValide(mixed $valeur): string
{
    if (!is_string($valeur)) {
        return '';
    }
    $d = DateTime::createFromFormat('!Y-m-d', $valeur);
    return ($d && $d->format('Y-m-d') === $valeur) ? $valeur : '';
}

// Bornes [début, fin[ d'une période en jours locaux, converties en UTC
// (la base enregistre created_at en UTC : sans cela, « aujourd'hui » serait faux entre minuit et 3 h)
function bornesPeriode(string $du, string $au): array
{
    $local = new DateTimeZone(date_default_timezone_get());
    $utc   = new DateTimeZone('UTC');
    $debut = (new DateTime($du . ' 00:00:00', $local))->setTimezone($utc);
    $fin   = (new DateTime($au . ' 00:00:00', $local))->modify('+1 day')->setTimezone($utc);
    return [$debut->format('Y-m-d H:i:s'), $fin->format('Y-m-d H:i:s')];
}

function libelleStatut(string $statut): string
{
    return STATUTS_COMMANDE[$statut] ?? $statut;
}

// En retard = échéance dépassée et commande ni livrée ni annulée
function estEnRetard(array $commande): bool
{
    return !in_array($commande['status'], ['livree', 'annulee'], true)
        && !empty($commande['due_date'])
        && $commande['due_date'] < date('Y-m-d');
}

// 200.0 devient « 200 », 1.5 devient « 1,5 »
function formaterQuantite(float|string $q): string
{
    $s = rtrim(rtrim(number_format((float) $q, 3, '.', ''), '0'), '.');
    return str_replace('.', ',', $s);
}

function listerClients(): array
{
    return Flight::db()->query('SELECT id, name FROM clients WHERE deleted_at IS NULL ORDER BY name')->fetchAll();
}

function trouverCommande(int $id): ?array
{
    $stmt = Flight::db()->prepare(
        'SELECT o.*, c.name AS customer_name, u.name AS user_name
         FROM commandes o
         JOIN clients c ON c.id = o.customer_id
         JOIN utilisateurs u ON u.id = o.user_id
         WHERE o.id = :id AND o.deleted_at IS NULL'
    );
    $stmt->execute([':id' => $id]);
    return $stmt->fetch() ?: null;
}

function lignesCommande(int $idCommande): array
{
    $stmt = Flight::db()->prepare(
        'SELECT l.*, p.name AS product_name, p.unit
         FROM lignes_commande l
         JOIN produits p ON p.id = l.product_id
         WHERE l.order_id = :id
         ORDER BY l.id'
    );
    $stmt->execute([':id' => $idCommande]);
    return $stmt->fetchAll();
}

// Règle des droits : gestionnaire et admin voient tout, un utilisateur seulement ses commandes
function peutAccederCommande(array $commande): bool
{
    if (aRole('gestionnaire', 'admin')) {
        return true;
    }
    $u = utilisateurCourant();
    return $u !== null && (int) $commande['user_id'] === (int) $u['id'];
}

// Charge la commande ou répond 404 (inexistante) / 403 (pas la sienne)
function chargerCommandeAutorisee(string $id): array
{
    $commande = trouverCommande((int) $id);
    if (!$commande) {
        page404();
    }
    if (!peutAccederCommande($commande)) {
        page403();
    }
    return $commande;
}

// Prix déjà enregistrés dans la commande : [product_id => unit_price]
function prixConserves(int $idCommande): array
{
    $stmt = Flight::db()->prepare('SELECT product_id, unit_price FROM lignes_commande WHERE order_id = :id');
    $stmt->execute([':id' => $idCommande]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Valide le formulaire. Les prix viennent de la base, jamais du formulaire.
function validerCommande(array $in, array $prixConserves, bool $creation): array
{
    $data = [
        'customer_id' => (string) ($in['customer_id'] ?? ''),
        'due_date'    => trim((string) ($in['due_date'] ?? '')),
        'note'        => trim((string) ($in['note'] ?? '')),
    ];
    $erreurs = [];

    // Client
    $clientOk = false;
    if (ctype_digit($data['customer_id'])) {
        $stmt = Flight::db()->prepare('SELECT 1 FROM clients WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute([':id' => (int) $data['customer_id']]);
        $clientOk = (bool) $stmt->fetchColumn();
    }
    if (!$clientOk) {
        $erreurs['customer_id'] = 'Choisissez un client valide.';
    }

    // Échéance
    $d = DateTime::createFromFormat('!Y-m-d', $data['due_date']);
    if (!$d || $d->format('Y-m-d') !== $data['due_date']) {
        $erreurs['due_date'] = "La date d'échéance est obligatoire.";
    } elseif ($creation && $data['due_date'] < date('Y-m-d')) {
        $erreurs['due_date'] = "La date d'échéance ne peut pas être dans le passé.";
    }

    if (mb_strlen($data['note']) > 500) {
        $erreurs['note'] = 'La note est limitée à 500 caractères.';
    }

    // Lignes : le catalogue est chargé en UNE requête (pas une requête par ligne)
    $catalogue = [];
    $produits = Flight::db()->query('SELECT id, unit, unit_price, is_active FROM produits WHERE deleted_at IS NULL');
    foreach ($produits->fetchAll() as $p) {
        $catalogue[(int) $p['id']] = $p;
    }

    $saisie = [];
    $lignes = [];
    $nbSaisies = 0;
    foreach (($in['lignes'] ?? []) as $l) {
        if (!is_array($l)) {
            continue;
        }
        $pid = (string) ($l['product_id'] ?? '');
        $qte = trim((string) ($l['quantity'] ?? ''));
        $opt = trim((string) ($l['option_note'] ?? ''));
        $saisie[] = ['product_id' => $pid, 'quantity' => $qte, 'option_note' => $opt];
        $pos = count($saisie) - 1;   // position de la ligne dans le formulaire = clé d'erreur

        if ($pid === '' && $qte === '' && $opt === '') {
            continue;   // ligne vide ignorée
        }
        $nbSaisies++;

        if (!ctype_digit($pid) || !isset($catalogue[(int) $pid])) {
            $erreurs["ligne_$pos"] = 'Choisissez un produit.';
            continue;
        }
        $p = $catalogue[(int) $pid];

        $q = str_replace(',', '.', $qte);
        if (!is_numeric($q) || (float) $q <= 0 || (float) $q > 100000) {
            $erreurs["ligne_$pos"] = 'La quantité doit être un nombre supérieur à 0 (100 000 maximum).';
            continue;
        }
        $q = (float) $q;
        if ($p['unit'] !== 'm2' && floor($q) != $q) {
            $erreurs["ligne_$pos"] = 'La quantité doit être un nombre entier pour ce produit.';
            continue;
        }
        if (!$p['is_active'] && !isset($prixConserves[(int) $pid])) {
            $erreurs["ligne_$pos"] = "Ce produit n'est plus disponible.";
            continue;
        }
        if (mb_strlen($opt) > 200) {
            $erreurs["ligne_$pos"] = "L'option est limitée à 200 caractères.";
            continue;
        }

        // Prix unitaire COPIÉ dans la ligne : celui déjà enregistré, sinon le prix actuel du catalogue
        $prix = isset($prixConserves[(int) $pid]) ? (int) $prixConserves[(int) $pid] : (int) $p['unit_price'];
        $lignes[] = [
            'product_id'  => (int) $pid,
            'quantity'    => $q,
            'unit_price'  => $prix,
            'line_total'  => (int) round($q * $prix),
            'option_note' => $opt !== '' ? $opt : null,
        ];
    }

    if ($nbSaisies === 0) {
        $erreurs['lignes'] = 'Ajoutez au moins une ligne à la commande.';
    }
    if ($nbSaisies > LIGNES_MAX) {
        $erreurs['lignes'] = 'Une commande est limitée à ' . LIGNES_MAX . ' lignes.';
    }

    return ['data' => $data, 'saisie' => $saisie, 'lignes' => $lignes, 'erreurs' => $erreurs];
}
   
// Le total est TOUJOURS recalculé depuis les lignes, jamais saisi
function recalculerTotal(int $idCommande): void
{
    $stmt = Flight::db()->prepare(
        'UPDATE commandes
         SET total = (SELECT COALESCE(SUM(line_total), 0) FROM lignes_commande WHERE order_id = :oid)
         WHERE id = :id'
    );
    $stmt->execute([':oid' => $idCommande, ':id' => $idCommande]);
}

// Crée ou met à jour la commande et ses lignes dans une transaction (tout ou rien)
function enregistrerCommande(
    ?int $id,
    array $data,
    array $lignes,
    int $userId,
    ?string $submissionKey = null
): int {
    $db = Flight::db();
    $nouvelleCommande = ($id === null);
    $db->beginTransaction();
            // Si cette soumission a déjà créé une commande, on la réutilise.
        if ($id === null && $submissionKey !== null) {
            $stmt = $db->prepare(
                'SELECT order_id FROM commande_submissions WHERE submission_key = :key'
            );
            $stmt->execute([':key' => $submissionKey]);
            $commandeExistante = $stmt->fetchColumn();

            if ($commandeExistante !== false) {
                $db->commit();
                return (int) $commandeExistante;
            }
        }
    try {
        if ($id === null) {
            $stmt = $db->prepare(
                "INSERT INTO commandes (customer_id, user_id, status, due_date, note)
                 VALUES (:customer, :user, 'brouillon', :due, :note)"
            );
            $stmt->execute([
                ':customer' => (int) $data['customer_id'],
                ':user'     => $userId,
                ':due'      => $data['due_date'],
                ':note'     => $data['note'] !== '' ? $data['note'] : null,
            ]);
            $id = (int) $db->lastInsertId();
        } else {
            $stmt = $db->prepare(
                'UPDATE commandes SET customer_id = :customer, due_date = :due, note = :note WHERE id = :id'
            );
            $stmt->execute([
                ':customer' => (int) $data['customer_id'],
                ':due'      => $data['due_date'],
                ':note'     => $data['note'] !== '' ? $data['note'] : null,
                ':id'       => $id,
            ]);
            $db->prepare('DELETE FROM lignes_commande WHERE order_id = :id')->execute([':id' => $id]);
        }

        $ins = $db->prepare(
            'INSERT INTO lignes_commande (order_id, product_id, quantity, unit_price, line_total, option_note)
             VALUES (:order, :product, :qty, :price, :total, :opt)'
        );
        foreach ($lignes as $l) {
            $ins->execute([
                ':order'   => $id,
                ':product' => $l['product_id'],
                ':qty'     => $l['quantity'],
                ':price'   => $l['unit_price'],
                ':total'   => $l['line_total'],
                ':opt'     => $l['option_note'],
            ]);
        }

        recalculerTotal($id);
                if ($submissionKey !== null) {
            $stmt = $db->prepare(
                'INSERT INTO commande_submissions (submission_key, order_id)
                 VALUES (:key, :order_id)'
            );
            $stmt->execute([
                ':key' => $submissionKey,
                ':order_id' => $id,
            ]);
        }
        $db->commit();
        return $id;
        } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        // En cas de soumissions simultanées, récupérer la commande déjà créée.
        if (
            $nouvelleCommande
            && $submissionKey !== null
            && $e instanceof PDOException
            && isset($e->errorInfo[1])
            && (int) $e->errorInfo[1] === 19
        ) {
            $stmt = $db->prepare(
                'SELECT order_id FROM commande_submissions WHERE submission_key = :key'
            );
            $stmt->execute([':key' => $submissionKey]);
            $commandeExistante = $stmt->fetchColumn();

            if ($commandeExistante !== false) {
                return (int) $commandeExistante;
            }
        }

        throw $e;
    }
    
}

function pageFormulaireCommande(
    string $titre,
    string $action,
    array $data,
    array $saisie,
    array $erreurs,
    ?string $submissionToken = null
): void {
    while (count($saisie) < 3) {
        $saisie[] = ['product_id' => '', 'quantity' => '', 'option_note' => ''];
    }
    $produits = Flight::db()->query(
        'SELECT id, name, unit, unit_price, is_active FROM produits WHERE deleted_at IS NULL ORDER BY name'
    )->fetchAll();

    Flight::render('commandes/formulaire', [
        'titre'    => $titre,
        'action'   => $action,
        'data'     => $data,
        'lignes'   => $saisie,
        'erreurs'  => $erreurs,
        'clients'  => listerClients(),
        'produits' => $produits,
        'submissionToken' => $submissionToken,
    ], 'content');
    Flight::render('layout', ['title' => $titre]);
}

// ---------- Liste ----------

Flight::route('GET /commandes', function () {
    memoriserListe('commandes');
    $parPage  = 10;
    $db       = Flight::db();
    $voitTout = aRole('gestionnaire', 'admin');
    [$where, $params] = portee();

    // Recherche : nom du client ou numéro de commande
    $q = Flight::request()->query['q'] ?? '';
    $q = is_string($q) ? trim(mb_substr($q, 0, 100)) : '';
    if ($q !== '') {
        $where .= " AND (c.name LIKE :q ESCAPE '\\' OR CAST(o.id AS TEXT) = :numero)";
        $params[':q']      = '%' . addcslashes($q, '%_\\') . '%';
        $params[':numero'] = $q;
    }

    // Filtres : statut et catégorie
$categories = $db->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$statut = Flight::request()->query['statut'] ?? '';
$filtreRetard = ($statut === 'en_retard');

$statut = (
    is_string($statut)
    && (
        isset(STATUTS_COMMANDE[$statut])
        || $statut === 'confirmees'
        || $statut === 'en_retard'
    )
) ? $statut : '';

$statut = (
    is_string($statut)
    && (
        isset(STATUTS_COMMANDE[$statut])
        || $statut === 'confirmees'
    )
) ? $statut : '';

if ($statut === 'en_retard') {
    $where .= " AND o.due_date IS NOT NULL
                AND o.due_date < :aujourdhui
                AND o.status NOT IN ('livree', 'annulee')";
    $params[':aujourdhui'] = date('Y-m-d');

} elseif ($statut === 'confirmees') {
    // Confirmées : toutes les commandes sauf brouillon et annulées.
    $marqueurs = [];

    foreach (STATUTS_CONFIRMES as $i => $statutConfirme) {
        $cle = ':statut_confirme_' . $i;
        $marqueurs[] = $cle;
        $params[$cle] = $statutConfirme;
    }

    $where .= ' AND o.status IN (' . implode(', ', $marqueurs) . ')';

} elseif ($statut !== '') {
    $where .= ' AND o.status = :statut';
    $params[':statut'] = $statut;
}

    $cat = Flight::request()->query['categorie'] ?? '';
    $cat = (is_string($cat) && ctype_digit($cat)
            && in_array((int) $cat, array_map('intval', array_column($categories, 'id')), true)) ? (int) $cat : 0;
    if ($cat > 0) {
        $where .= ' AND EXISTS (SELECT 1 FROM lignes_commande l JOIN produits p ON p.id = l.product_id
                                WHERE l.order_id = o.id AND p.category_id = :cat)';
        $params[':cat'] = $cat;
    }

    // Filtre par date de création (jours locaux, bornes incluses)
    $du = dateValide(Flight::request()->query['du'] ?? '');
    $au = dateValide(Flight::request()->query['au'] ?? '');
    if ($du !== '' && $au !== '' && $du > $au) {
        [$du, $au] = [$au, $du];
    }
    if ($du !== '') {
        $where .= ' AND o.created_at >= :debut';
        $params[':debut'] = bornesPeriode($du, $du)[0];
    }
    if ($au !== '') {
        $where .= ' AND o.created_at < :fin';
        $params[':fin'] = bornesPeriode($au, $au)[1];
    }

    $colonnes = [
        'numero'   => 'o.id',
        'client'   => 'c.name',
        'echeance' => 'o.due_date',
        'statut'   => 'o.status',
        'total'    => 'o.total',
    ];
    $triDemande = Flight::request()->query['tri'] ?? '';
    $tri = (is_string($triDemande) && isset($colonnes[$triDemande])) ? $triDemande : 'numero';
    $sens = (Flight::request()->query['sens'] ?? '') === 'asc' ? 'asc' : 'desc';

    // Nombre ET somme des commandes qui correspondent aux filtres (toutes pages confondues)
    $stmt = $db->prepare(
        "SELECT COUNT(*) AS nb, COALESCE(SUM(o.total), 0) AS somme
         FROM commandes o
         JOIN clients c ON c.id = o.customer_id
         WHERE $where"
    );
    foreach ($params as $cle => $valeur) {
        $stmt->bindValue($cle, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->execute();
    $resume = $stmt->fetch();
    $total  = (int) $resume['nb'];
    [$page, $pages, $offset] = paginer($total, $parPage);

    $stmt = $db->prepare(
        "SELECT o.id, o.status, o.due_date, o.total, c.name AS customer_name, u.name AS user_name
         FROM commandes o
         JOIN clients c ON c.id = o.customer_id
         JOIN utilisateurs u ON u.id = o.user_id
         WHERE $where
         ORDER BY {$colonnes[$tri]} " . strtoupper($sens) . ", o.id DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $cle => $valeur) {
        $stmt->bindValue($cle, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $parPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    Flight::render('commandes/liste', [
        'commandes'  => $stmt->fetchAll(),
        'voitTout'   => $voitTout,
        'page'       => $page,
        'pages'      => $pages,
        'tri'        => $tri,
        'sens'       => $sens,
        'q'          => $q,
        'categories' => $categories,
        'statut'     => $statut,
        'cat'        => $cat,
        'du'         => $du,
        'au'         => $au,
        'resume'     => $resume,
    ], 'content');
    Flight::render('layout', ['title' => 'Commandes']);
})->addMiddleware($connecteCmd);

Flight::route('GET /commandes/nouveau', function () {
    $submissionToken = bin2hex(random_bytes(32));
    $client = (string) (Flight::request()->query['client'] ?? '');   // pré-sélection depuis la fiche client
    $vide = ['customer_id' => ctype_digit($client) ? $client : '', 'due_date' => '', 'note' => ''];
    pageFormulaireCommande('Nouvelle commande', '/commandes', $vide, [], [], $submissionToken);
})->addMiddleware($connecteCmd);

Flight::route('POST /commandes', function () {
    $in = Flight::request()->data->getData();
    $token = (string) ($in['submission_token'] ?? '');

    // Vérifier le jeton anti-doublon.
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        $_SESSION['flash'] = 'Formulaire invalide. Veuillez recommencer.';
        Flight::redirect('/commandes/nouveau');
        return;
    }

    $r = validerCommande($in, [], true);

    if ($r['erreurs']) {
        pageFormulaireCommande(
            'Nouvelle commande',
            '/commandes',
            $r['data'],
            $r['saisie'],
            $r['erreurs'],
            $token
        );
        return;
    }

    $id = enregistrerCommande(
        null,
        $r['data'],
        $r['lignes'],
        (int) utilisateurCourant()['id'],
        $token
    );

    $_SESSION['flash'] = 'Commande créée en brouillon.';
    Flight::redirect('/commandes/' . $id);
})->addMiddleware($connecteCmd);

// ---------- Détail ----------

Flight::route('GET /commandes/@id:[0-9]+', function (string $id) {
    $commande = chargerCommandeAutorisee($id);

    Flight::render('commandes/detail', [
        'commande'   => $commande,
        'lignes'     => lignesCommande((int) $id),
        'suivant'    => TRANSITIONS_COMMANDE[$commande['status']][0] ?? null,
        'modifiable' => in_array($commande['status'], STATUTS_MODIFIABLES, true),
        'annulable'  => in_array($commande['status'], STATUTS_ANNULABLES, true),
    ], 'content');
    Flight::render('layout', ['title' => 'Commande n° ' . $id]);
})->addMiddleware($connecteCmd);

// ---------- Modification (propriétaire, gestionnaire ou admin) ----------

Flight::route('GET /commandes/@id:[0-9]+/modifier', function (string $id) {
    $commande = chargerCommandeAutorisee($id);
    if (!in_array($commande['status'], STATUTS_MODIFIABLES, true)) {
        $_SESSION['flash_erreur'] = "Cette commande n'est plus modifiable.";
        Flight::redirect("/commandes/$id");
        return;
    }

    $saisie = [];
    foreach (lignesCommande((int) $id) as $l) {
        $saisie[] = [
            'product_id'  => (string) $l['product_id'],
            'quantity'    => formaterQuantite($l['quantity']),
            'option_note' => (string) ($l['option_note'] ?? ''),
        ];
    }
    $data = [
        'customer_id' => (string) $commande['customer_id'],
        'due_date'    => (string) $commande['due_date'],
        'note'        => (string) ($commande['note'] ?? ''),
    ];
    pageFormulaireCommande("Modifier la commande n° $id", "/commandes/$id/modifier", $data, $saisie, [], $submissionToken);
})->addMiddleware($connecteCmd);

Flight::route('POST /commandes/@id:[0-9]+/modifier', function (string $id) {
    $commande = chargerCommandeAutorisee($id);
    if (!in_array($commande['status'], STATUTS_MODIFIABLES, true)) {
        $_SESSION['flash_erreur'] = "Cette commande n'est plus modifiable.";
        Flight::redirect("/commandes/$id");
        return;
    }

    $r = validerCommande(Flight::request()->data->getData(), prixConserves((int) $id), false);
    if ($r['erreurs']) {
        pageFormulaireCommande("Modifier la commande n° $id", "/commandes/$id/modifier", $r['data'], $r['saisie'], $r['erreurs'], $submissionToken);
        return;
    }

    enregistrerCommande((int) $id, $r['data'], $r['lignes'], (int) $commande['user_id']);
    $_SESSION['flash'] = 'Commande modifiée avec succès.';
    Flight::redirect("/commandes/$id");
})->addMiddleware($connecteCmd);

// ---------- Changement de statut (propriétaire, gestionnaire ou admin) ----------


Flight::route('POST /commandes/@id:[0-9]+/statut', function (string $id) {
    $commande = chargerCommandeAutorisee($id);
    $cible = (string) (Flight::request()->data->getData()['status'] ?? '');
    $ancien = (string) $commande['status'];

    if (!in_array($cible, TRANSITIONS_COMMANDE[$ancien] ?? [], true)) {
        $_SESSION['flash_erreur'] = 'Ce changement de statut est impossible.';
        Flight::redirect("/commandes/$id");
        return;
    }

    // Le propriétaire peut uniquement confirmer son brouillon.
    // Les transitions suivantes sont réservées aux gestionnaires et admins.
    if (
        !aRole('gestionnaire', 'admin')
        && !($ancien === 'brouillon' && $cible === 'en_attente')
    ) {
        $_SESSION['flash_erreur'] = 'Vous n’avez pas le droit de réaliser ce changement.';
        Flight::redirect("/commandes/$id");
        return;
    }

    $db = Flight::db();

    try {
        $db->beginTransaction();

        $stmt = $db->prepare("
            UPDATE commandes
            SET status = :nouveau
            WHERE id = :id AND status = :ancien
        ");

        $stmt->execute([
            ':nouveau' => $cible,
            ':id' => (int) $id,
            ':ancien' => $ancien,
        ]);

        if ($stmt->rowCount() !== 1) {
            $db->rollBack();
            $_SESSION['flash_erreur'] = 'Le statut a déjà été modifié. Actualisez la page.';
            Flight::redirect("/commandes/$id");
            return;
        }

        enregistrerChangementStatutCommande(
            (int) $id,
            $ancien,
            $cible
        );

        $db->commit();

        $_SESSION['flash'] = 'Statut mis à jour : ' . libelleStatut($cible) . '.';
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $_SESSION['flash_erreur'] = 'Une erreur est survenue pendant le changement de statut.';
    }

    Flight::redirect("/commandes/$id");
})->addMiddleware($connecteCmd);


// ---------- Annulation : gestionnaire et admin uniquement ----------


Flight::route('POST /commandes/@id:[0-9]+/annuler', function (string $id) {
    $commande = trouverCommande((int) $id);

    if (!$commande) {
        page404();
        return;
    }

    $ancien = (string) $commande['status'];

    if (!in_array($ancien, STATUTS_ANNULABLES, true)) {
        $_SESSION['flash_erreur'] = 'Cette commande ne peut plus être annulée.';
        Flight::redirect("/commandes/$id");
        return;
    }

    $db = Flight::db();

    try {
        $db->beginTransaction();

        $stmt = $db->prepare("
            UPDATE commandes
            SET status = 'annulee'
            WHERE id = :id AND status = :ancien
        ");

        $stmt->execute([
            ':id' => (int) $id,
            ':ancien' => $ancien,
        ]);

        if ($stmt->rowCount() !== 1) {
            $db->rollBack();
            $_SESSION['flash_erreur'] = 'Le statut a déjà été modifié. Actualisez la page.';
            Flight::redirect("/commandes/$id");
            return;
        }

        enregistrerChangementStatutCommande(
            (int) $id,
            $ancien,
            'annulee'
        );

        $db->commit();

        $_SESSION['flash'] = 'Commande annulée.';
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $_SESSION['flash_erreur'] = 'Une erreur est survenue pendant l’annulation.';
    }

    Flight::redirect("/commandes/$id");
})->addMiddleware($gestionCmd);


// ---------- Suppression logique avec confirmation : gestionnaire et admin ----------

Flight::route('GET /commandes/@id:[0-9]+', function (string $id) {
    $commande = chargerCommandeAutorisee($id);

    Flight::render('commandes/detail', [
        'commande'   => $commande,
        'lignes'     => lignesCommande((int) $id),
        'historique' => historiqueStatutsCommande((int) $id),
        'suivant'    => TRANSITIONS_COMMANDE[$commande['status']][0] ?? null,
        'modifiable' => in_array($commande['status'], STATUTS_MODIFIABLES, true),
        'annulable'  => in_array($commande['status'], STATUTS_ANNULABLES, true),
    ], 'content');

    Flight::render('layout', ['title' => 'Commande n° ' . $id]);
})->addMiddleware($connecteCmd);

Flight::route('POST /commandes/@id:[0-9]+/supprimer', function (string $id) {
    $commande = trouverCommande((int) $id);
    if (!$commande) {
        page404();
        return;
    }
    if (!in_array($commande['status'], STATUTS_SUPPRIMABLES, true)) {
        $_SESSION['flash_erreur'] = 'Seule une commande en brouillon ou annulée peut être supprimée.';
        Flight::redirect("/commandes/$id");
        return;
    }

    $stmt = Flight::db()->prepare("UPDATE commandes SET deleted_at = datetime('now') WHERE id = :id");
    $stmt->execute([':id' => (int) $id]);

    $_SESSION['flash'] = 'Commande supprimée.';
    Flight::redirect('/commandes');
})->addMiddleware($gestionCmd);