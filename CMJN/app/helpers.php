<?php

// Échappe un texte avant de l'afficher (protège contre l'injection de HTML)
function e(?string $texte): string
{
    return htmlspecialchars($texte ?? '', ENT_QUOTES, 'UTF-8');
}

// Affiche la page 404 avec le vrai code HTTP 404
function page404(): void
{
    Flight::render('erreurs/404', [], 'content');
    ob_start();
    Flight::render('layout', ['title' => 'Page introuvable']);
    Flight::halt(404, ob_get_clean());
}

// Affiche la page « accès refusé » avec le vrai code HTTP 403
function page403(): void
{
    Flight::render('erreurs/403', [], 'content');
    ob_start();
    Flight::render('layout', ['title' => 'Accès refusé']);
    Flight::halt(403, ob_get_clean());
}

// Montant en ariary : 25000 devient « 25 000 »
function ar(int $montant): string
{
    return number_format($montant, 0, ',', ' ');
}

// Calcule la page courante, le nombre de pages et le décalage SQL
function paginer(int $total, int $parPage): array
{
    $pages = max(1, (int) ceil($total / $parPage));
    $page  = (int) (Flight::request()->query['page'] ?? 1);
    $page  = min(max(1, $page), $pages);
    return [$page, $pages, ($page - 1) * $parPage];
}

// Date ISO (2026-12-10) en format lisible (10/12/2026)
function dateFr(?string $iso): string
{
    if (!$iso) {
        return '—';
    }
    $d = DateTime::createFromFormat('Y-m-d', substr($iso, 0, 10));
    return $d ? $d->format('d/m/Y') : '—';
}

// ---------- Aides pour les formulaires (étape 4) ----------

// Bandeau récapitulatif en haut du formulaire (vide s'il n'y a pas d'erreur)
function resumeErreurs(array $erreurs): string
{
    if (!$erreurs) {
        return '';
    }
    $n = count($erreurs);
    return '<div role="alert" class="resume-erreurs"><p><strong>'
        . ($n === 1 ? '1 erreur' : $n . ' erreurs')
        . '</strong> dans le formulaire : corrigez les champs signalés ci-dessous.</p></div>';
}

// Message d'erreur sous le champ concerné (vide si le champ est valide)
function erreurChamp(array $erreurs, string $champ): string
{
    if (!isset($erreurs[$champ])) {
        return '';
    }
    return '<span class="erreur" id="erreur-' . e($champ) . '">Erreur : ' . e($erreurs[$champ]) . '</span>';
}

// Attributs du champ en erreur : lus par les lecteurs d'écran, bordure visible
function attrErreur(array $erreurs, string $champ): string
{
    return isset($erreurs[$champ])
        ? ' aria-invalid="true" aria-describedby="erreur-' . e($champ) . '"'
        : '';
}
// ---------- Navigation (étape 8) ----------

// Fil d'Ariane : ['Clients' => '/clients', 'Dupont' => null] (null = page courante)
function filAriane(array $etapes): string
{
    $html = '<nav aria-label="Fil d\'Ariane" class="ariane"><ol>';
    foreach ($etapes as $libelle => $url) {
        $html .= $url === null
            ? '<li aria-current="page">' . e((string) $libelle) . '</li>'
            : '<li><a href="' . e($url) . '">' . e((string) $libelle) . '</a></li>';
    }
    return $html . '</ol></nav>';
}

// Retient l'adresse exacte d'une liste (page, tri, filtres) pour y revenir sans perdre le contexte
function memoriserListe(string $nom): void
{
    $_SESSION['liste_' . $nom] = (string) Flight::request()->url;
}

function urlListe(string $nom): string
{
    $url = $_SESSION['liste_' . $nom] ?? '';
    return (is_string($url) && str_starts_with($url, '/' . $nom)) ? $url : '/' . $nom;
}

// ---------- Journal des actions sensibles (étape 3) ----------

function journaliserAction(
    string $action,
    string $entity,
    ?int $entityId = null,
    ?int $userId = null
): void {
    // Si aucun utilisateur n'est fourni, on récupère l'utilisateur connecté.
    if ($userId === null && function_exists('utilisateurCourant')) {
        $utilisateur = utilisateurCourant();
        if ($utilisateur) {
            $userId = (int) $utilisateur['id'];
        }
    }

    $stmt = Flight::db()->prepare(
        'INSERT INTO journal_actions (user_id, action, entity, entity_id)
         VALUES (:user_id, :action, :entity, :entity_id)'
    );

    $stmt->execute([
        ':user_id'  => $userId,
        ':action'   => $action,
        ':entity'   => $entity,
        ':entity_id'=> $entityId,
    ]);
}