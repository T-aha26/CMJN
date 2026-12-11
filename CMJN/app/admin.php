
<?php

$admin = exigerRole('admin');

// ---------- Journal des actions ----------

Flight::route('GET /admin/journal', function () {
    $db = Flight::db();

    $action = trim((string) (Flight::request()->query['action'] ?? ''));
    $userId = (int) (Flight::request()->query['user_id'] ?? 0);
    $date = trim((string) (Flight::request()->query['date'] ?? ''));

    $conditions = [];
    $params = [];

    if ($action !== '') {
        $conditions[] = 'j.action = :action';
        $params[':action'] = $action;
    }

    if ($userId > 0) {
        $conditions[] = 'j.user_id = :user_id';
        $params[':user_id'] = $userId;
    }

    if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $conditions[] = "date(j.created_at) = :date";
        $params[':date'] = $date;
    }

    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM journal_actions j $where"
    );
    $stmt->execute($params);
    $total = (int) $stmt->fetchColumn();

    $parPage = 20;
    [$page, $pages, $offset] = paginer($total, $parPage);

    $stmt = $db->prepare(
        "SELECT j.id, j.action, j.entity, j.entity_id, j.created_at,
                u.name AS user_name, u.email AS user_email
         FROM journal_actions j
         LEFT JOIN utilisateurs u ON u.id = j.user_id
         $where
         ORDER BY j.created_at DESC, j.id DESC
         LIMIT :limite OFFSET :decalage"
    );

    foreach ($params as $cle => $valeur) {
        $stmt->bindValue($cle, $valeur);
    }
    $stmt->bindValue(':limite', $parPage, PDO::PARAM_INT);
    $stmt->bindValue(':decalage', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $actions = $stmt->fetchAll();

    $listeActions = $db->query(
        'SELECT DISTINCT action FROM journal_actions ORDER BY action'
    )->fetchAll(PDO::FETCH_COLUMN);

    $utilisateurs = $db->query(
        'SELECT id, name, email FROM utilisateurs ORDER BY name'
    )->fetchAll();

    Flight::render('admin/journal', [
        'actions' => $actions,
        'listeActions' => $listeActions,
        'utilisateurs' => $utilisateurs,
        'filtreAction' => $action,
        'filtreUser' => $userId,
        'filtreDate' => $date,
        'page' => $page,
        'pages' => $pages,
        'total' => $total,
    ], 'content');

    Flight::render('layout', ['title' => 'Journal des actions']);
})->addMiddleware($admin);


// ---------- Gestion des rôles ----------

Flight::route('GET /admin/utilisateurs', function () {
    $stmt = Flight::db()->query(
        'SELECT id, name, email, role, created_at
         FROM utilisateurs
         WHERE deleted_at IS NULL
         ORDER BY name'
    );

    Flight::render('admin/utilisateurs', [
        'utilisateurs' => $stmt->fetchAll(),
        'roles' => ['utilisateur', 'gestionnaire', 'admin'],
    ], 'content');

    Flight::render('layout', ['title' => 'Gestion des utilisateurs']);
})->addMiddleware($admin);


Flight::route('POST /admin/utilisateurs/@id:[0-9]+/role', function (string $id) {
    $id = (int) $id;
    $in = Flight::request()->data->getData();
    $nouveauRole = (string) ($in['role'] ?? '');

    $rolesAutorises = ['utilisateur', 'gestionnaire', 'admin'];

    if (!in_array($nouveauRole, $rolesAutorises, true)) {
        $_SESSION['flash_erreur'] = 'Rôle invalide.';
        Flight::redirect('/admin/utilisateurs');
        return;
    }

    $courant = utilisateurCourant();

    // Évite qu'un administrateur retire son propre accès par erreur.
    if ($courant && (int) $courant['id'] === $id) {
        $_SESSION['flash_erreur'] = 'Vous ne pouvez pas modifier votre propre rôle.';
        Flight::redirect('/admin/utilisateurs');
        return;
    }

    $db = Flight::db();

    $stmt = $db->prepare(
        'SELECT role FROM utilisateurs
         WHERE id = :id AND deleted_at IS NULL'
    );
    $stmt->execute([':id' => $id]);
    $ancienRole = $stmt->fetchColumn();

    if ($ancienRole === false) {
        page404();
        return;
    }

    if ($ancienRole === $nouveauRole) {
        $_SESSION['flash'] = 'Aucun changement de rôle nécessaire.';
        Flight::redirect('/admin/utilisateurs');
        return;
    }

    $stmt = $db->prepare(
        'UPDATE utilisateurs SET role = :role WHERE id = :id'
    );
    $stmt->execute([
        ':role' => $nouveauRole,
        ':id' => $id,
    ]);

    journaliserAction(
    'role_modifie_' . $ancienRole . '_vers_' . $nouveauRole,
    'utilisateur',
    $id
);

    $_SESSION['flash'] = 'Rôle de l’utilisateur modifié.';
    Flight::redirect('/admin/utilisateurs');
})->addMiddleware($admin);
