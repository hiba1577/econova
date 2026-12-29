<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/JournalController.php';
require_once __DIR__ . '/../../lib/FaceService.php';

exigerConnexion();
verifierFormulaire();
if (estAdmin()) {
    http_response_code(403);
    exit('Face ID est réservé aux comptes utilisateurs.');
}

$face = new FaceService();
$id = (int) $_SESSION['user']['id'];
if ($face->supprimer($id)) {
    (new JournalController())->ajouter('face_suppression', $id, 'Face ID local supprimé');
    $_SESSION['message'] = 'Vos empreintes faciales ont été supprimées.';
} else {
    $_SESSION['erreur'] = 'La suppression de Face ID a échoué.';
}
header('Location: mon-profil.php');
exit;
