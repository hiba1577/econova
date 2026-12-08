<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/JournalController.php';
require_once __DIR__ . '/../../lib/FaceService.php';

exigerConnexion();
verifierFormulaire();
$utilisateurController = new UtilisateurController();
$utilisateur = $utilisateurController->getUtilisateurById($_SESSION['user']['id']);
$face = new FaceService();
if (!empty($utilisateur['face_token']) && $face->estActif()) {
    try {
        $face->supprimerDuFaceSet($utilisateur['face_token']);
    } catch (Exception $e) {
    }
}
$utilisateurController->mettreAJourFace($utilisateur['id'], null);
(new JournalController())->ajouter('face_suppression', $utilisateur['id'], 'Face ID supprimé');
$_SESSION['message'] = 'Votre visage a été supprimé.';
header('Location: mon-profil.php');
exit;
