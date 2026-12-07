<?php
$dbFile = __DIR__ . '/cmjn.db';

if (file_exists($dbFile)) {
    unlink($dbFile);   // on repart d'une base propre
}

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
$pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));

echo "Base créée : $dbFile\n";