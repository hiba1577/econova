<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/JetonController.php';

header('Referrer-Policy: no-referrer');

$jetonController = new JetonController();
$utilisateurController = new UtilisateurController();
$demande = $jetonController->trouverValide('verification_email', $_GET['token'] ?? '');

if ($demande) {
    $utilisateurController->marquerEmailVerifie($demande['utilisateur_id']);
    $jetonController->marquerUtilise('verification_email', $demande['id']);
    $_SESSION['message'] = 'Votre adresse e-mail est vérifiée : votre compte est activé. Vous pouvez vous connecter.';
} else {
    $_SESSION['erreur'] = 'Ce lien d\'activation n\'est plus valable (expiré après 24 heures ou déjà utilisé). Connectez-vous pour en recevoir un nouveau.';
}

header('Location: connexion.php');
exit;
