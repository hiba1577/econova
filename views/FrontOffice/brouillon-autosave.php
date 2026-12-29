<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/HashtagController.php';

header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !estConnecte() || !verifierJeton($_POST['jeton'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false]);
    exit;
}
$titre = trim($_POST['titre'] ?? '');
$contenu = trim($_POST['contenu'] ?? '');
if ($titre === '' && $contenu === '') {
    echo json_encode(['success' => true, 'id' => 0]);
    exit;
}
$controller = new ArticleController();
$id = (int) ($_POST['id'] ?? $_SESSION['brouillon_auto_id'] ?? 0);
if ($id > 0) {
    $article = $controller->getArticleById($id);
    $ok = $article && (int) $article['auteur_id'] === (int) $_SESSION['user']['id']
        ? $controller->mettreAJourPublicationAvancee($id, $titre !== '' ? $titre : 'Brouillon sans titre', $contenu !== '' ? $contenu : ' ', trim($_POST['categorie'] ?? 'General'), 'brouillon', null)
        : false;
} else {
    $id = $controller->enregistrerPublicationAvancee($_SESSION['user']['id'], $titre !== '' ? $titre : 'Brouillon sans titre', $contenu !== '' ? $contenu : ' ', trim($_POST['categorie'] ?? 'General'), 'brouillon', null);
    $ok = (bool) $id;
}
if ($ok) {
    $_SESSION['brouillon_auto_id'] = $id;
    (new HashtagController())->synchroniser($id, $contenu, preg_split('/[\s,]+/', trim($_POST['hashtags'] ?? ''), -1, PREG_SPLIT_NO_EMPTY));
}
echo json_encode(['success' => (bool) $ok, 'id' => $ok ? (int) $id : 0]);
