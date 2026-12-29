<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';

exigerConnexion();
verifierFormulaire();
$id = (int) ($_POST['id'] ?? 0);
$controller = new ArticleController();
$article = $controller->getArticleById($id);
if (!$article || !$controller->peutModifier($article, $_SESSION['user'])) {
    http_response_code(403);
    include __DIR__ . '/../erreur-403.php';
    exit;
}
if ($controller->Delete($id)) {
    if (estAdmin()) {
        require_once __DIR__ . '/../../controllers/JournalController.php';
        (new JournalController())->ajouter('suppression', $id, 'Article supprimé : ' . mb_substr($article['titre'], 0, 100));
    }
    $_SESSION['message'] = 'Article supprimé.';
} else {
    $_SESSION['erreur'] = 'Impossible de supprimer l’article.';
}
header('Location: mes-articles.php');
exit;
