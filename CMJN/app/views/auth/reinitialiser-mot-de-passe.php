
<div class="auth-form">
    <p>Choisissez votre nouveau mot de passe.</p>

    <?= resumeErreurs($erreurs) ?>

    <form method="POST" action="/reinitialiser-mot-de-passe">
        <input
            type="hidden"
            name="token"
            value="<?= e($valeurs['token'] ?? '') ?>"
        >

        <div class="form-group">
            <label for="password">Nouveau mot de passe</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                maxlength="72"
                required
                autocomplete="new-password"
            >
            <?= erreurChamp($erreurs, 'password') ?>
        </div>

        <div class="form-group">
            <label for="password_confirm">Confirmer le nouveau mot de passe</label>
            <input
                type="password"
                id="password_confirm"
                name="password_confirm"
                minlength="8"
                maxlength="72"
                required
                autocomplete="new-password"
            >
            <?= erreurChamp($erreurs, 'password_confirm') ?>
        </div>

        <button type="submit">Modifier mon mot de passe</button>
    </form>
</div>
