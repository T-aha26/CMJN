<?php
require __DIR__ . '/../vendor/autoload.php';
Flight::set('flight.views.path', __DIR__ . '/../app/views');

// Connexion à la base SQLite (créée par database/init.php)
Flight::register('db', 'PDO', ['sqlite:' . __DIR__ . '/../database/cmjn.db'], function (PDO $db) {
    $db->exec('PRAGMA foreign_keys = ON');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
});

Flight::route('/', function () {
    echo 'Hello CMJN';
});

Flight::route('/hello/@name', function (string $name) {
    echo 'Hello ' . htmlspecialchars($name);
});

// Test de la connexion à la base
Flight::route('/db-test', function () {
    $nb = Flight::db()->query('SELECT COUNT(*) FROM clients')->fetchColumn();
    echo "Clients en base : $nb";
});
require __DIR__ . '/../app/clients.php';
Flight::start();