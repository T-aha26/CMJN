<?= filAriane(['Clients' => urlListe('clients'), $titre => null]) ?>
<h1><?= e($titre) ?></h1>

<?= resumeErreurs($erreurs) ?>

<form method="post" action="<?= e($action) ?>">
    <p>
        <label for="name">Nom *</label><br>
        <input id="name" name="name" type="text" maxlength="100" required
               value="<?= e($client['name']) ?>"<?= attrErreur($erreurs, 'name') ?>>
        <?= erreurChamp($erreurs, 'name') ?>
    </p>
    <p>
        <label for="type">Type *</label><br>
        <select id="type" name="type" required<?= attrErreur($erreurs, 'type') ?>>
            <?php
            $types = ['particulier' => 'Particulier', 'etudiant' => 'Étudiant', 'entreprise' => 'Entreprise'];
            foreach ($types as $valeur => $libelle): ?>
                <option value="<?= $valeur ?>" <?= $client['type'] === $valeur ? 'selected' : '' ?>>
                    <?= $libelle ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= erreurChamp($erreurs, 'type') ?>
    </p>
    <p>
        <label for="phone">Téléphone</label><br>
        <input id="phone" name="phone" type="text" maxlength="20" inputmode="tel"
               value="<?= e($client['phone']) ?>"<?= attrErreur($erreurs, 'phone') ?>>
        <?= erreurChamp($erreurs, 'phone') ?>
    </p>
    <p>
        <label for="email">E-mail</label><br>
        <input id="email" name="email" type="email" maxlength="150"
               value="<?= e($client['email']) ?>"<?= attrErreur($erreurs, 'email') ?>>
        <?= erreurChamp($erreurs, 'email') ?>
    </p>
    <p>
        <label for="address">Adresse</label><br>
        <input id="address" name="address" type="text" maxlength="200"
               value="<?= e($client['address']) ?>"<?= attrErreur($erreurs, 'address') ?>>
        <?= erreurChamp($erreurs, 'address') ?>
    </p>
    <p>
        <button type="submit">Enregistrer</button>
        <a href="<?= e(urlListe('clients')) ?>">Annuler</a>
    </p>
</form>