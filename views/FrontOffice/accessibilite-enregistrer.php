<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ProfilAccessibiliteController.php';

header('Content-Type: application/json; charset=utf-8');

if (!estConnecte()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Connectez-vous pour enregistrer vos préférences.']);
    exit;
}
exigerConnexion();
verifierFormulaire();

$profilController = new ProfilAccessibiliteController();
$erreurs = $profilController->validerPreferences($_POST);
if (!empty($erreurs)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Préférences invalides.']);
    exit;
}

$profilController->enregistrerPreferences($_SESSION['user']['id'], $_POST);
majAccessibilite($profilController->getProfilByUserId($_SESSION['user']['id']));
echo json_encode(['ok' => true, 'message' => 'Préférences enregistrées dans votre profil.']);
