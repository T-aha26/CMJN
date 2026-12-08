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
        <label for="customer_id">Client *</label><br>
        <select id="customer_id" name="customer_id" required>
            <option value="">— Choisir —</option>
            <?php foreach ($clients as $c): ?>
                <option value="<?= (int) $c['id'] ?>"
                    <?= (string) $data['customer_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </p>
    <p>
        <label for="due_date">Échéance *</label><br>
        <input id="due_date" name="due_date" type="date" required value="<?= e($data['due_date']) ?>">
    </p>
    <p>
        <label for="note">Note</label><br>
        <textarea id="note" name="note" rows="2" maxlength="500"><?= e($data['note']) ?></textarea>
    </p>

    <h2>Lignes de la commande</h2>
    <table id="lignes">
        <thead>
            <tr><th>Produit</th><th>Quantité</th><th>Option</th></tr>
        </thead>
        <tbody>
        <?php foreach ($lignes as $i => $l): ?>
            <tr>
                <td>
                    <select name="lignes[<?= (int) $i ?>][product_id]" aria-label="Produit ligne <?= (int) $i + 1 ?>">
                        <option value="">—</option>
                        <?php foreach ($produits as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"
                                <?= (string) $l['product_id'] === (string) $p['id'] ? 'selected' : '' ?>>
                                <?= e($p['name']) ?> — <?= ar((int) $p['unit_price']) ?> Ar / <?= e(UNITES_PRODUIT[$p['unit']] ?? $p['unit']) ?>
                                <?= $p['is_active'] ? '' : ' (inactif)' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td>
                    <input name="lignes[<?= (int) $i ?>][quantity]" type="text" inputmode="decimal" size="8"
                           aria-label="Quantité ligne <?= (int) $i + 1 ?>" value="<?= e($l['quantity']) ?>">
                </td>
                <td>
                    <input name="lignes[<?= (int) $i ?>][option_note]" type="text" maxlength="200"
                           aria-label="Option ligne <?= (int) $i + 1 ?>" value="<?= e($l['option_note']) ?>">
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p><button type="button" id="ajouter-ligne">Ajouter une ligne</button></p>

    <p>
        <button type="submit">Enregistrer</button>
        <a href="/commandes">Annuler</a>
    </p>
</form>

<script>
// Ajoute une ligne en copiant la dernière et en renumérotant ses champs
document.getElementById('ajouter-ligne').addEventListener('click', function () {
    var corps  = document.querySelector('#lignes tbody');
    var lignes = corps.querySelectorAll('tr');
    var copie  = lignes[lignes.length - 1].cloneNode(true);
    var index  = lignes.length;
    copie.querySelectorAll('select, input').forEach(function (champ) {
        champ.name = champ.name.replace(/lignes\[\d+\]/, 'lignes[' + index + ']');
        champ.setAttribute('aria-label', champ.getAttribute('aria-label').replace(/\d+$/, index + 1));
        if (champ.tagName === 'SELECT') { champ.selectedIndex = 0; } else { champ.value = ''; }
    });
    corps.appendChild(copie);
});
</script>