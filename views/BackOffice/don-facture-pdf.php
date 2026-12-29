<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/DonController.php';
require_once __DIR__ . '/../../controllers/JournalController.php';
require_once __DIR__ . '/../../lib/DonReceiptPdfService.php';

exigerAdmin();

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    exit('Identifiant de don invalide.');
}
$donController = new DonController();
ob_start();
$don = $donController->getDonDetail($id);
if (ob_get_clean() !== '') {
    error_log('Lecture du don pour son reçu PDF impossible.');
    http_response_code(500);
    exit('Les données du reçu PDF sont indisponibles.');
}
if (!$don) {
    http_response_code(404);
    exit('Don introuvable.');
}
$statutAutorise = $don['type_don'] === 'financier'
    ? $don['statut'] === 'valide'
    : ($don['type_don'] === 'physique' && in_array($don['statut'], ['valide', 'recu'], true));
if (!$statutAutorise) {
    http_response_code(409);
    exit('Un reçu officiel ne peut être généré que pour un don financier validé ou un don physique validé/reçu.');
}

$horodatage = time();
$numero = $donController->numeroRecu($don);
try {
    $document = DonReceiptPdfService::generer($don, $numero, $horodatage);
    ob_start();
    $journalId = (new JournalController())->ajouter('facture', $id, 'Reçu PDF ' . $numero . ' généré');
    ob_end_clean();
    if ($journalId === false) {
        throw new RuntimeException('La journalisation du reçu a échoué.');
    }
} catch (Throwable $e) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    error_log('Génération du reçu PDF du don ' . $id . ' impossible : ' . $e->getMessage());
    http_response_code(500);
    exit('Le reçu PDF n’a pas pu être généré.');
}

while (ob_get_level() > 0) {
    ob_end_clean();
}
$nomFichier = 'recu-don-' . $numero . '.pdf';
$document->stream($nomFichier, ['Attachment' => true]);
