<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/AssistantVivoraController.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['reponse' => 'Utilisez le formulaire de l’assistant.', 'liens' => []], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!verifierJeton($_POST['jeton'] ?? '')) {
    http_response_code(403);
    echo json_encode(['reponse' => 'La session a expiré. Rechargez la page et réessayez.', 'liens' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

$now = time();
$requete = $_SESSION['assistant_vivora_requetes'] ?? [];
$requete = array_values(array_filter($requete, static fn($t) => is_int($t) && $t > $now - 600));
if (count($requete) >= 8) {
    $_SESSION['assistant_vivora_requetes'] = $requete;
    http_response_code(429);
    echo json_encode([
        'reponse' => 'Vous avez atteint la limite de questions pour quelques minutes. Réessayez plus tard ou consultez ces pages.',
        'liens' => [
            ['id' => 'partenaires', 'label' => 'Partenaires', 'href' => 'partenaires.php'],
            ['id' => 'campagnes', 'label' => 'Campagnes', 'href' => 'campagnes.php'],
            ['id' => 'communaute', 'label' => 'Communauté et articles', 'href' => 'articles.php'],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
$requete[] = $now;
$_SESSION['assistant_vivora_requetes'] = $requete;

$resultat = (new AssistantVivoraController())->repondre($_POST['question'] ?? null);
echo json_encode($resultat, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);