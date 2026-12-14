<?= filAriane(['Mon profil' => null]) ?>
<h1>Mon profil</h1>

<p>Rôle : <strong><?= e($utilisateur['role']) ?></strong> (non modifiable depuis cette page)</p>

<h2>Mes informations</h2>
<?= resumeErreurs($erreursInfos) ?>
<form method="post" action="/profil">
    <p>
        <label for="name">Nom *</label><br>
        <input id="name" name="name" type="text" maxlength="100" required
               value="<?= e($valeurs['name']) ?>"<?= attrErreur($erreursInfos, 'name') ?>>
        <?= erreurChamp($erreursInfos, 'name') ?>
    </p>
    <p>
        <label for="email">E-mail *</label><br>
        <input id="email" name="email" type="email" maxlength="150" required autocomplete="username"
               value="<?= e($valeurs['email']) ?>"<?= attrErreur($erreursInfos, 'email') ?>>
        <?= erreurChamp($erreursInfos, 'email') ?>
    </p>
    <p><button type="submit">Enregistrer</button></p>
</form>

<h2>Mes préférences</h2>

<form method="post" action="/profil/preferences">
    <p>
        <label for="language">Langue de l'interface</label><br>
        <select id="language" name="language">
            <option value="fr" <?= ($preferences['language'] ?? 'fr') === 'fr' ? 'selected' : '' ?>>
                Français
            </option>
            <option value="en" <?= ($preferences['language'] ?? 'fr') === 'en' ? 'selected' : '' ?>>
                English
            </option>
        </select>
    </p>

    <p>
        <label>
            <input type="checkbox" name="notifications_enabled" value="1"
                <?= !empty($preferences['notifications_enabled']) ? 'checked' : '' ?>>
            Activer les notifications
        </label>
    </p>

    <p><button type="submit">Enregistrer mes préférences</button></p>
</form>

<h2>Changer mon mot de passe</h2>
<?= resumeErreurs($erreursMdp) ?>
<form method="post" action="/profil/mot-de-passe">
    <p>
        <label for="ancien">Ancien mot de passe *</label><br>
        <input id="ancien" name="ancien" type="password" required autocomplete="current-password"<?= attrErreur($erreursMdp, 'ancien') ?>>
        <?= erreurChamp($erreursMdp, 'ancien') ?>
    </p>
    <p>
        <label for="nouveau">Nouveau mot de passe * (8 caractères minimum)</label><br>
        <input id="nouveau" name="nouveau" type="password" required minlength="8" maxlength="72"
               autocomplete="new-password"<?= attrErreur($erreursMdp, 'nouveau') ?>>
        <?= erreurChamp($erreursMdp, 'nouveau') ?>
    </p>
    <p>
        <label for="confirmation">Confirmer le nouveau mot de passe *</label><br>
        <input id="confirmation" name="confirmation" type="password" required
               autocomplete="new-password"<?= attrErreur($erreursMdp, 'confirmation') ?>>
        <?= erreurChamp($erreursMdp, 'confirmation') ?>
    </p>
    <p><button type="submit">Changer le mot de passe</button></p>
</form>