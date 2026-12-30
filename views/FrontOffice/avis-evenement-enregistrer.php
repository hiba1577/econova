<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../models/Database.php';
require_once __DIR__ . '/../../models/Evenement.php';
require_once __DIR__ . '/../../controllers/AvisController.php';

exigerConnexion();
verifierFormulaire();

$evenementId = (int) ($_POST['evenement_id'] ?? 0);
$note        = (int) ($_POST['note'] ?? 0);
$commentaire = trim((string) ($_POST['commentaire'] ?? ''));

$avisController = new AvisController();
$evenement      = Evenement::trouverParId($evenementId);

$erreurs = $avisController->valider(['note' => $note, 'commentaire' => $commentaire]);

if (!$evenement) {
    $erreurs['evenement'] = 'Événement introuvable.';
}

if (!empty($erreurs)) {
    $_SESSION['erreur'] = implode(' ', $erreurs);
} else {
    $existant = $avisController->avisUtilisateurEvenement($evenementId, $_SESSION['user']['id']);
    if ($existant) {
        $ok = $avisController->Update((int) $existant['id'], $note, $commentaire);
        $_SESSION[$ok ? 'message' : 'erreur'] = $ok
            ? 'Votre avis a été mis à jour.'
            : 'Impossible de mettre à jour votre avis.';
    } else {
        $id = $avisController->Create(new Avis(
            null, null, $evenementId, $_SESSION['user']['id'],
            $note, $commentaire, null, 0, 'visible'
        ));
        $_SESSION[$id ? 'message' : 'erreur'] = $id
            ? 'Merci ! Votre avis a été publié.'
            : 'Impossible d\'enregistrer votre avis.';
    }
}
header('Location: evenement-detail.php?id=' . $evenementId . '#avis');
exit;
