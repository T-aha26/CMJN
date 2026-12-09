<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'CMJN') ?></title>
        <style>
        /* Erreur = texte "Erreur :" + bordure + couleur (jamais la couleur seule) */
        .erreur { display: block; color: #B00020; font-size: 0.9em; margin-top: 0.2em; }
        [aria-invalid="true"] { border: 2px solid #B00020; }
        .resume-erreurs { border-left: 4px solid #B00020; padding: 0.2em 0.8em; margin-bottom: 1em; }
    </style>
</head>
<body>
    <?php $u = utilisateurCourant(); ?>
    <nav>
        <a href="/">CMJN</a>
        <?php if ($u): ?>
            <a href="/clients">Clients</a>
            <a href="/produits">Produits</a>
            <a href="/commandes">Commandes</a>
            <?php if (aRole('admin')): ?><a href="/corbeille">Corbeille</a><?php endif; ?>
            <a href="/tableau-de-bord">Tableau de bord</a>
            <a href="/profil"><?= e($u['name']) ?> (<?= e($u['role']) ?>)</a>
            <form method="post" action="/deconnexion" style="display:inline">
                <button type="submit">Déconnexion</button>
            </form>
        <?php else: ?>
            <a href="/connexion">Connexion</a>
            <a href="/inscription">Inscription</a>
        <?php endif; ?>
    </nav>

    <?php if (!empty($_SESSION['flash'])): ?>
        <p role="status"><?= e($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <main><?= $content ?></main>
        <script>
    // Double envoi : au premier envoi d'un formulaire POST, le bouton est désactivé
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
    // Bouton « Précédent » du navigateur : on remet le formulaire en état normal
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
</html>