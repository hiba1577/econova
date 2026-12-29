<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ReactionController.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
    exit;
}
if (!estConnecte() || !verifierJeton($_POST['jeton'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Connexion ou jeton CSRF invalide']);
    exit;
}

$type = $_POST['type_reaction'] ?? '';
$cible = $_POST['cible'] ?? '';
$id = (int) ($_POST['id'] ?? 0);
$utilisateurId = (int) $_SESSION['user']['id'];
$controller = new ReactionController();
$ok = false;

if ($cible === 'article') {
    require_once __DIR__ . '/../../controllers/ArticleController.php';
    $article = (new ArticleController())->getArticleById($id);
    if ($article) $ok = $controller->toggleArticle($id, $utilisateurId, $type);
    if ($ok) {
        $compteurs = $controller->compteArticle($id);
        $compteurs['personnelle'] = $controller->personnelleArticle($id, $utilisateurId);
        if ($compteurs['personnelle'] && (int) $article['auteur_id'] !== $utilisateurId) {
            require_once __DIR__ . '/../../controllers/NotificationController.php';
            require_once __DIR__ . '/../../models/Notification.php';
            $message = $_SESSION['user']['prenom'] . ' ' . $_SESSION['user']['nom'] . ' a réagi à votre publication';
            (new NotificationController())->Create(new Notification(null, (int) $article['auteur_id'], $message, 0, null, 'article-detail.php?id=' . $id));
        }
        echo json_encode(['success' => true, 'compteurs' => $compteurs]);
        exit;
    }
} elseif ($cible === 'commentaire') {
    require_once __DIR__ . '/../../controllers/CommentaireController.php';
    $commentaire = (new CommentaireController())->getCommentaireById($id);
    if ($commentaire) $ok = $controller->toggleCommentaire($id, $utilisateurId, $type);
    if ($ok) {
        $compteurs = $controller->compteCommentaire($id);
        $compteurs['personnelle'] = $controller->personnelleCommentaire($id, $utilisateurId);
        if ($compteurs['personnelle'] && (int) $commentaire['utilisateur_id'] !== $utilisateurId) {
            require_once __DIR__ . '/../../controllers/NotificationController.php';
            require_once __DIR__ . '/../../models/Notification.php';
            $message = $_SESSION['user']['prenom'] . ' ' . $_SESSION['user']['nom'] . ' a réagi à votre commentaire';
            (new NotificationController())->Create(new Notification(null, (int) $commentaire['utilisateur_id'], $message, 0, null, 'article-detail.php?id=' . (int) $commentaire['article_id'] . '#commentaires'));
        }
        echo json_encode(['success' => true, 'compteurs' => $compteurs]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Réaction ou cible invalide']);
