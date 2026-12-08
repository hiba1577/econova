<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/includes/verification-email.php';

verifierFormulaire();

$email = trim($_POST['email'] ?? '');
$utilisateurController = new UtilisateurController();
$utilisateur = filter_var($email, FILTER_VALIDATE_EMAIL) ? $utilisateurController->getUtilisateurByEmail($email) : false;

if ($utilisateur && !$utilisateur['email_verifie'] && $utilisateur['statut'] === 'actif') {
    envoyerLienVerification($utilisateur['id'], $utilisateur['email'], $utilisateur['prenom']);
}

// Même message dans tous les cas, pour ne pas révéler les comptes
$_SESSION['message'] = 'Si ce compte attend encore son activation, un nouveau lien vient d\'être envoyé. Il est valable 24 heures.';
header('Location: connexion.php');
exit;
