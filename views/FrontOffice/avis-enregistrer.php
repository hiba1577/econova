<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/AvisController.php';

exigerConnexion();
verifierFormulaire();

$partenaireId = (int) ($_POST['partenaire_id'] ?? 0);
$note = (int) ($_POST['note'] ?? 0);
$commentaire = trim((string) ($_POST['commentaire'] ?? ''));

$avisController = new AvisController();
$partenaireController = new PartenaireController();
$partenaire = $partenaireController->getPartenaireById($partenaireId);

$erreurs = $avisController->valider(['note' => $note, 'commentaire' => $commentaire]);
if (!$partenaire || $partenaire['statut'] !== 'actif') {
    $erreurs['partenaire'] = 'Partenaire introuvable.';
}

if (!empty($erreurs)) {
    $_SESSION['erreur'] = implode(' ', $erreurs);
} else {
    $existant = $avisController->avisUtilisateur($partenaireId, $_SESSION['user']['id']);
    if ($existant) {
        $ok = $avisController->Update((int) $existant['id'], $note, $commentaire);
        $_SESSION[$ok ? 'message' : 'erreur'] = $ok
            ? 'Votre avis a été mis à jour.'
            : 'Impossible de mettre à jour votre avis.';
    } else {
        $id = $avisController->Create(new Avis(
            null, $partenaireId, null, $_SESSION['user']['id'], $note, $commentaire, null, 0, 'visible'
        ));
        $_SESSION[$id ? 'message' : 'erreur'] = $id
            ? 'Merci ! Votre avis a été publié.'
            : 'Impossible d\'enregistrer votre avis.';
    }
}
header('Location: partenaire-detail.php?id=' . $partenaireId . '#avis');
exit;
