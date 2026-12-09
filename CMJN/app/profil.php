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

// ---------- Affichage ----------

Flight::route('GET /profil', function () {
    $u = utilisateurCourant();
    pageProfil(['name' => $u['name'], 'email' => $u['email']], [], []);
})->addMiddleware($connecteProfil);

// ---------- Modification du nom et de l'e-mail ----------
// Seuls « name » et « email » sont lus : un champ « role » envoyé dans la requête est ignoré.

Flight::route('POST /profil', function () {
    $u      = utilisateurCourant();
    $in     = Flight::request()->data->getData();
    $name   = trim((string) ($in['name'] ?? ''));
    $email  = strtolower(trim((string) ($in['email'] ?? '')));

    $erreurs = [];
    if ($name === '' || mb_strlen($name) > 100) {
        $erreurs['name'] = 'Le nom est obligatoire (100 caractères maximum).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $erreurs['email'] = "L'adresse e-mail est invalide.";
    } else {
        $stmt = Flight::db()->prepare('SELECT 1 FROM utilisateurs WHERE email = :email AND id <> :id');
        $stmt->execute([':email' => $email, ':id' => (int) $u['id']]);
        if ($stmt->fetchColumn()) {
            $erreurs['email'] = 'Un compte existe déjà avec cette adresse e-mail.';
        }
    }

    if ($erreurs) {
        pageProfil(['name' => $name, 'email' => $email], $erreurs, []);
        return;
    }

    try {
        $stmt = Flight::db()->prepare('UPDATE utilisateurs SET name = :name, email = :email WHERE id = :id');
        $stmt->execute([':name' => $name, ':email' => $email, ':id' => (int) $u['id']]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) !== 19) {   // 19 = contrainte UNIQUE (course entre deux requêtes)
            throw $e;
        }
        pageProfil(['name' => $name, 'email' => $email], ['email' => 'Un compte existe déjà avec cette adresse e-mail.'], []);
        return;
    }

    $_SESSION['flash'] = 'Profil mis à jour.';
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