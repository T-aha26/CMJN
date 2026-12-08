<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'CMJN') ?></title>
</head>
<body>
    <?php $u = utilisateurCourant(); ?>
    <nav>
        <a href="/">CMJN</a>
        <?php if ($u): ?>
            <a href="/clients">Clients</a>
            <a href="/produits">Produits</a>
            <a href="/commandes">Commandes</a>
            <span><?= e($u['name']) ?> (<?= e($u['role']) ?>)</span>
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
</body>
</html>