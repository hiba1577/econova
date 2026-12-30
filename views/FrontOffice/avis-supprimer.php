<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/AvisController.php';

exigerConnexion();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$avisController = new AvisController();
$avis = $avisController->getAvisById($id);

if (!$avis) {
    $_SESSION['erreur'] = 'Avis introuvable.';
} elseif ((int) $avis['utilisateur_id'] !== (int) $_SESSION['user']['id'] && !estAdmin()) {
    $_SESSION['erreur'] = 'Vous ne pouvez supprimer que vos propres avis.';
} else {
    $partenaireId = (int) $avis['partenaire_id'];
    $supprime = $avisController->Delete($id);
    $_SESSION[$supprime ? 'message' : 'erreur'] = $supprime
        ? 'Votre avis a été supprimé.'
        : 'Impossible de supprimer cet avis.';
    header('Location: partenaire-detail.php?id=' . $partenaireId . '#avis');
    exit;
}
header('Location: avis.php');
exit;
