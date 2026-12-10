
<?php

try {
    $pdo = new PDO('sqlite:database/cmjn.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = file_get_contents(__DIR__ . '/001_password_reset_tokens.sql');

    if ($sql === false) {
        throw new RuntimeException('Impossible de lire le fichier SQL.');
    }

    $pdo->beginTransaction();
    $pdo->exec($sql);
    $pdo->commit();

    $table = $pdo->query(
        "SELECT name FROM sqlite_master
         WHERE type = 'table'
         AND name = 'password_reset_tokens'"
    )->fetchColumn();

    echo "Table verifiee : " . $table . "\n";

    $rateTable = $pdo->query(
        "SELECT name FROM sqlite_master
         WHERE type = 'table'
         AND name = 'password_reset_rate_limits'"
    )->fetchColumn();

    echo "Table de limitation : " . $rateTable . "\n";

    echo "Migration appliquee avec succes.\n";

} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
