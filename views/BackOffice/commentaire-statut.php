<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';
require_once __DIR__ . '/../../controllers/JournalController.php';

exigerAdmin();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$controller = new CommentaireController();
$commentaire = $controller->getCommentaireById($id);
$ok = false;
if ($commentaire) {
    if ($action === 'masquer') $ok = $controller->masquer($id);
    elseif ($action === 'rendre_visible') $ok = $controller->rendreVisible($id);
    elseif ($action === 'ignorer') $ok = $controller->ignorerSignalement($id);
    elseif ($action === 'supprimer') $ok = $controller->Delete($id);
}
if (!$commentaire) {
    $_SESSION['erreur'] = 'Commentaire introuvable.';
} elseif (!$ok) {
    $_SESSION['erreur'] = 'Action de modération invalide ou impossible.';
} else {
    $libelles = ['masquer' => 'Commentaire masqué', 'rendre_visible' => 'Commentaire rendu visible', 'ignorer' => 'Signalement ignoré', 'supprimer' => 'Commentaire supprimé'];
    (new JournalController())->ajouter('modération', $id, $libelles[$action]);
    $_SESSION['message'] = $libelles[$action] . '.';
}
header('Location: commentaires-liste.php');
exit;
