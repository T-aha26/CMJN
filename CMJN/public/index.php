<?php
// Mode développement : lancer le serveur avec CMJN_DEBUG=1 pour voir les erreurs à l'écran.
// Par défaut, l'utilisateur ne voit jamais de trace technique : le détail va dans le journal du serveur.
$debug = getenv('CMJN_DEBUG') === '1';
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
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
require __DIR__ . '/../app/admin.php';
Flight::set('flight.handle_errors', false);

// Toute exception non prévue : page d'erreur simple (code 500), détail dans le journal
set_exception_handler(function (Throwable $e) use ($debug) {
    error_log('CMJN : ' . $e);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(500);
    if ($debug) {
        echo '<pre>' . htmlspecialchars((string) $e) . '</pre>';
        return;
    }
    try {
        Flight::render('erreurs/500', [], 'content');
        Flight::render('layout', ['title' => 'Erreur']);
    } catch (Throwable $e2) {   // même la mise en page échoue (base inaccessible, par exemple)
        echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Erreur</title>'
           . '<h1>Une erreur est survenue</h1><p>Réessayez dans un instant.</p>';
    }
});

Flight::start();