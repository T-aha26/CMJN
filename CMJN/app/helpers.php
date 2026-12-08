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