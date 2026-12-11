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


// ---------- Vérification d'adresse e-mail ----------

function envoyerLienVerification(
    int $idUtilisateur,
    string $email,
    string $purpose = 'account'
): void {
    if (!in_array($purpose, ['account', 'email_change'], true)) {
        throw new InvalidArgumentException('Type de vérification invalide.');
    }

    $db = Flight::db();

    // Invalider les anciens liens non utilisés du même type.
    $stmt = $db->prepare(
        "DELETE FROM email_verification_tokens
         WHERE user_id = :id AND purpose = :purpose AND used_at IS NULL"
    );
    $stmt->execute([
        ':id' => $idUtilisateur,
        ':purpose' => $purpose
    ]);

    // Générer un jeton aléatoire et ne stocker que son empreinte.
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiration = gmdate('Y-m-d H:i:s', time() + 1800);

    $stmt = $db->prepare(
        "INSERT INTO email_verification_tokens
         (user_id, token_hash, purpose, expires_at)
         VALUES (:id, :hash, :purpose, :expiration)"
    );
    $stmt->execute([
        ':id' => $idUtilisateur,
        ':hash' => $tokenHash,
        ':purpose' => $purpose,
        ':expiration' => $expiration
    ]);

    // Courrier simulé dans storage/mail.log.
    $dossier = dirname(__DIR__) . '/storage';

    if (!is_dir($dossier) && !mkdir($dossier, 0700, true) && !is_dir($dossier)) {
        throw new RuntimeException("Impossible de créer le dossier de stockage.");
    }

    $lien = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
        . '/verifier-email?token=' . urlencode($token);

    $contenu = '[' . gmdate('Y-m-d H:i:s') . '] '
        . 'Destinataire : ' . $email . PHP_EOL
        . 'Objet : ' . $purpose . PHP_EOL
        . 'Lien : ' . $lien . PHP_EOL
        . 'Expiration : ' . $expiration . ' UTC' . PHP_EOL
        . '----------------------------------------' . PHP_EOL;

    if (file_put_contents(
        $dossier . '/mail.log',
        $contenu,
        FILE_APPEND | LOCK_EX
    ) === false) {
        throw new RuntimeException("Impossible d'enregistrer le courrier simulé.");
    }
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

    $idUtilisateur = (int) Flight::db()->lastInsertId();

envoyerLienVerification($idUtilisateur, $email, 'account');

$_SESSION['flash'] = 'Compte créé ! Consultez votre boîte mail pour vérifier votre adresse e-mail.';
rediriger('/connexion');
});


// ---------- Vérification de l'adresse e-mail ----------


// ---------- Vérification de l'adresse e-mail ----------

Flight::route('GET /verifier-email', function () {
    $token = (string) ($_GET['token'] ?? '');

    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        $_SESSION['flash'] = 'Lien de vérification invalide ou expiré.';
        rediriger('/connexion');
        return;
    }

    $db = Flight::db();
    $maintenant = gmdate('Y-m-d H:i:s');

    $stmt = $db->prepare(
        "SELECT id, user_id, purpose
         FROM email_verification_tokens
         WHERE token_hash = :hash
           AND purpose IN ('account', 'email_change')
           AND used_at IS NULL
           AND expires_at > :maintenant"
    );
    $stmt->execute([
        ':hash' => hash('sha256', $token),
        ':maintenant' => $maintenant
    ]);

    $verification = $stmt->fetch();

    if (!$verification) {
        $_SESSION['flash'] = 'Lien de vérification invalide ou expiré.';
        rediriger('/connexion');
        return;
    }

    $db->beginTransaction();

    try {
        $stmt = $db->prepare(
            "UPDATE email_verification_tokens
             SET used_at = :maintenant
             WHERE id = :id AND used_at IS NULL"
        );
        $stmt->execute([
            ':maintenant' => $maintenant,
            ':id' => $verification['id']
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Lien déjà utilisé.');
        }

        if ($verification['purpose'] === 'account') {
    $stmt = $db->prepare(
        "UPDATE utilisateurs
         SET email_verified_at = :maintenant
         WHERE id = :id"
    );
    $stmt->execute([
        ':maintenant' => $maintenant,
        ':id' => $verification['user_id']
    ]);
} else {
    $stmt = $db->prepare(
        'SELECT new_email FROM pending_email_changes WHERE user_id = :id'
    );
    $stmt->execute([':id' => $verification['user_id']]);
    $nouvelEmail = $stmt->fetchColumn();

    if (!$nouvelEmail) {
        throw new RuntimeException('Aucune adresse en attente.');
    }

    $stmt = $db->prepare(
        'UPDATE utilisateurs SET email = :email WHERE id = :id'
    );
    $stmt->execute([
        ':email' => $nouvelEmail,
        ':id' => $verification['user_id']
    ]);

    $stmt = $db->prepare(
        'DELETE FROM pending_email_changes WHERE user_id = :id'
    );
    $stmt->execute([':id' => $verification['user_id']]);
}
        $db->commit();
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }

    $_SESSION['flash'] = 'Adresse e-mail vérifiée ! Vous pouvez maintenant vous connecter.';
    rediriger('/connexion');
});

