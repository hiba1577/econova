<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/DonController.php';
require_once __DIR__ . '/../../controllers/NotificationController.php';
require_once __DIR__ . '/../../lib/SmsService.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

exigerAdmin();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$statut = $_POST['statut'] ?? '';
$donController = new DonController();
$notificationController = new NotificationController();
$don = $donController->getDonDetail($id);
$messages = [
    'en_attente' => 'Le don a été remis en attente.',
    'valide' => 'Le don a été validé.',
    'refuse' => 'Le don a été refusé.',
    'recu' => 'Le don a été marqué comme reçu.'
];

if (!$don || !isset($messages[$statut])) {
    $_SESSION['erreur'] = 'Demande invalide.';
} elseif ($statut === 'recu' && $don['type_don'] !== 'physique') {
    $_SESSION['erreur'] = 'Seul un don physique peut être marqué comme reçu.';
} elseif ($statut === $don['statut']) {
    $_SESSION['erreur'] = 'Le don a déjà ce statut.';
} else {
    $donController->changerStatut($id, $statut);
    $_SESSION['message'] = $messages[$statut];

    // Prévenir le donateur (s'il a encore un compte)
    $texte = $notificationController->messageStatutDon($don, $donController->detail($don), $statut);
    if ($don['utilisateur_id'] !== null && $texte !== null) {
        $notificationController->Create(new Notification(null, $don['utilisateur_id'], $texte));
        $_SESSION['message'] .= ' Le donateur a reçu une notification.';
    }
    if (in_array($statut, ['valide', 'recu'], true) && !empty($don['utilisateur_telephone'])) {
        $numero = 'VIV-' . date('Y', strtotime($don['date_don'])) . '-' . str_pad((string) $don['id'], 5, '0', STR_PAD_LEFT);
        $actionTexte = $statut === 'recu' ? 'recu' : 'valide';
        $numeroFacture = $donController->numeroFacture($don);
        try {
            $lien = $donController->urlVerificationFacture($don);
            $envoye = SmsService::envoyer($don['utilisateur_telephone'], 'Vivora : votre don ' . $numeroFacture . ' a ete ' . $actionTexte . '. Merci ! ' . $lien);
            if (!$envoye) {
                $_SESSION['erreur'] = 'Le SMS n\'a pas pu etre envoye.';
            }
        } catch (Throwable $e) {
            $_SESSION['erreur'] = 'Le SMS n\'a pas pu etre envoye.';
        }
    }
}

if (($_POST['retour'] ?? '') === 'detail' && $don) {
    header('Location: don-detail.php?id=' . $id);
} else {
    header('Location: dons-liste.php');
}
exit;
