<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';
require_once __DIR__ . '/../../controllers/ModerationController.php';

exigerAdmin();
$articleController = new ArticleController();
$commentaireController = new CommentaireController();
$moderationController = new ModerationController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $type = $_POST['type'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $ancien = '';
    $nouveau = '';
    $ok = false;
    if ($type === 'article') {
        $article = $articleController->getArticleById($id);
        $ancien = $article['statut'] ?? '';
        if ($action === 'accepter') { $nouveau = 'visible'; $ok = $articleController->mettreAJourPublicationAvancee($id, $article['titre'], $article['contenu'], $article['categorie'] ?? 'General', 'visible', null); }
        if ($action === 'masquer') { $nouveau = 'masque'; $ok = $articleController->mettreAJourPublicationAvancee($id, $article['titre'], $article['contenu'], $article['categorie'] ?? 'General', 'masque', null); }
    } elseif ($type === 'commentaire') {
        $commentaire = $commentaireController->getCommentaireById($id);
        $ancien = $commentaire['statut'] ?? '';
        if ($action === 'accepter') { $nouveau = 'visible'; $ok = $commentaireController->rendreVisible($id); }
        if ($action === 'masquer') { $nouveau = 'masque'; $ok = $commentaireController->masquer($id); }
    }
    if ($ok) {
        $moderationController->enregistrerHistorique($type, $id, $ancien, $nouveau, $_SESSION['user']['id'], 'Décision administrative');
        $_SESSION['message'] = 'Décision de modération enregistrée.';
    } else {
        $_SESSION['erreur'] = 'Action impossible.';
    }
    header('Location: moderer-contenus.php');
    exit;
}

$db = config::getConnexion();
$articles = $db->query('SELECT a.*, u.prenom, u.nom FROM article a LEFT JOIN utilisateur u ON u.id=a.auteur_id WHERE a.statut IN ("en_attente","masque") ORDER BY a.score_spam DESC, a.date_publication DESC')->fetchAll();
$commentaires = $db->query('SELECT c.*, u.prenom, u.nom FROM commentaire c LEFT JOIN utilisateur u ON u.id=c.utilisateur_id WHERE c.statut IN ("en_attente","masque") OR c.score_spam>=30 ORDER BY c.score_spam DESC, c.date_commentaire DESC')->fetchAll();

$titre = 'Modération automatique';
$menu = 'moderer-contenus';
include __DIR__ . '/includes/header.php';
?>
<div class="card mb-4"><div class="card-header"><h3 class="card-title">Publications suspectes</h3></div><div class="card-body p-0 table-responsive"><table class="table table-striped mb-0"><thead><tr><th>Publication</th><th>Auteur</th><th>Score</th><th>Motif</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($articles as $article): ?><tr><td><?= htmlspecialchars($article['titre']) ?></td><td><?= htmlspecialchars(($article['prenom'] ?? '') . ' ' . ($article['nom'] ?? '')) ?></td><td><?= (int) $article['score_spam'] ?></td><td><?= htmlspecialchars($article['motif_detection'] ?? '') ?></td><td><form method="post" class="d-inline"><?= champJeton() ?><input type="hidden" name="type" value="article"><input type="hidden" name="id" value="<?= (int) $article['id'] ?>"><input type="hidden" name="action" value="accepter"><button class="btn btn-sm btn-outline-success">Accepter</button></form><form method="post" class="d-inline"><?= champJeton() ?><input type="hidden" name="type" value="article"><input type="hidden" name="id" value="<?= (int) $article['id'] ?>"><input type="hidden" name="action" value="masquer"><button class="btn btn-sm btn-outline-danger">Masquer</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<div class="card"><div class="card-header"><h3 class="card-title">Commentaires suspects</h3></div><div class="card-body p-0 table-responsive"><table class="table table-striped mb-0"><thead><tr><th>Commentaire</th><th>Auteur</th><th>Score</th><th>Motif</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($commentaires as $commentaire): ?><tr><td><?= htmlspecialchars($commentaire['contenu']) ?></td><td><?= htmlspecialchars(($commentaire['prenom'] ?? '') . ' ' . ($commentaire['nom'] ?? '')) ?></td><td><?= (int) $commentaire['score_spam'] ?></td><td><?= htmlspecialchars($commentaire['motif_detection'] ?? '') ?></td><td><form method="post" class="d-inline"><?= champJeton() ?><input type="hidden" name="type" value="commentaire"><input type="hidden" name="id" value="<?= (int) $commentaire['id'] ?>"><input type="hidden" name="action" value="accepter"><button class="btn btn-sm btn-outline-success">Accepter</button></form><form method="post" class="d-inline"><?= champJeton() ?><input type="hidden" name="type" value="commentaire"><input type="hidden" name="id" value="<?= (int) $commentaire['id'] ?>"><input type="hidden" name="action" value="masquer"><button class="btn btn-sm btn-outline-danger">Masquer</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
