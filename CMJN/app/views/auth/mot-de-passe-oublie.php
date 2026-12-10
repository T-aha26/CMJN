
<div class="auth-form">
    <p>Entrez votre adresse e-mail pour recevoir un lien de réinitialisation de votre mot de passe.</p>

    <?= resumeErreurs($erreurs) ?>

    <form method="POST" action="/mot-de-passe-oublie">
        <div class="form-group">
            <label for="email">Adresse e-mail</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= e($valeurs['email'] ?? '') ?>"
                maxlength="150"
                required
                autocomplete="email"
            >
            <?= erreurChamp($erreurs, 'email') ?>
        </div>

        <button type="submit">Envoyer le lien</button>
    </form>

    <p>
        <a href="/connexion">Retour à la connexion</a>
    </p>
</div>
