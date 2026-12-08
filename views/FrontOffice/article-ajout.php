<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';

exigerConnexion();
$articleController = new ArticleController();
if (!$articleController->peutPublier($_SESSION['user'])) {
    http_response_code(403);
    include __DIR__ . '/../erreur-403.php';
    exit;
}

$brouillon = $_SESSION['brouillon_article'] ?? ['titre' => '', 'contenu' => ''];
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $brouillon = ['titre' => trim($_POST['titre'] ?? ''), 'contenu' => trim($_POST['contenu'] ?? '')];
    $erreurs = $articleController->valider($brouillon);
    if (empty($erreurs)) {
        $article = new Article(null, $_SESSION['user']['id'], $brouillon['titre'], $brouillon['contenu']);
        $id = $articleController->Create($article);
        if ($id) {
            unset($_SESSION['brouillon_article']);
            $_SESSION['message'] = 'Article publié avec succès.';
            header('Location: article-detail.php?id=' . $id);
            exit;
        }
        $erreurs['general'] = 'Impossible de publier l’article.';
    }
    $_SESSION['brouillon_article'] = $brouillon;
}

$titre = 'Publier un article';
$sousTitre = 'Partagez une information utile avec la communauté';
$pageActive = 'communaute';
include __DIR__ . '/includes/header.php';
?>
    <section class="section">
      <div class="container">
        <form method="post" action="article-ajout.php" novalidate class="col-lg-8 mx-auto">
          <?= champJeton() ?>
          <?php if (!empty($erreurs['general'])): ?><div class="alert alert-danger"><?= htmlspecialchars($erreurs['general']) ?></div><?php endif; ?>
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
          <button type="submit" class="btn btn-vivora">Publier</button>
          <a href="mes-articles.php" class="btn btn-outline-secondary">Mes articles</a>
        </form>
      </div>
    </section>
<?php include __DIR__ . '/includes/footer.php'; ?>
