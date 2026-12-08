<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'CMJN') ?></title>
</head>
<body>
    <nav><a href="/clients">Clients</a></nav>

    <?php if (!empty($_SESSION['flash'])): ?>
        <p role="status"><?= e($_SESSION['flash']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <main><?= $content ?></main>
</body>
</html>