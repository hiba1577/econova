<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';

exigerConnexion();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$motif = trim($_POST['motif'] ?? '');
$controller = new ArticleController();
$article = $controller->getArticleById($id);
if (!$article) {
    $_SESSION['erreur'] = 'Article introuvable.';
} elseif ($motif === '' || mb_strlen($motif) > 255) {
    $_SESSION['erreur'] = 'Le motif doit contenir entre 1 et 255 caractères.';
} elseif ($controller->signaler($id, $_SESSION['user']['id'], $motif)) {
    $_SESSION['message'] = 'Merci, la publication a été signalée à la modération.';
} else {
    $_SESSION['erreur'] = 'Impossible de signaler cette publication.';
}
header('Location: article-detail.php?id=' . $id);
exit;
