<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

// Recherche en direct (AJAX) : renvoie en JSON les lignes du tableau et la pagination.
// Le HTML est produit par les mêmes fichiers que la page, donc avec htmlspecialchars.
exigerAdmin();

include __DIR__ . '/includes/filtres-utilisateurs.php';
$utilisateurs = $utilisateurController->rechercherUtilisateurs($recherche, $role, $statut, $tri, $page, $parPage);

ob_start();
include __DIR__ . '/includes/lignes-utilisateurs.php';
$lignes = ob_get_clean();

ob_start();
include __DIR__ . '/includes/pagination-utilisateurs.php';
$pagination = ob_get_clean();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode([
    'total' => $total,
    'page' => $page,
    'pages' => $pages,
    'filtres' => http_build_query(array_merge($filtres, $page > 1 ? ['page' => $page] : [])),
    'lignes' => $lignes,
    'pagination' => $pagination
], JSON_UNESCAPED_UNICODE);
