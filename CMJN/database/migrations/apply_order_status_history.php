
<?php

$db = new PDO('sqlite:' . __DIR__ . '/../cmjn.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('PRAGMA foreign_keys = ON');

$existe = $db->query("
    SELECT name
    FROM sqlite_master
    WHERE type = 'table'
      AND name = 'historique_statuts_commandes'
")->fetchColumn();

if ($existe) {
    echo "La migration est déjà appliquée.\n";
    exit;
}

$sql = file_get_contents(__DIR__ . '/003_historique_statuts_commandes.sql');

if ($sql === false) {
    throw new RuntimeException('Impossible de lire le fichier SQL.');
}

$db->exec($sql);

echo "Migration appliquée avec succès.\n";
