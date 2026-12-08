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
$articles = $articleController->readArticlesByAuteur($_SESSION['user']['id']);
$titre = 'Mes articles';
$pageActive = 'communaute';
include __DIR__ . '/includes/header.php';
?>
    <section class="section">
      <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h2 class="h4 mb-0"><?= count($articles) ?> article(s)</h2>
          <a href="article-ajout.php" class="btn btn-vivora"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nouvel article</a>
        </div>
        <?php if (empty($articles)): ?><p>Aucun article publié.</p><?php endif; ?>
        <?php foreach ($articles as $article): ?>
          <article class="border rounded p-3 mb-3">
            <h3 class="h5"><a href="article-detail.php?id=<?= (int) $article['id'] ?>"><?= htmlspecialchars($article['titre']) ?></a></h3>
            <p class="small text-muted"><?= (int) $article['nb_commentaires'] ?> commentaire(s) · <?= htmlspecialchars(date('d/m/Y', strtotime($article['date_publication']))) ?></p>
            <a href="article-modifier.php?id=<?= (int) $article['id'] ?>" class="btn btn-sm btn-outline-secondary">Modifier</a>
            <form method="post" action="article-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer cet article et ses commentaires ?');">
              <?= champJeton() ?>
              <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
              <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
            </form>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
<?php include __DIR__ . '/includes/footer.php'; ?>
