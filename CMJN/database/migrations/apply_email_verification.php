
<?php

$pdo = null;

try {
    $dbPath = __DIR__ . '/../cmjn.db';

    if (!file_exists($dbPath)) {
        throw new RuntimeException("Base de données introuvable : " . $dbPath);
    }

    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Vérifier si la migration a déjà été appliquée.
    $columns = $pdo->query("PRAGMA table_info(utilisateurs)")
                   ->fetchAll(PDO::FETCH_COLUMN, 1);

    if (in_array('email_verified_at', $columns, true)) {
        throw new RuntimeException(
            "La migration semble déjà appliquée. Aucune modification effectuée."
        );
    }

    // Sauvegarde de sécurité avant modification.
    $backup = sys_get_temp_dir() . '/cmjn_backup_avant_verification.db';

    if (!copy($dbPath, $backup)) {
        throw new RuntimeException("Impossible de sauvegarder la base.");
    }

    $sql = file_get_contents(__DIR__ . '/002_email_verification.sql');

    if ($sql === false) {
        throw new RuntimeException("Impossible de lire le fichier SQL.");
    }

    $pdo->beginTransaction();
    $pdo->exec($sql);
    $pdo->commit();

    // Vérifier les éléments créés.
    foreach (['email_verification_tokens', 'pending_email_changes'] as $table) {
        $exists = $pdo->query(
            "SELECT name FROM sqlite_master
             WHERE type = 'table' AND name = " . $pdo->quote($table)
        )->fetchColumn();

        if (!$exists) {
            throw new RuntimeException("Table manquante : " . $table);
        }

        echo "Table vérifiée : " . $table . "\n";
    }

    echo "Colonne email_verified_at vérifiée.\n";
    echo "Migration appliquée avec succès.\n";
    echo "Sauvegarde : " . $backup . "\n";

} catch (Throwable $e) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo "Erreur : " . $e->getMessage() . "\n";
    exit(1);
}
