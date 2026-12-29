<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';

exigerAdmin();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$statut = $_POST['statut'] ?? '';
$activiteController = new ActiviteController();

if (!$activiteController->getActiviteById($id) || !in_array($statut, ['active', 'inactive'], true)) {
    $_SESSION['erreur'] = 'Demande invalide.';
} else {
    $activiteController->changerStatut($id, $statut);
    $_SESSION['message'] = $statut === 'active' ? 'L\'activité est de nouveau visible sur le site.' : 'L\'activité est masquée du site.';
}

header('Location: ' . (isset($_POST['retour']) && $_POST['retour'] === 'detail' ? 'activite-detail.php?id=' . $id : 'activites-liste.php'));
exit;
