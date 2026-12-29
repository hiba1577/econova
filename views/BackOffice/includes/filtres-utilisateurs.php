<?php
// Filtres de la liste des utilisateurs, lus dans l'URL (GET) et vérifiés par liste blanche.
// Utilisé par la liste, la recherche en direct (AJAX) et l'export CSV.
$utilisateurController = new UtilisateurController();

$recherche = trim((string) ($_GET['recherche'] ?? ''));
$role = $_GET['role'] ?? '';
$statut = $_GET['statut'] ?? '';
$tri = $_GET['tri'] ?? 'recent';
if (!in_array($role, ['utilisateur', 'admin'], true)) {
    $role = '';
}
if (!in_array($statut, ['actif', 'bloque', 'non_verifie'], true)) {
    $statut = '';
}
if (!in_array($tri, ['recent', 'ancien', 'nom', 'email'], true)) {
    $tri = 'recent';
}
$recherche = mb_substr($recherche, 0, 100);

$parPage = 10;
$total = $utilisateurController->compterRecherche($recherche, $role, $statut);
$pages = max(1, (int) ceil($total / $parPage));
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$page = min($page, $pages);

$filtres = array_filter(['recherche' => $recherche, 'role' => $role, 'statut' => $statut, 'tri' => $tri === 'recent' ? '' : $tri]);
