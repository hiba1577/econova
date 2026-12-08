<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';

$articleController = new ArticleController();
$recherche = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$parPage = ArticleController::PAR_PAGE;
$total = $articleController->compterArticles($recherche);
$pages = max(1, (int) ceil($total / $parPage));
if ($page > $pages) $page = $pages;
$articles = $articleController->readArticles($recherche, $page);

$titre = 'Communauté';
$sousTitre = 'Articles, conseils et échanges de la communauté Vivora';
$pageActive = 'communaute';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <form method="get" action="articles.php" class="row g-2 mb-4" role="search">
          <div class="col-md-9">
            <label for="q" class="visually-hidden">Rechercher dans les articles</label>
            <input id="q" name="q" type="search" class="form-control" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher un article">
          </div>
          <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-vivora w-100"><i class="bi bi-search" aria-hidden="true"></i> Rechercher</button>
            <?php if ($recherche !== ''): ?><a href="articles.php" class="btn btn-outline-secondary" aria-label="Effacer la recherche"><i class="bi bi-x-lg"></i></a><?php endif; ?>
          </div>
        </form>

        <?php if (empty($articles)): ?>
          <p class="text-center" role="status">Aucun article trouvé.</p>
        <?php else: ?>
          <div class="row gy-4">
            <?php foreach ($articles as $article): ?>
              <div class="col-lg-4 col-md-6">
                <article class="carte-campagne h-100" aria-labelledby="article-<?= (int) $article['id'] ?>">
                  <h2 class="h5" id="article-<?= (int) $article['id'] ?>">
                    <a href="article-detail.php?id=<?= (int) $article['id'] ?>"><?= htmlspecialchars($article['titre']) ?></a>
                  </h2>
                  <p class="small text-muted">
                    <?= htmlspecialchars(($article['prenom'] ?? '') . ' ' . ($article['nom'] ?? 'Auteur supprimé')) ?>
                    · <?= htmlspecialchars(date('d/m/Y', strtotime($article['date_publication']))) ?>
                  </p>
                  <p><?= htmlspecialchars($articleController->extrait($article['contenu'])) ?></p>
                  <p class="small"><i class="bi bi-chat-left-text" aria-hidden="true"></i> <?= (int) $article['nb_commentaires'] ?> commentaire(s)</p>
                  <a href="article-detail.php?id=<?= (int) $article['id'] ?>" class="btn btn-vivora">Lire l’article</a>
                </article>
              </div>
            <?php endforeach; ?>
          </div>
          <?php if ($pages > 1): ?>
            <nav class="mt-4" aria-label="Pagination des articles">
              <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                  <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                    <a class="page-link" href="articles.php?q=<?= urlencode($recherche) ?>&page=<?= (int) $i ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= htmlspecialchars((string) $i) ?></a>
                  </li>
                <?php endfor; ?>
              </ul>
            </nav>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
