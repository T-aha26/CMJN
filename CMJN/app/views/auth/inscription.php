<h1>Inscription</h1>

<?php if ($erreurs): ?>
    <div role="alert">
        <p>Le formulaire contient des erreurs :</p>
        <ul>
            <?php foreach ($erreurs as $message): ?>
                <li><?= e($message) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="/inscription">
    <p>
        <label for="name">Nom *</label><br>
        <input id="name" name="name" type="text" maxlength="100" required
               value="<?= e($valeurs['name']) ?>">
    </p>
    <p>
        <label for="email">E-mail *</label><br>
        <input id="email" name="email" type="email" required autocomplete="username"
               value="<?= e($valeurs['email']) ?>">
    </p>
    <p>
        <label for="password">Mot de passe * (8 caractères minimum)</label><br>
        <input id="password" name="password" type="password" required autocomplete="new-password">
    </p>
    <p>
        <label for="password_confirm">Confirmer le mot de passe *</label><br>
        <input id="password_confirm" name="password_confirm" type="password" required autocomplete="new-password">
    </p>
    <p><button type="submit">Créer mon compte</button></p>
</form>

<p>Déjà inscrit ? <a href="/connexion">Se connecter</a></p>