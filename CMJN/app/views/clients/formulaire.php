<h1><?= e($titre) ?></h1>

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

<form method="post" action="<?= e($action) ?>">
    <p>
        <label for="name">Nom *</label><br>
        <input id="name" name="name" type="text" maxlength="100" required
               value="<?= e($client['name']) ?>">
    </p>
    <p>
        <label for="type">Type *</label><br>
        <select id="type" name="type">
            <?php
            $types = ['particulier' => 'Particulier', 'etudiant' => 'Étudiant', 'entreprise' => 'Entreprise'];
            foreach ($types as $valeur => $libelle): ?>
                <option value="<?= $valeur ?>" <?= $client['type'] === $valeur ? 'selected' : '' ?>>
                    <?= $libelle ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="phone">Téléphone</label><br>
        <input id="phone" name="phone" type="text" value="<?= e($client['phone']) ?>">
    </p>
    <p>
        <label for="email">E-mail</label><br>
        <input id="email" name="email" type="text" value="<?= e($client['email']) ?>">
    </p>
    <p>
        <label for="address">Adresse</label><br>
        <input id="address" name="address" type="text" value="<?= e($client['address']) ?>">
    </p>
    <p>
        <button type="submit">Enregistrer</button>
        <a href="/clients">Annuler</a>
    </p>
</form>