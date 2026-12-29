<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/NotificationController.php';

exigerConnexion();
verifierFormulaire();
$controller = new NotificationController();
$id = (int) ($_POST['id'] ?? 0);
$tout = isset($_POST['tout']);
if ($tout) {
    $controller->marquerToutesLues($_SESSION['user']['id']);
} else {
    $controller->marquerLue($id, $_SESSION['user']['id']);
}
header('Location: ' . ($_POST['retour'] ?? 'articles.php'));
exit;
