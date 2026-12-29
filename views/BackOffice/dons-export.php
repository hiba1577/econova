<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/DonController.php';
require_once __DIR__ . '/../../controllers/CampagneController.php';

exigerAdmin();

// Mêmes filtres que la liste des dons
include __DIR__ . '/includes/filtres-dons.php';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="dons-vivora-' . date('Y-m-d') . '.csv"');
header('Cache-Control: no-store');

$fichier = fopen('php://output', 'w');
// BOM UTF-8 pour qu'Excel affiche bien les accents ; point-virgule comme séparateur (Excel en français)
fwrite($fichier, "\xEF\xBB\xBF");
fputcsv($fichier, DonController::ENTETE_CSV, ';');
foreach ($dons as $d) {
    fputcsv($fichier, $donController->ligneCsv($d), ';');
}
fclose($fichier);
exit;
