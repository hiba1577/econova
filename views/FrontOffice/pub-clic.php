<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PubliciteController.php';

$publiciteController = new PubliciteController();
$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$publicite = $id ? $publiciteController->getPubliciteAffichable($id) : false;

if (!$publicite || !$publiciteController->lienValide($publicite['lien'])) {
    $_SESSION['erreur'] = 'Cette offre n\'est plus disponible.';
    header('Location: index.php');
    exit;
}

$publiciteController->ajouterClic($publicite['id']);
header('Location: ' . $publicite['lien']);
exit;
