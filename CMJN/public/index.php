<?php
require __DIR__ . '/../vendor/autoload.php';

Flight::route('/', function () {
    echo 'Hello CMJN';
});

Flight::route('/hello/@name', function (string $name) {
    echo 'Hello ' . htmlspecialchars($name);
});

Flight::start();