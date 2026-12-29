<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';
exigerConnexion();
verifierFormulaire();

$articleId = (int) ($_POST['article_id'] ?? 0);
$contenu = trim($_POST['contenu'] ?? '');
$commentaireController = new CommentaireController();
$erreurs = $commentaireController->valider(['contenu' => $contenu]);
if (!empty($erreurs)) {
    $_SESSION['erreur'] = implode(' ', $erreurs);
    $_SESSION['brouillon_commentaire'] = ['contenu' => $contenu];
} elseif ($commentaireController->spamBloque($_SESSION['user']['id'])) {
    $_SESSION['erreur'] = 'Veuillez attendre 10 secondes entre deux commentaires.';
} else {
    $articleController = new ArticleController();
    $article = $articleController->getArticleById($articleId);
    if (!$article) {
        $_SESSION['erreur'] = 'Article introuvable.';
        header('Location: articles.php');
        exit;
    }
    $signale = $commentaireController->contientMotInterdit($contenu) ? 1 : 0;
    $id = $commentaireController->Create(new Commentaire(
        null, $articleId, $_SESSION['user']['id'], $contenu, null, $signale, 'visible'
    ));
    if ($id) {
        if ($article['auteur_id'] !== null && (int) $article['auteur_id'] !== (int) $_SESSION['user']['id']) {
            $message = $_SESSION['user']['prenom'] . ' ' . $_SESSION['user']['nom'] .
                ' a commenté votre article « ' . mb_substr($article['titre'], 0, 100) . ' »';
            $controleurNotifications = __DIR__ . '/../../controllers/NotificationController.php';
            $modeleNotification = __DIR__ . '/../../models/Notification.php';
            if (is_file($controleurNotifications) && is_file($modeleNotification)) {
                require_once $controleurNotifications;
                require_once $modeleNotification;
                $notification = new Notification(null, (int) $article['auteur_id'], mb_substr($message, 0, 255), 0, null, 'article-detail.php?id=' . $articleId . '#commentaires');
                if (!(new NotificationController())->Create($notification)) {
                    error_log('Échec de la notification liée au commentaire ' . $id . '.');
                    $_SESSION['erreur'] = 'Votre commentaire est publié, mais la notification de l’auteur a échoué.';
                }
            } else {
                error_log('NotificationController ou models/Notification.php est absent : notification du commentaire non envoyée.');
                $_SESSION['erreur'] = 'Votre commentaire est publié, mais le service de notification est indisponible.';
            }
        }
        $_SESSION['message'] = 'Votre commentaire a été publié.';
    } else {
        $_SESSION['erreur'] = 'Impossible de publier le commentaire.';
    }
}
header('Location: article-detail.php?id=' . $articleId . '#commentaires');
exit;
