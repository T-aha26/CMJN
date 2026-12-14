<!doctype html>
<html lang="<?= e($langue ?? 'fr') ?>">
    
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'CMJN') ?> · CMJN</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&amp;family=Poppins:wght@600;700&amp;display=swap">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <?php
    $u = utilisateurCourant();

$preferences = $u
    ? preferencesUtilisateur((int) $u['id'])
    : ['language' => 'fr'];

$langue = in_array($preferences['language'] ?? 'fr', ['fr', 'en'], true)
    ? $preferences['language']
    : 'fr';

$textes = [
    'fr' => [
        'navigation' => 'Navigation principale',
        'clients' => 'Clients',
        'produits' => 'Produits',
        'commandes' => 'Commandes',
        'tableau' => 'Tableau de bord',
        'corbeille' => 'Corbeille',
        'journal' => 'Journal',
        'utilisateurs' => 'Utilisateurs',
        'connexion' => 'Connexion',
        'inscription' => 'Inscription',
        'deconnexion' => 'Déconnexion',
        'succes' => 'Succès',
        'attention' => 'Attention',
        'envoi' => 'Envoi en cours…',
        'pied' => 'Chaque commande, en couleurs.',
    ],
    'en' => [
        'navigation' => 'Main navigation',
        'clients' => 'Customers',
        'produits' => 'Products',
        'commandes' => 'Orders',
        'tableau' => 'Dashboard',
        'corbeille' => 'Recycle bin',
        'journal' => 'Activity log',
        'utilisateurs' => 'Users',
        'connexion' => 'Log in',
        'inscription' => 'Sign up',
        'deconnexion' => 'Log out',
        'succes' => 'Success',
        'attention' => 'Warning',
        'envoi' => 'Sending…',
        'pied' => 'Every order, in colors.',
    ],
];

$t = $textes[$langue];

$chemin = (string) parse_url((string) Flight::request()->url, PHP_URL_PATH);
$actif = fn(string $debut) => str_starts_with($chemin, $debut)
    ? ' aria-current="page"'
    : '';
    ?>
    <header class="entete">
        <div class="entete-contenu">
            <a class="logo" href="/" aria-label="CMJN, accueil">
                <svg width="64" height="16" viewBox="0 0 64 16" aria-hidden="true" focusable="false">
                    <circle cx="8"  cy="8" r="7" fill="#00AEEF" stroke="#1A1A1A"/>
                    <circle cx="24" cy="8" r="7" fill="#EC008C" stroke="#1A1A1A"/>
                    <circle cx="40" cy="8" r="7" fill="#FFF200" stroke="#1A1A1A"/>
                    <circle cx="56" cy="8" r="7" fill="#1A1A1A" stroke="#1A1A1A"/>
                </svg>
                <span>CMJN</span>
            </a>
            <nav aria-label="<?= e($t['navigation']) ?>" class="menu">
                <?php if ($u): ?>
                    <?php if (aRole('gestionnaire', 'admin')): ?><a href="/clients"<?= $actif('/clients') ?>><?= e($t['clients']) ?></a><?php endif; ?>
                    <a href="/produits"<?= $actif('/produits') ?>><?= e($t['produits']) ?></a>
                    <a href="/commandes"<?= $actif('/commandes') ?>><?= e($t['commandes']) ?></a>
                    <a href="/tableau-de-bord"<?= $actif('/tableau-de-bord') ?>><?= e($t['tableau']) ?></a>
                    <?php if (aRole('admin')): ?>
    <a href="/corbeille"<?= $actif('/corbeille') ?>><?= e($t['corbeille']) ?></a>
    <a href="/admin/journal"<?= $actif('/admin/journal') ?>><?= e($t['journal']) ?></a>
    <a href="/admin/utilisateurs"<?= $actif('/admin/utilisateurs') ?>><?= e($t['utilisateurs']) ?></a>
<?php endif; ?>
                    <a href="/profil"<?= $actif('/profil') ?>><?= e($u['name']) ?> (<?= e($u['role']) ?>)</a>
                    <form method="post" action="/deconnexion">
                        <button type="submit"><?= e($t['deconnexion']) ?></button>
                    </form>
                <?php else: ?>
                    <a href="/connexion"<?= $actif('/connexion') ?>><?= e($t['connexion']) ?></a>
                    <a href="/inscription"<?= $actif('/inscription') ?>><?= e($t['inscription']) ?></a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <?php if (!empty($_SESSION['flash']) || !empty($_SESSION['flash_erreur'])): ?>
        <div class="entete-contenu">
            <?php if (!empty($_SESSION['flash'])): ?>
                <p role="status" class="message message-succes"><strong>✔ <?= e($t['succes']) ?> :</strong> <?= e($_SESSION['flash']) ?></p>
                <?php unset($_SESSION['flash']); ?>
            <?php endif; ?>
            <?php if (!empty($_SESSION['flash_erreur'])): ?>
                <p role="alert" class="message message-attention"><strong>⚠ <?= e($t['attention']) ?> :</strong> <?= e($_SESSION['flash_erreur']) ?></p>
                <?php unset($_SESSION['flash_erreur']); ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <main><?= $content ?></main>

    <footer class="pied">CMJN · Chaque commande, en couleurs.</footer>

    <script>
    // Protection contre le double envoi : au premier envoi d'un formulaire POST,
    // le bouton est désactivé ; un second clic ne renvoie pas la requête.
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (ev.defaultPrevented || form.method.toLowerCase() !== 'post') { return; }  // ex. confirm() refusé
        if (form.dataset.envoye === '1') { ev.preventDefault(); return; }
        form.dataset.envoye = '1';
        form.querySelectorAll('button[type="submit"]').forEach(function (b) {
            b.disabled = true;
            b.dataset.texte = b.textContent;
            b.textContent = 'Envoi en cours…';
        });
    });
    // Bouton « Précédent » du navigateur : on remet le formulaire dans son état normal
    window.addEventListener('pageshow', function (ev) {
        if (!ev.persisted) { return; }
        document.querySelectorAll('form[data-envoye]').forEach(function (f) {
            delete f.dataset.envoye;
            f.querySelectorAll('button[type="submit"]').forEach(function (b) {
                b.disabled = false;
                if (b.dataset.texte) { b.textContent = b.dataset.texte; }
            });
        });
    });
    </script>
</body>
 <footer class="pied">CMJN · <?= e($t['pied']) ?></footer>
</html>