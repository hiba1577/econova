<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/includes/verification-email.php';

verifierFormulaire();

$email = trim($_POST['email'] ?? '');
$autorise = false;
if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $dossier = __DIR__ . '/../../logs';
    if (!is_dir($dossier)) {
        @mkdir($dossier, 0775, true);
    }
    $fichierLimite = $dossier . '/renvoi-' . hash('sha256', strtolower($email)) . '.lock';
    $verrou = @fopen($fichierLimite, 'c+');
    if ($verrou && flock($verrou, LOCK_EX)) {
        $dernierEnvoi = (int) stream_get_contents($verrou);
        if ($dernierEnvoi === 0 || time() - $dernierEnvoi >= 60) {
            ftruncate($verrou, 0);
            rewind($verrou);
            fwrite($verrou, (string) time());
            fflush($verrou);
            $autorise = true;
        }
        flock($verrou, LOCK_UN);
        fclose($verrou);
    }
}

if ($autorise) {
    $utilisateur = (new UtilisateurController())->getUtilisateurByEmail($email);
    if ($utilisateur && !$utilisateur['email_verifie'] && $utilisateur['statut'] === 'actif') {
        envoyerLienVerification($utilisateur['id'], $utilisateur['email'], $utilisateur['prenom']);
    }
}

// Même message dans tous les cas, pour ne pas révéler les comptes
$_SESSION['message'] = 'Si cette adresse attend encore son activation, un e-mail de vérification vient d’être envoyé. Il est valable 24 heures.';
header('Location: connexion.php');
exit;
