<h1>Inscription</h1>

<?= resumeErreurs($erreurs) ?>

<form method="post" action="/inscription">
    <p>
        <label for="name">Nom *</label><br>
        <input id="name" name="name" type="text" maxlength="100" required
               value="<?= e($valeurs['name']) ?>"<?= attrErreur($erreurs, 'name') ?>>
        <?= erreurChamp($erreurs, 'name') ?>
    </p>
    <p>
        <label for="email">E-mail *</label><br>
        <input id="email" name="email" type="email" maxlength="150" required autocomplete="username"
               value="<?= e($valeurs['email']) ?>"<?= attrErreur($erreurs, 'email') ?>>
        <?= erreurChamp($erreurs, 'email') ?>
    </p>
    <p>
        <label for="password">Mot de passe * (8 caractères minimum)</label><br>
        <input id="password" name="password" type="password" required minlength="8" maxlength="72"
               autocomplete="new-password"<?= attrErreur($erreurs, 'password') ?>>
        <?= erreurChamp($erreurs, 'password') ?>
    </p>
    <p>
        <label for="password_confirm">Confirmer le mot de passe *</label><br>
        <input id="password_confirm" name="password_confirm" type="password" required
               autocomplete="new-password"<?= attrErreur($erreurs, 'password_confirm') ?>>
        <?= erreurChamp($erreurs, 'password_confirm') ?>
    </p>
    <p><button type="submit">Créer mon compte</button></p>
</form>

<p>Déjà inscrit ? <a href="/connexion">Se connecter</a></p>