<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/ConnexionController.php';
require_once __DIR__ . '/../../lib/FaceService.php';

$faceMessage = 'Visage non reconnu ou Face ID non activé';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: connexion-face.php');
    exit;
}
verifierFormulaire();

$email = trim((string) ($_POST['email'] ?? ''));
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$connexionController = new ConnexionController();
$attente = $connexionController->minutesBlocage($email, $ip);
if ($attente > 0) {
    $_SESSION['erreur'] = $faceMessage;
    header('Location: connexion.php');
    exit;
}

$utilisateurController = new UtilisateurController();
$utilisateur = $utilisateurController->getUtilisateurByEmail($email);
$face = new FaceService();
$reconnu = false;
try {
    if ($utilisateur && $face->estActif() && !empty($utilisateur['face_actif']) && $utilisateur['role'] !== 'admin'
        && $utilisateur['statut'] === 'actif' && $utilisateur['email_verifie']
        && !empty($utilisateur['face_token'])) {
        $resultat = $face->comparer($utilisateur['face_token'], (string) ($_POST['image'] ?? ''));
        $confiance = (float) ($resultat['confidence'] ?? 0);
        $seuilApi = (float) (($resultat['thresholds']['1e-5'] ?? 80));
        $seuil = (float) (file_exists(__DIR__ . '/../../config-face.php') ? (require __DIR__ . '/../../config-face.php')['seuil'] : 80);
        $reconnu = $confiance >= $seuil && $confiance >= $seuilApi;
    }
} catch (Exception $e) {
    $reconnu = false;
}

if (!$reconnu) {
    $connexionController->enregistrerTentative($email, $ip, false);
    $_SESSION['erreur'] = $faceMessage;
    header('Location: connexion.php');
    exit;
}

$connexionController->enregistrerTentative($email, $ip, true);
ouvrirSession($utilisateur);
$_SESSION['message'] = 'Bienvenue ' . $utilisateur['prenom'] . ' !';
header('Location: index.php');
exit;
