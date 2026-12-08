<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';

exigerConnexion();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$commentaireController = new CommentaireController();
$commentaire = $commentaireController->getCommentaireById($id);
if (!$commentaire) {
    $_SESSION['erreur'] = 'Commentaire introuvable.';
} elseif ((int) $commentaire['utilisateur_id'] === (int) $_SESSION['user']['id']) {
    $_SESSION['erreur'] = 'Vous ne pouvez pas signaler votre propre commentaire.';
} elseif ($commentaireController->signaler($id, $_SESSION['user']['id'])) {
    $_SESSION['message'] = 'Merci, le commentaire a été signalé à la modération.';
} else {
    $_SESSION['erreur'] = 'Impossible de signaler ce commentaire.';
}
header('Location: article-detail.php?id=' . (int) ($commentaire['article_id'] ?? 0) . '#commentaires');
exit;
