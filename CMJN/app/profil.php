<?php

$connecteProfil = exigerConnexion();

// ---------- Fonctions utilitaires ----------

function pageProfil(array $valeurs, array $erreursInfos, array $erreursMdp): void
{
    Flight::render('profil/formulaire', [
        'utilisateur'  => utilisateurCourant(),
        'valeurs'      => $valeurs,
        'erreursInfos' => $erreursInfos,
        'erreursMdp'   => $erreursMdp,
    ], 'content');
    Flight::render('layout', ['title' => 'Mon profil']);
}
function preferencesUtilisateur(int $userId): array
{
    $stmt = Flight::db()->prepare(
        'SELECT language, notifications_enabled
         FROM user_preferences WHERE user_id = :id'
    );
    $stmt->execute([':id' => $userId]);

    $preferences = $stmt->fetch();

    if (!$preferences) {
        return [
            'language' => 'fr',
            'notifications_enabled' => 1,
        ];
    }

    return $preferences;
}

// ---------- Affichage ----------

Flight::route('GET /profil', function () {
    $u = utilisateurCourant();

    Flight::render('profil/formulaire', [
        'utilisateur' => $u,
        'valeurs' => ['name' => $u['name'], 'email' => $u['email']],
        'erreursInfos' => [],
        'erreursMdp' => [],
        'preferences' => preferencesUtilisateur((int) $u['id']),
    ], 'content');

    Flight::render('layout', ['title' => 'Mon profil']);
})->addMiddleware($connecteProfil);

Flight::route('POST /profil/preferences', function () {
    $u = utilisateurCourant();
    $in = Flight::request()->data->getData();

    $language = (string) ($in['language'] ?? 'fr');
    $notifications = isset($in['notifications_enabled']) ? 1 : 0;

    if (!in_array($language, ['fr', 'en'], true)) {
        $_SESSION['flash_erreur'] = 'Langue non valide.';
        Flight::redirect('/profil');
        return;
    }

    $stmt = Flight::db()->prepare(
        'INSERT INTO user_preferences (user_id, language, notifications_enabled)
         VALUES (:id, :language, :notifications)
         ON CONFLICT(user_id) DO UPDATE SET
             language = excluded.language,
             notifications_enabled = excluded.notifications_enabled'
    );

    $stmt->execute([
        ':id' => (int) $u['id'],
        ':language' => $language,
        ':notifications' => $notifications,
    ]);

    $_SESSION['flash'] = 'Préférences enregistrées.';
    Flight::redirect('/profil');
})->addMiddleware($connecteProfil);

// ---------- Modification du nom et de l'e-mail ----------
// Seuls « name » et « email » sont lus : un champ « role » envoyé dans la requête est ignoré.


Flight::route('POST /profil', function () {
    $u = utilisateurCourant();
    $in = Flight::request()->data->getData();

    $name = trim((string) ($in['name'] ?? ''));
    $email = strtolower(trim((string) ($in['email'] ?? '')));
    $emailActuel = strtolower($u['email']);

    $erreurs = [];

    if ($name === '' || mb_strlen($name) > 100) {
        $erreurs['name'] = 'Le nom est obligatoire (100 caractères maximum).';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $erreurs['email'] = "L'adresse e-mail est invalide.";
    } elseif ($email !== $emailActuel) {
        $stmt = Flight::db()->prepare(
            "SELECT 1 FROM utilisateurs
             WHERE email = :email AND id <> :id
             UNION
             SELECT 1 FROM pending_email_changes
             WHERE new_email = :email AND user_id <> :id"
        );
        $stmt->execute([
            ':email' => $email,
            ':id' => (int) $u['id']
        ]);

        if ($stmt->fetchColumn()) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée ou en attente de vérification.';
        }
    }

    if ($erreurs) {
        pageProfil(['name' => $name, 'email' => $emailActuel], $erreurs, []);
        return;
    }

    $db = Flight::db();

    // Le nom peut être modifié immédiatement.
    $stmt = $db->prepare('UPDATE utilisateurs SET name = :name WHERE id = :id');
    $stmt->execute([
        ':name' => $name,
        ':id' => (int) $u['id']
    ]);

    // L'ancienne adresse reste active jusqu'à la vérification de la nouvelle.
    if ($email !== $emailActuel) {
        $stmt = $db->prepare(
            "INSERT INTO pending_email_changes (user_id, new_email)
             VALUES (:id, :email)
             ON CONFLICT(user_id) DO UPDATE SET
                 new_email = excluded.new_email,
                 created_at = datetime('now')"
        );
        $stmt->execute([
            ':id' => (int) $u['id'],
            ':email' => $email
        ]);

        envoyerLienVerification((int) $u['id'], $email, 'email_change');

        $_SESSION['flash'] = 'Un lien de confirmation a été envoyé à votre nouvelle adresse. Votre ancienne adresse reste active jusque-là.';
    } else {
        $_SESSION['flash'] = 'Profil mis à jour.';
    }

    Flight::redirect('/profil');
})->addMiddleware($connecteProfil);


