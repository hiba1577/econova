<?php
require_once __DIR__ . '/../../session.php';

if (!verifierJeton($_GET['jeton'] ?? '')) {
    header('Location: index.php');
    exit;
}

// Oublier cet appareil : supprimer le jeton « se souvenir de moi » et son cookie
$connexionController = new ConnexionController();
$connexionController->oublierCetAppareil();

fermerSession();
session_start();
$_SESSION['message'] = 'Vous êtes déconnecté. À bientôt sur Vivora !';
header('Location: connexion.php');
exit;
