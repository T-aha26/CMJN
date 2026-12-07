<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title><?= htmlspecialchars($title ?? 'CMJN') ?></title>
</head>
<body>
    <nav><a href="/clients">Clients</a></nav>
    <main><?= $content ?></main>
</body>
</html>