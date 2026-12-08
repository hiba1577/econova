<?php
require_once __DIR__ . '/../../../controllers/JetonController.php';
require_once __DIR__ . '/../../../controllers/EmailController.php';

// Crée un jeton de vérification (24 heures) et envoie le lien d'activation (ou l'affiche en mode démo)
function envoyerLienVerification($utilisateurId, $email, $prenom)
{
    $jetonController = new JetonController();
    $emailController = new EmailController();
    $jeton = $jetonController->creer('verification_email', $utilisateurId, 24 * 60);
    if (!$jeton) {
        return false;
    }
    $lien = $emailController->urlSite() . '/views/FrontOffice/verifier-email.php?token=' . $jeton;
    return $emailController->envoyerLien(
        $email,
        $prenom,
        'Activez votre compte Vivora',
        'Bienvenue sur Vivora ! Confirmez votre adresse e-mail pour activer votre compte.',
        'Activer mon compte',
        $lien,
        '24 heures'
    );
}
