<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';

exigerConnexion();
$articleController = new ArticleController();
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$article = $articleController->getArticleById($id);
if (!$article || !$articleController->peutModifier($article, $_SESSION['user'])) {
    http_response_code(403);
    include __DIR__ . '/../erreur-403.php';
    exit;
}

$brouillon = ['titre' => $article['titre'], 'contenu' => $article['contenu']];
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $brouillon = ['titre' => trim($_POST['titre'] ?? ''), 'contenu' => trim($_POST['contenu'] ?? '')];
    $erreurs = $articleController->valider($brouillon);
    if (empty($erreurs)) {
        if ($articleController->Update(new Article($id, $article['auteur_id'], $brouillon['titre'], $brouillon['contenu']), $id)) {
            $_SESSION['message'] = 'Article modifié avec succès.';
            header('Location: article-detail.php?id=' . $id);
            exit;
        }
        $erreurs['general'] = 'Impossible de modifier l’article.';
    }
}

$titre = 'Modifier un article';
$pageActive = 'communaute';
include __DIR__ . '/includes/header.php';
?>
    <section class="section">
      <div class="container">
        <form method="post" action="article-modifier.php?id=<?= $id ?>" novalidate class="col-lg-8 mx-auto">
          <?= champJeton() ?>
          <input type="hidden" name="id" value="<?= $id ?>">
          <?php if (isset($erreurs['general'])): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($erreurs['general']) ?></div><?php endif; ?>
          <div class="mb-3">
            <label for="titre" class="form-label">Titre</label>
            <input id="titre" name="titre" type="text" class="form-control <?= isset($erreurs['titre']) ? 'is-invalid' : '' ?>"
              value="<?= htmlspecialchars($brouillon['titre']) ?>" data-regle="texte" data-min="5" data-max="150">
            <?php if (isset($erreurs['titre'])): ?><div class="invalid-feedback"><?= htmlspecialchars($erreurs['titre']) ?></div><?php endif; ?>
          </div>
          <div class="mb-3">
            <label for="contenu" class="form-label">Contenu</label>
            <textarea id="contenu" name="contenu" class="form-control <?= isset($erreurs['contenu']) ? 'is-invalid' : '' ?>" rows="10"
              data-regle="texte" data-min="30" data-max="10000" data-compteur="10000"><?= htmlspecialchars($brouillon['contenu']) ?></textarea>
            <?php if (isset($erreurs['contenu'])): ?><div class="invalid-feedback"><?= htmlspecialchars($erreurs['contenu']) ?></div><?php endif; ?>
          </div>
          <button type="submit" class="btn btn-vivora">Enregistrer</button>
          <a href="article-detail.php?id=<?= $id ?>" class="btn btn-outline-secondary">Annuler</a>
        </form>
      </div>
    </section>
<?php include __DIR__ . '/includes/footer.php'; ?>
