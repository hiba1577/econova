<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/JournalController.php';

exigerAdmin();

// Mêmes filtres que la liste (sans pagination : tous les résultats)
include __DIR__ . '/includes/filtres-utilisateurs.php';
$utilisateurs = $utilisateurController->rechercherUtilisateurs($recherche, $role, $statut, $tri);

$journalController = new JournalController();
$journalController->ajouter('export', null, 'Export CSV de ' . count($utilisateurs) . ' utilisateur(s)' . (empty($filtres) ? '' : ' (filtres : ' . http_build_query($filtres) . ')'));

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="utilisateurs-vivora-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$fichier = fopen('php://output', 'w');
// BOM UTF-8 pour les accents dans Excel ; point-virgule comme séparateur (Excel en français)
fwrite($fichier, "\xEF\xBB\xBF");
fputcsv($fichier, UtilisateurController::ENTETE_CSV, ';');
foreach ($utilisateurs as $u) {
    fputcsv($fichier, $utilisateurController->ligneCsv($u), ';');
}
fclose($fichier);
exit;
