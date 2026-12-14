<?= filAriane(['Commandes' => urlListe('commandes'), $titre => null]) ?>
<h1><?= e($titre) ?></h1>

<?= resumeErreurs($erreurs) ?>

<form method="post" action="<?= e($action) ?>">
    <?php if (!empty($submissionToken)): ?>
    <input
        type="hidden"
        name="submission_token"
        value="<?= e($submissionToken) ?>"
    >
<?php endif; ?>

<div id="message-reseau" class="message message-attention" role="alert" hidden>
    <strong>Connexion interrompue.</strong>
    Votre commande n'a pas pu être confirmée. Vos informations sont conservées.
    Cliquez sur « Réessayer » lorsque la connexion sera rétablie.
</div>

<button type="button" id="reessayer-commande" hidden>
    Réessayer
</button>
    <p>
        <label for="customer_id">Client *</label><br>
        <select id="customer_id" name="customer_id" required<?= attrErreur($erreurs, 'customer_id') ?>>
            <option value="">— Choisir —</option>
            <?php foreach ($clients as $c): ?>
                <option value="<?= (int) $c['id'] ?>"
                    <?= (string) $data['customer_id'] === (string) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?= erreurChamp($erreurs, 'customer_id') ?>
    </p>
    <p>
        <label for="due_date">Échéance *</label><br>
        <input id="due_date" name="due_date" type="date" required value="<?= e($data['due_date']) ?>"<?= attrErreur($erreurs, 'due_date') ?>>
        <?= erreurChamp($erreurs, 'due_date') ?>
    </p>
    <p>
        <label for="note">Note</label><br>
        <textarea id="note" name="note" rows="2" maxlength="500"<?= attrErreur($erreurs, 'note') ?>><?= e($data['note']) ?></textarea>
        <?= erreurChamp($erreurs, 'note') ?>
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
                    <select name="lignes[<?= (int) $i ?>][product_id]" aria-label="Produit ligne <?= (int) $i + 1 ?>"<?= attrErreur($erreurs, "ligne_$i") ?>>
                        <option value="">—</option>
                        <?php foreach ($produits as $p): ?>
                            <option value="<?= (int) $p['id'] ?>"
                                <?= (string) $l['product_id'] === (string) $p['id'] ? 'selected' : '' ?>>
                                <?= e($p['name']) ?> — <?= ar((int) $p['unit_price']) ?> Ar / <?= e(UNITES_PRODUIT[$p['unit']] ?? $p['unit']) ?>
                                <?= $p['is_active'] ? '' : ' (inactif)' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= erreurChamp($erreurs, "ligne_$i") ?>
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
    <?= erreurChamp($erreurs, 'lignes') ?>
    <p><button type="button" id="ajouter-ligne">Ajouter une ligne</button></p>

    <p>
        <button type="submit">Enregistrer</button>
        <a href="<?= e(urlListe('commandes')) ?>">Annuler</a>
    </p>
</form>

<script>
// Ajoute une ligne en copiant la dernière et en renumérotant ses champs
document.getElementById('ajouter-ligne').addEventListener('click', function () {
    var corps  = document.querySelector('#lignes tbody');
    var lignes = corps.querySelectorAll('tr');
    var copie  = lignes[lignes.length - 1].cloneNode(true);
    var index  = lignes.length;
    copie.querySelectorAll('.erreur').forEach(function (m) { m.remove(); });   // pas d'erreur recopiée
    copie.querySelectorAll('select, input').forEach(function (champ) {
        champ.removeAttribute('aria-invalid');
        champ.removeAttribute('aria-describedby');
        champ.name = champ.name.replace(/lignes\[\d+\]/, 'lignes[' + index + ']');
        champ.setAttribute('aria-label', champ.getAttribute('aria-label').replace(/\d+$/, index + 1));
        if (champ.tagName === 'SELECT') { champ.selectedIndex = 0; } else { champ.value = ''; }
    });
    corps.appendChild(copie);
});
</script>
<script>
(function () {
    const form = document.querySelector('form[action="/commandes"]');
    if (!form) return;

    const message = document.getElementById('message-reseau');
    const retry = document.getElementById('reessayer-commande');
    const submit = form.querySelector('button[type="submit"]');

    let envoiEnCours = false;

    function afficherErreur() {
        message.hidden = false;
        retry.hidden = false;
        envoiEnCours = false;
        submit.disabled = false;
        submit.textContent = 'Enregistrer';
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        if (envoiEnCours) return;

        if (!navigator.onLine) {
            afficherErreur();
            return;
        }

        envoiEnCours = true;
        message.hidden = true;
        retry.hidden = true;
        submit.disabled = true;
        submit.textContent = 'Envoi en cours…';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin'
            });

            if (!response.ok) {
                afficherErreur();
                return;
            }

            window.location.assign(response.url);

        } catch (error) {
            afficherErreur();
        }
    });

    retry.addEventListener('click', function () {
        form.requestSubmit();
    });

    window.addEventListener('offline', afficherErreur);

window.addEventListener('online', function () {
    if (!message.hidden) {
        message.textContent =
            'Connexion rétablie. Cliquez sur « Réessayer » pour renvoyer votre commande.';
    }
});

if (!navigator.onLine) {
    afficherErreur();
}
})();
</script>