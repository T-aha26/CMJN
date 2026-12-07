<?php

Flight::route('GET /clients', function () {
    $parPage = 3; // 3 pour tester avec 4 clients, passez à 10 ensuite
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
});