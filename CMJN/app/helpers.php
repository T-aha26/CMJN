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