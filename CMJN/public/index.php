<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/helpers.php';

date_default_timezone_set('Indian/Antananarivo');

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,   // cookie inaccessible au JavaScript
    'samesite' => 'Lax',  // pas envoyé lors d'un POST venant d'un autre site
    // 'secure' => true,  // à activer quand le site sera en HTTPS
]);
session_start();

Flight::set('flight.views.path', __DIR__ . '/../app/views');

Flight::register('db', 'PDO', ['sqlite:' . __DIR__ . '/../database/cmjn.db'], function (PDO $db) {
    $db->exec('PRAGMA foreign_keys = ON');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
});

Flight::map('notFound', 'page404');

Flight::route('GET /', function () {
    Flight::render('accueil', [], 'content');
    Flight::render('layout', ['title' => 'Accueil']);
});

require __DIR__ . '/../app/auth.php';
require __DIR__ . '/../app/clients.php';
require __DIR__ . '/../app/produits.php';
require __DIR__ . '/../app/commandes.php';
require __DIR__ . '/../app/corbeille.php';
require __DIR__ . '/../app/tableau.php';
require __DIR__ . '/../app/profil.php';
Flight::set('flight.handle_errors', false);
Flight::start();