// ---------- Changement de mot de passe (avec l'ancien) ----------

Flight::route('POST /profil/mot-de-passe', function () {
    $u         = utilisateurCourant();
    $in        = Flight::request()->data->getData();
    $ancien    = (string) ($in['ancien'] ?? '');
    $nouveau   = (string) ($in['nouveau'] ?? '');
    $confirmer = (string) ($in['confirmation'] ?? '');
    $valeurs   = ['name' => $u['name'], 'email' => $u['email']];

    // Limite de tentatives sur l'ancien mot de passe (compteur en session, comme la connexion)
    $t = $_SESSION['tentatives_profil'] ?? ['n' => 0, 'debut' => time()];
    if (time() - $t['debut'] > BLOCAGE_SECONDES) {
        $t = ['n' => 0, 'debut' => time()];
    }
    if ($t['n'] >= TENTATIVES_MAX) {
        pageProfil($valeurs, [], ['ancien' => 'Trop de tentatives. Réessayez dans quelques minutes.']);
        return;
    }

    $stmt = Flight::db()->prepare('SELECT password_hash FROM utilisateurs WHERE id = :id');
    $stmt->execute([':id' => (int) $u['id']]);
    $hash = (string) $stmt->fetchColumn();

    $erreurs = [];
    if ($ancien === '' || !password_verify($ancien, $hash)) {
        $erreurs['ancien'] = "L'ancien mot de passe est incorrect.";
        $t['n']++;
        $_SESSION['tentatives_profil'] = $t;
    }
    if (mb_strlen($nouveau) < MDP_MIN) {
        $erreurs['nouveau'] = 'Le nouveau mot de passe doit contenir au moins ' . MDP_MIN . ' caractères.';
    } elseif (strlen($nouveau) > MDP_MAX_OCTETS) {
        $erreurs['nouveau'] = 'Le nouveau mot de passe est trop long (' . MDP_MAX_OCTETS . ' octets maximum).';
    } elseif ($ancien !== '' && $nouveau === $ancien) {
        $erreurs['nouveau'] = "Le nouveau mot de passe doit être différent de l'ancien.";
    } elseif ($nouveau !== $confirmer) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne correspondent pas.';
    }

    if ($erreurs) {
        pageProfil($valeurs, [], $erreurs);
        return;
    }

    $stmt = Flight::db()->prepare('UPDATE utilisateurs SET password_hash = :hash WHERE id = :id');
    $stmt->execute([':hash' => password_hash($nouveau, PASSWORD_DEFAULT), ':id' => (int) $u['id']]);

    unset($_SESSION['tentatives_profil']);
    session_regenerate_id(true);   // nouvel identifiant de session après un changement sensible
    $_SESSION['flash'] = 'Mot de passe modifié.';
    Flight::redirect('/profil');
})->addMiddleware($connecteProfil);