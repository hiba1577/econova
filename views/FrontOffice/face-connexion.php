<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/ConnexionController.php';
require_once __DIR__ . '/../../lib/FaceService.php';

header('Content-Type: application/json; charset=utf-8');
$messageEchec = 'Visage non reconnu ou Face ID non activé';
$repondre = static function ($ok, $message, $code = 200, $supplement = []) {
    http_response_code($code);
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $supplement));
    exit;
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $repondre(false, $messageEchec, 405);
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$defiSession = $_SESSION['face_defi'] ?? null;
unset($_SESSION['face_defi']);
$csrfValide = verifierJeton($_POST['jeton'] ?? '');
$defiRecu = (string) ($_POST['defi'] ?? '');
$defiValide = is_array($defiSession)
    && isset($defiSession['valeur'], $defiSession['email'], $defiSession['expire'])
    && (int) $defiSession['expire'] > time()
    && preg_match('/^[a-f0-9]{64}$/', $defiRecu)
    && hash_equals($defiSession['valeur'], $defiRecu)
    && hash_equals($defiSession['email'], hash('sha256', $email));

$connexion = new ConnexionController();
if ($connexion->minutesBlocage($email, $ip) > 0) {
    $repondre(false, $messageEchec, 429);
}
if (!$csrfValide || !$defiValide || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $connexion->enregistrerTentative($email, $ip, false);
    $repondre(false, $messageEchec, 401);
}

$utilisateur = (new UtilisateurController())->getUtilisateurByEmail($email);
$face = new FaceService();
$descripteur = json_decode((string) ($_POST['descripteur'] ?? ''), true);
$stockes = $utilisateur ? json_decode((string) ($utilisateur['face_descripteurs'] ?? ''), true) : null;
$reconnu = $utilisateur
    && $face->estActif()
    && FaceService::modelesDisponibles()
    && !empty($utilisateur['face_actif'])
    && $utilisateur['role'] !== 'admin'
    && $utilisateur['statut'] === 'actif'
    && !empty($utilisateur['email_verifie'])
    && $face->estCorrespondance($descripteur, $stockes);

if (!$reconnu) {
    $connexion->enregistrerTentative($email, $ip, false);
    $repondre(false, $messageEchec, 401);
}

$connexion->enregistrerTentative($email, $ip, true);
ouvrirSession($utilisateur);
try {
    $journal = config::getConnexion()->prepare(
        'INSERT INTO journal_admin (admin_id, action, cible_id, details) VALUES (NULL, :action, :cible, :details)'
    );
    $journal->execute([
        'action' => 'connexion_face',
        'cible' => (int) $utilisateur['id'],
        'details' => 'Connexion réussie par reconnaissance faciale locale'
    ]);
} catch (Exception $e) {
    error_log('Échec de journalisation de la connexion faciale.');
}
$_SESSION['message'] = 'Bienvenue ' . $utilisateur['prenom'] . ' !';
$repondre(true, 'Connexion réussie.', 200, ['redirect' => 'index.php']);
