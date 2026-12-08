<h1>CMJN</h1>
<p>Chaque commande, en couleurs.</p>
<p>Application de gestion d'une imprimerie de quartier.</p>
<?php if (!utilisateurCourant()): ?>
    <p><a href="/connexion">Se connecter</a> ou <a href="/inscription">créer un compte</a></p>
<?php else: ?>
    <p><a href="/clients">Voir les clients</a></p>
<?php endif; ?>