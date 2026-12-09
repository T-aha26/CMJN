<?php

const MDP_MIN           = 8;    // longueur minimale du mot de passe (caractères)
const MDP_MAX_OCTETS    = 72;   // limite de bcrypt (octets)
const TENTATIVES_MAX    = 5;    // échecs de connexion autorisés
const BLOCAGE_SECONDES  = 300;  // durée de la fenêtre de blocage

// ---------- Fonctions utilitaires ----------

// Redirige et arrête tout : une route protégée ne doit jamais s'exécuter après
function rediriger(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

// Utilisateur connecté, relu en base à chaque requête
// (un compte désactivé ou un rôle modifié s'applique immédiatement)
function utilisateurCourant(): ?array
{
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }

    $cache = null;
    $id = $_SESSION['user_id'] ?? null;
    if ($id) {
        $stmt = Flight::db()->prepare(
            'SELECT id, name, email, role
             FROM utilisateurs
             WHERE id = :id AND is_active = 1 AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);
        $cache = $stmt->fetch() ?: null;
    }
    return $cache;
}

// Vrai si l'utilisateur connecté a l'un des rôles donnés (sert à l'affichage)
function aRole(string ...$roles): bool
{
    $u = utilisateurCourant();
    return $u !== null && in_array($u['role'], $roles, true);
}

function connecter(int $idUtilisateur): void
{
    session_regenerate_id(true);   // nouvel identifiant : évite la fixation de session
    $_SESSION['user_id'] = $idUtilisateur;
}

// ---------- Middlewares ----------

function exigerConnexion(): callable
{
    return function () {
        if (!utilisateurCourant()) {
            $_SESSION['flash_erreur'] = 'Veuillez vous connecter pour accéder à cette page.';
            rediriger('/connexion');
        }
    };
}

function exigerRole(string ...$rolesAutorises): callable
{
    return function () use ($rolesAutorises) {
        $u = utilisateurCourant();
        if (!$u) {
            $_SESSION['flash_erreur'] = 'Veuillez vous connecter pour accéder à cette page.';
            rediriger('/connexion');
        }
        if (!in_array($u['role'], $rolesAutorises, true)) {
            page403();
        }
    };
}

function pageAuth(string $vue, string $titre, array $valeurs, array $erreurs): void
{
    Flight::render("auth/$vue", ['valeurs' => $valeurs, 'erreurs' => $erreurs], 'content');
    Flight::render('layout', ['title' => $titre]);
}

// ---------- Inscription ----------

Flight::route('GET /inscription', function () {
    if (utilisateurCourant()) {
        rediriger('/clients');
    }
    pageAuth('inscription', 'Inscription', ['name' => '', 'email' => ''], []);
});

Flight::route('POST /inscription', function () {
    $in           = Flight::request()->data->getData();
    $name         = trim((string) ($in['name'] ?? ''));
    $email        = strtolower(trim((string) ($in['email'] ?? '')));
    $mdp          = (string) ($in['password'] ?? '');
    $confirmation = (string) ($in['password_confirm'] ?? '');

    $erreurs = [];
    if ($name === '' || mb_strlen($name) > 100) {
        $erreurs['name'] = 'Le nom est obligatoire (100 caractères maximum).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $erreurs['email'] = "L'adresse e-mail est invalide.";
    }
    if (mb_strlen($mdp) < MDP_MIN) {
        $erreurs['password'] = 'Le mot de passe doit contenir au moins ' . MDP_MIN . ' caractères.';
    } elseif (strlen($mdp) > MDP_MAX_OCTETS) {
        $erreurs['password'] = 'Le mot de passe est trop long (' . MDP_MAX_OCTETS . ' octets maximum).';
    } elseif ($mdp !== $confirmation) {
        $erreurs['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
    }

    if ($erreurs) {
        pageAuth('inscription', 'Inscription', ['name' => $name, 'email' => $email], $erreurs);
        return;
    }

    // Tout nouveau compte reçoit le rôle le plus bas
    $stmt = Flight::db()->prepare(
        "INSERT INTO utilisateurs (name, email, password_hash, role)
         VALUES (:name, :email, :hash, 'utilisateur')"
    );
    try {
        $stmt->execute([
            ':name'  => $name,
            ':email' => $email,
            ':hash'  => password_hash($mdp, PASSWORD_DEFAULT),
        ]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) !== 19) {   // 19 = contrainte SQLite (UNIQUE)
            throw $e;
        }
        pageAuth('inscription', 'Inscription', ['name' => $name, 'email' => $email],
                 ['email' => 'Un compte existe déjà avec cette adresse e-mail.']);
        return;
    }

    connecter((int) Flight::db()->lastInsertId());
    $_SESSION['flash'] = 'Bienvenue ! Votre compte a été créé.';
    rediriger('/clients');
});

// ---------- Connexion ----------

Flight::route('GET /connexion', function () {
    if (utilisateurCourant()) {
        rediriger('/clients');
    }
    pageAuth('connexion', 'Connexion', ['email' => ''], []);
});

Flight::route('POST /connexion', function () {
    $in    = Flight::request()->data->getData();
    $email = strtolower(trim((string) ($in['email'] ?? '')));
    $mdp   = (string) ($in['password'] ?? '');

    // Limite de tentatives (compteur en session)
    $t = $_SESSION['tentatives'] ?? ['n' => 0, 'debut' => time()];
    if (time() - $t['debut'] > BLOCAGE_SECONDES) {
        $t = ['n' => 0, 'debut' => time()];
    }
    if ($t['n'] >= TENTATIVES_MAX) {
        pageAuth('connexion', 'Connexion', ['email' => $email],
                 ['general' => 'Trop de tentatives. Réessayez dans quelques minutes.']);
        return;
    }

    $stmt = Flight::db()->prepare(
        'SELECT id, password_hash FROM utilisateurs
         WHERE email = :email AND is_active = 1 AND deleted_at IS NULL'
    );
    $stmt->execute([':email' => $email]);
    $u = $stmt->fetch();

    if ($u) {
        $ok = password_verify($mdp, $u['password_hash']);
    } else {
        password_hash($mdp, PASSWORD_DEFAULT);  // temps de réponse comparable si l'e-mail n'existe pas
        $ok = false;
    }

    if (!$ok) {
        $t['n']++;
        $_SESSION['tentatives'] = $t;
        // Même message que l'e-mail existe ou non : on ne révèle rien
        pageAuth('connexion', 'Connexion', ['email' => $email],
                 ['general' => 'E-mail ou mot de passe incorrect.']);
        return;
    }

    unset($_SESSION['tentatives']);
    connecter((int) $u['id']);
    $_SESSION['flash'] = 'Connexion réussie.';
    rediriger('/clients');
});

// ---------- Déconnexion (en POST, pour qu'un simple lien ne puisse pas déconnecter) ----------

Flight::route('POST /deconnexion', function () {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    rediriger('/');
});