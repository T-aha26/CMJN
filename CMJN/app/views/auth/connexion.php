<h1>Connexion</h1>

<?php if (!empty($erreurs['general'])): ?>
    <div role="alert"><p><?= e($erreurs['general']) ?></p></div>
<?php endif; ?>

<form method="post" action="/connexion">
    <p>
        <label for="email">E-mail</label><br>
        <input id="email" name="email" type="email" required autocomplete="username"
               value="<?= e($valeurs['email']) ?>">
    </p>
    <p>
        <label for="password">Mot de passe</label><br>
        <input id="password" name="password" type="password" required autocomplete="current-password">
    </p>
    <p><button type="submit">Se connecter</button></p>
</form>
<p>
    <a href="/mot-de-passe-oublie">Mot de passe oublié ?</a>
</p>

<p>Pas encore de compte ? <a href="/inscription">S'inscrire</a></p>

<form method="post" action="/renvoyer-verification">
    <label for="email-verification">Renvoyer le lien de vérification</label>
    <input
        type="email"
        id="email-verification"
        name="email"
        placeholder="Votre adresse e-mail"
        required
    >
    <button type="submit">Renvoyer le lien</button>
</form>