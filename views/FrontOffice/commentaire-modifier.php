<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';

exigerConnexion();
$controller = new CommentaireController();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$commentaire = $controller->getCommentaireById($id);
$peutModifier = $commentaire && ((int) $commentaire['utilisateur_id'] === (int) $_SESSION['user']['id'] || estAdmin());

if (!$commentaire || !$peutModifier) {
    http_response_code(403);
    include __DIR__ . '/../erreur-403.php';
    exit;
}

$contenu = $commentaire['contenu'];
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $contenu = trim($_POST['contenu'] ?? '');
    $erreurs = $controller->valider(['contenu' => $contenu]);
    if (empty($erreurs) && $controller->Update($id, $contenu)) {
        $_SESSION['message'] = 'Commentaire modifié avec succès.';
        header('Location: article-detail.php?id=' . (int) $commentaire['article_id'] . '#commentaires');
        exit;
    }
    if (empty($erreurs)) $erreurs['general'] = 'Impossible de modifier le commentaire.';
}

$titre = 'Modifier le commentaire';
$pageActive = 'communaute';
include __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container">
  <form method="post" action="commentaire-modifier.php" novalidate class="col-lg-8 mx-auto formulaire-vivora">
    <?= champJeton() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <?php if (!empty($erreurs['general'])): ?><div class="alert alert-danger"><?= htmlspecialchars($erreurs['general']) ?></div><?php endif; ?>
    <label for="contenu-saisie" class="form-label">Commentaire</label>
    <textarea id="contenu-saisie" name="contenu" class="form-control <?= isset($erreurs['contenu']) ? 'is-invalid' : '' ?>" rows="5" maxlength="1000"><?= htmlspecialchars($contenu) ?></textarea>
    <?php if (isset($erreurs['contenu'])): ?><div class="invalid-feedback"><?= htmlspecialchars($erreurs['contenu']) ?></div><?php endif; ?>
    <div class="mt-3">
      <button type="submit" class="btn btn-vivora">Enregistrer</button>
      <a href="article-detail.php?id=<?= (int) $commentaire['article_id'] ?>" class="btn btn-outline-secondary">Annuler</a>
    </div>
  </form>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
