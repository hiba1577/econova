<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/JournalController.php';

exigerAdmin();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$controller = new ArticleController();
$article = $controller->getArticleById($id);
if (!$article) {
    $_SESSION['erreur'] = 'Article introuvable.';
} elseif ($controller->Delete($id)) {
    (new JournalController())->ajouter('suppression', $id, 'Article supprimé : ' . mb_substr($article['titre'], 0, 100));
    $_SESSION['message'] = 'Article supprimé. Ses commentaires ont également été supprimés.';
} else {
    $_SESSION['erreur'] = 'Impossible de supprimer l’article.';
}
header('Location: articles-liste.php');
exit;
