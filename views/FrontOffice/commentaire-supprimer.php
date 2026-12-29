<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';

exigerConnexion();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$controller = new CommentaireController();
$commentaire = $controller->getCommentaireById($id);
if (!$commentaire) {
    $_SESSION['erreur'] = 'Commentaire introuvable.';
} elseif ((int) $commentaire['utilisateur_id'] !== (int) $_SESSION['user']['id'] && !estAdmin()) {
    http_response_code(403);
    include __DIR__ . '/../erreur-403.php';
    exit;
} elseif ($controller->Delete($id)) {
    $_SESSION['message'] = 'Commentaire supprimé.';
} else {
    $_SESSION['erreur'] = 'Impossible de supprimer le commentaire.';
}
header('Location: article-detail.php?id=' . (int) ($commentaire['article_id'] ?? 0) . '#commentaires');
exit;
