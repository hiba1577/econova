<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CampagneController.php';

exigerAdmin();
verifierFormulaire();

$campagneController = new CampagneController();
$id = (int) ($_POST['id'] ?? 0);

if (!$campagneController->getCampagneById($id)) {
    $_SESSION['erreur'] = 'Campagne introuvable.';
} elseif ($campagneController->Delete($id)) {
    $_SESSION['message'] = 'La campagne a été supprimée. Ses dons restent dans l\'historique, sans campagne.';
}

header('Location: campagnes-liste.php');
exit;