// ---------- Renvoi du lien de vérification ----------

Flight::route('POST /renvoyer-verification', function () {
    $in = Flight::request()->data->getData();
    $email = strtolower(trim((string) ($in['email'] ?? '')));

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $stmt = Flight::db()->prepare(
            'SELECT id, email, email_verified_at
             FROM utilisateurs
             WHERE email = :email AND is_active = 1 AND deleted_at IS NULL'
        );
        $stmt->execute([':email' => $email]);
        $u = $stmt->fetch();

        if ($u && empty($u['email_verified_at'])) {
            envoyerLienVerification((int) $u['id'], $u['email'], 'account');
        }
    }

    $_SESSION['flash'] = 'Si cette adresse correspond à un compte non vérifié, un nouveau lien a été envoyé.';
    rediriger('/connexion');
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
        'SELECT id, password_hash, email_verified_at FROM utilisateurs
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

    // On ne stocke ni l'e-mail saisi ni le mot de passe.
    journaliserAction('connexion_echouee', 'authentification');

    // Même message que l'e-mail existe ou non : on ne révèle rien.
    pageAuth('connexion', 'Connexion', ['email' => $email],
             ['general' => 'E-mail ou mot de passe incorrect.']);
    return;
}
if (empty($u['email_verified_at'])) {
    pageAuth('connexion', 'Connexion', ['email' => $email], [
        'general' => 'Veuillez vérifier votre adresse e-mail avant de vous connecter.'
    ]);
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


function autoriserTentativeReinitialisation(PDO $db, string $cle): bool
{
    $maximum = 3;
    $duree = 900; // 15 minutes
    $maintenant = time();

    $stmt = $db->prepare(
        'SELECT attempts, window_started_at
         FROM password_reset_rate_limits
         WHERE rate_key = :cle'
    );
    $stmt->execute([':cle' => $cle]);
    $limite = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($limite && ($maintenant - (int) $limite['window_started_at']) < $duree) {
        if ((int) $limite['attempts'] >= $maximum) {
            return false;
        }

        $update = $db->prepare(
            'UPDATE password_reset_rate_limits
             SET attempts = attempts + 1
             WHERE rate_key = :cle'
        );
        $update->execute([':cle' => $cle]);

        return true;
    }

    $insert = $db->prepare(
        'INSERT INTO password_reset_rate_limits
            (rate_key, attempts, window_started_at)
         VALUES (:cle, 1, :debut)
         ON CONFLICT(rate_key) DO UPDATE SET
            attempts = 1,
            window_started_at = excluded.window_started_at'
    );
    $insert->execute([
        ':cle' => $cle,
        ':debut' => $maintenant,
    ]);

    return true;
}


// ---------- Mot de passe oublié ----------


// ---------- Mot de passe oublié ----------

Flight::route('GET /mot-de-passe-oublie', function () {
    if (utilisateurCourant()) {
        rediriger('/clients');
    }

    pageAuth('mot-de-passe-oublie', 'Mot de passe oublié', [
        'email' => ''
    ], []);
});

Flight::route('POST /mot-de-passe-oublie', function () {
    if (utilisateurCourant()) {
        rediriger('/clients');
    }

    $in = Flight::request()->data->getData();
    $email = strtolower(trim((string) ($in['email'] ?? '')));

    $message = 'Si un compte correspond à cette adresse, un lien de réinitialisation sera envoyé.';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $_SESSION['flash'] = $message;
        rediriger('/mot-de-passe-oublie');
    }

    $db = Flight::db();

    // Limitation par adresse e-mail et adresse IP
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';

    $cles = [
        hash('sha256', 'email:' . $email),
        hash('sha256', 'ip:' . $ip),
    ];

    foreach ($cles as $cle) {
        if (!autoriserTentativeReinitialisation($db, $cle)) {
            $_SESSION['flash'] = $message;
            rediriger('/mot-de-passe-oublie');
        }
    }

    $stmt = $db->prepare(
        'SELECT id FROM utilisateurs
         WHERE email = :email
         AND is_active = 1
         AND deleted_at IS NULL'
    );
    $stmt->execute([':email' => $email]);
    $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($utilisateur) {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiration = gmdate('Y-m-d H:i:s', time() + 1800);

        // Invalider les anciens liens non utilisés
        $ancien = $db->prepare(
            'UPDATE password_reset_tokens
             SET used_at = datetime(\'now\')
             WHERE user_id = :user_id AND used_at IS NULL'
        );
        $ancien->execute([':user_id' => $utilisateur['id']]);

        // Enregistrer uniquement l'empreinte du nouveau jeton
        $insert = $db->prepare(
            'INSERT INTO password_reset_tokens
                (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)'
        );

        $insert->execute([
            ':user_id' => $utilisateur['id'],
            ':token_hash' => $tokenHash,
            ':expires_at' => $expiration,
        ]);

        // Envoi simulé dans un fichier privé
        $dossier = dirname(__DIR__) . '/storage';

        if (!is_dir($dossier) && !mkdir($dossier, 0700, true) && !is_dir($dossier)) {
            throw new RuntimeException("Impossible de créer le dossier de stockage.");
        }

        $lien = 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')
            . '/reinitialiser-mot-de-passe?token=' . urlencode($token);

        $contenu = '[' . gmdate('Y-m-d H:i:s') . '] '
            . 'Destinataire : ' . $email . PHP_EOL
            . 'Lien : ' . $lien . PHP_EOL
            . '----------------------------------------' . PHP_EOL;

        $fichier = $dossier . '/mail.log';

        if (file_put_contents($fichier, $contenu, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException("Impossible d'enregistrer le courrier simulé.");
        }
    }

    $_SESSION['flash'] = $message;
    rediriger('/mot-de-passe-oublie');
});


// ---------- Affichage du formulaire de réinitialisation ----------

Flight::route('GET /reinitialiser-mot-de-passe', function () {
    $token = (string) ($_GET['token'] ?? '');

    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        $_SESSION['flash_erreur'] = 'Ce lien est invalide ou a expiré.';
        rediriger('/mot-de-passe-oublie');
    }

    $stmt = Flight::db()->prepare(
        'SELECT id FROM password_reset_tokens
         WHERE token_hash = :hash
         AND used_at IS NULL
         AND expires_at > datetime(\'now\')'
    );

    $stmt->execute([
        ':hash' => hash('sha256', $token),
    ]);

    $jeton = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$jeton) {
        $_SESSION['flash_erreur'] = 'Ce lien est invalide ou a expiré.';
        rediriger('/mot-de-passe-oublie');
    }

    pageAuth(
        'reinitialiser-mot-de-passe',
        'Réinitialiser le mot de passe',
        ['token' => $token],
        []
    );
});


// ---------- Enregistrement du nouveau mot de passe ----------

Flight::route('POST /reinitialiser-mot-de-passe', function () {
    $in = Flight::request()->data->getData();

    $token = (string) ($in['token'] ?? '');
    $mdp = (string) ($in['password'] ?? '');
    $confirmation = (string) ($in['password_confirm'] ?? '');

    $erreurs = [];

    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        $_SESSION['flash_erreur'] = 'Ce lien est invalide ou a expiré.';
        rediriger('/mot-de-passe-oublie');
    }

    if (mb_strlen($mdp) < MDP_MIN) {
        $erreurs['password'] = 'Le mot de passe doit contenir au moins ' . MDP_MIN . ' caractères.';
    } elseif (strlen($mdp) > MDP_MAX_OCTETS) {
        $erreurs['password'] = 'Le mot de passe est trop long (' . MDP_MAX_OCTETS . ' octets maximum).';
    } elseif ($mdp !== $confirmation) {
        $erreurs['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
    }

    if ($erreurs) {
        pageAuth(
            'reinitialiser-mot-de-passe',
            'Réinitialiser le mot de passe',
            ['token' => $token],
            $erreurs
        );
        return;
    }

    $db = Flight::db();

    try {
        $db->beginTransaction();

        $stmt = $db->prepare(
            'SELECT id, user_id FROM password_reset_tokens
             WHERE token_hash = :hash
             AND used_at IS NULL
             AND expires_at > datetime(\'now\')'
        );

        $stmt->execute([
            ':hash' => hash('sha256', $token),
        ]);

        $jeton = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$jeton) {
            $db->rollBack();
            $_SESSION['flash_erreur'] = 'Ce lien est invalide ou a expiré.';
            rediriger('/mot-de-passe-oublie');
        }

        $update = $db->prepare(
            'UPDATE utilisateurs
             SET password_hash = :hash
             WHERE id = :user_id'
        );

        $update->execute([
            ':hash' => password_hash($mdp, PASSWORD_DEFAULT),
            ':user_id' => $jeton['user_id'],
        ]);

        // Invalider tous les liens de réinitialisation de ce compte
        $utiliser = $db->prepare(
            'UPDATE password_reset_tokens
             SET used_at = datetime(\'now\')
             WHERE user_id = :user_id AND used_at IS NULL'
        );

        $utiliser->execute([
            ':user_id' => $jeton['user_id'],
        ]);

        $db->commit();

        $_SESSION['flash'] = 'Votre mot de passe a été modifié avec succès.';
        rediriger('/connexion');

    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $e;
    }
});
