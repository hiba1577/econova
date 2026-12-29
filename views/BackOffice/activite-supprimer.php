<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';

exigerAdmin();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$activiteController = new ActiviteController();

if (!$activiteController->getActiviteById($id)) {
    $_SESSION['erreur'] = 'Activité introuvable.';
} else {
    $activiteController->Delete($id);
    $_SESSION['message'] = 'L\'activité a été supprimée.';
}

header('Location: activites-liste.php');
exit;
