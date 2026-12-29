<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/ReactionController.php';
require_once __DIR__ . '/../../controllers/HashtagController.php';

$articleController = new ArticleController();
$recherche = trim($_GET['q'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$tri = $_GET['tri'] ?? 'recent';
if (!in_array($tri, ['recent', 'commentaires', 'titre'], true)) $tri = 'recent';
$parPage = ArticleController::PAR_PAGE;
$criteres = [
    'q' => $recherche,
    'hashtag' => trim($_GET['hashtag'] ?? ''),
    'categorie' => trim($_GET['categorie'] ?? ''),
    'du' => trim($_GET['du'] ?? ''),
    'au' => trim($_GET['au'] ?? ''),
    'tri' => $tri
];
$total = $articleController->compterRechercheAvancee($criteres);
$pages = max(1, (int) ceil($total / $parPage));
if ($page > $pages) $page = $pages;
$articles = $articleController->rechercherAvancee($criteres, $page, $parPage);
$reactionController = new ReactionController();
$hashtagController = new HashtagController();
$hashtagsPopulaires = $hashtagController->populaires(12);
$articlesPopulaires = $articleController->populaires(5);

$titre = 'Communauté';
$sousTitre = 'Articles, conseils et échanges de la communauté Vivora';
$pageActive = 'communaute';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <?php if (estConnecte() && $articleController->peutPublier($_SESSION['user'])): ?>
          <div class="formulaire-vivora mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
              <h2 class="h5 mb-1">Partager avec la communauté</h2>
              <p class="text-muted mb-0">Publiez une idée, une expérience ou un conseil utile.</p>
            </div>
            <a href="article-ajout.php" class="btn btn-vivora"><i class="bi bi-plus-lg" aria-hidden="true"></i> Nouvelle publication</a>
          </div>
        <?php elseif (!estConnecte()): ?>
          <div class="formulaire-vivora mb-4">
            <a href="connexion.php">Connectez-vous</a> pour publier, commenter ou réagir.
          </div>
        <?php endif; ?>
        <form id="recherche-avancee" method="get" action="articles.php" class="row g-2 mb-4 align-items-end" role="search">
          <div class="col-md-9">
            <label for="q" class="visually-hidden">Rechercher dans les articles</label>
            <input id="q" name="q" type="search" class="form-control" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher un article">
          </div>
          <div class="col-md-2">
            <label for="tri" class="visually-hidden">Trier les publications</label>
            <select id="tri" name="tri" class="form-select">
              <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
              <option value="commentaires" <?= $tri === 'commentaires' ? 'selected' : '' ?>>Plus commentées</option>
              <option value="titre" <?= $tri === 'titre' ? 'selected' : '' ?>>Titre</option>
            </select>
          </div>
          <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-vivora w-100"><i class="bi bi-search" aria-hidden="true"></i> Rechercher</button>
            <?php if ($recherche !== ''): ?><a href="articles.php" class="btn btn-outline-secondary" aria-label="Effacer la recherche"><i class="bi bi-x-lg"></i></a><?php endif; ?>
          </div>
          <div class="col-md-3">
            <label for="hashtag" class="form-label">Hashtag</label>
            <input id="hashtag" name="hashtag" type="text" class="form-control" value="<?= htmlspecialchars($_GET['hashtag'] ?? '') ?>" placeholder="#Santé">
          </div>
          <div class="col-md-3">
            <label for="categorie" class="form-label">Catégorie</label>
            <select id="categorie" name="categorie" class="form-select">
              <option value="">Toutes</option>
              <?php foreach (['General','Santé','Conseils','Nutrition','Bien-être','Prévention','Communauté'] as $categorie): ?>
                <option value="<?= htmlspecialchars($categorie) ?>" <?= (($_GET['categorie'] ?? '') === $categorie) ? 'selected' : '' ?>><?= htmlspecialchars($categorie) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-2">
            <label for="du" class="form-label">Du</label>
            <input id="du" name="du" type="date" class="form-control" value="<?= htmlspecialchars($_GET['du'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <label for="au" class="form-label">Au</label>
            <input id="au" name="au" type="date" class="form-control" value="<?= htmlspecialchars($_GET['au'] ?? '') ?>">
          </div>
          <div class="col-md-2">
            <a href="articles.php" class="btn btn-outline-secondary w-100">Réinitialiser</a>
          </div>
        </form>

        <?php if (!empty($hashtagsPopulaires)): ?>
          <div class="formulaire-vivora mb-4">
            <h2 class="h5">Tendances et hashtags populaires</h2>
            <div class="d-flex flex-wrap gap-2">
              <?php foreach ($hashtagsPopulaires as $hashtagPopulaire): ?>
                <a class="btn btn-sm btn-outline-vivora" href="articles.php?hashtag=<?= urlencode($hashtagPopulaire['nom_normalise']) ?>">
                  #<?= htmlspecialchars($hashtagPopulaire['nom_normalise']) ?> <span class="badge text-bg-light"><?= (int) $hashtagPopulaire['total'] ?></span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($articlesPopulaires)): ?>
          <section class="mb-4" aria-labelledby="titre-populaires">
            <h2 id="titre-populaires" class="h4">Publications populaires</h2>
            <div class="row gy-3">
              <?php foreach ($articlesPopulaires as $populaire): ?>
                <div class="col-md-4">
                  <article class="carte-campagne h-100">
                    <h3 class="h6"><a href="article-detail.php?id=<?= (int) $populaire['id'] ?>"><?= htmlspecialchars($populaire['titre']) ?></a></h3>
                    <p class="small text-muted"><?= (int) $populaire['nb_commentaires'] ?> commentaires · <?= (int) $populaire['nb_reactions'] ?> réactions</p>
                  </article>
                </div>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if (empty($articles)): ?>
          <p class="text-center" role="status">Aucun article trouvé.</p>
        <?php else: ?>
          <div id="resultats-recherche" class="row gy-4">
            <?php foreach ($articles as $article): ?>
              <?php $reactionArticle = $reactionController->compteArticle((int) $article['id']); ?>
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
                  <?php $hashtagsArticle = $hashtagController->lireArticle((int) $article['id']); ?>
                  <?php if (!empty($hashtagsArticle)): ?>
                    <p class="small">
                      <?php foreach ($hashtagsArticle as $hashtagArticle): ?>
                        <a href="articles.php?hashtag=<?= urlencode($hashtagArticle['nom_normalise']) ?>">#<?= htmlspecialchars($hashtagArticle['nom_normalise']) ?></a>
                      <?php endforeach; ?>
                    </p>
                  <?php endif; ?>
                  <p class="small">
                    <i class="bi bi-chat-left-text" aria-hidden="true"></i> <?= (int) $article['nb_commentaires'] ?> commentaire(s)
                    <span class="ms-2">❤️ <?= (int) $reactionArticle['total'] ?> réaction(s)</span>
                  </p>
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
                    <a class="page-link" href="articles.php?q=<?= urlencode($recherche) ?>&tri=<?= urlencode($tri) ?>&page=<?= (int) $i ?>" <?= $i === $page ? 'aria-current="page"' : '' ?>><?= htmlspecialchars((string) $i) ?></a>
                  </li>
                <?php endfor; ?>
              </ul>
            </nav>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </section>

<script>
(function () {
  const form = document.getElementById('recherche-avancee');
  if (!form) return;
  function echappe(valeur) {
    const element = document.createElement('span');
    element.textContent = valeur == null ? '' : String(valeur);
    return element.innerHTML;
  }
  let timer = null;
  const champs = form.querySelectorAll('input[type="search"], input[type="text"], input[type="date"], select');
  champs.forEach(function (champ) {
    champ.addEventListener('change', lancer);
    if (champ.type === 'search' || champ.type === 'text') champ.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(lancer, 350);
    });
  });
  function lancer() {
    const params = new URLSearchParams(new FormData(form));
    fetch('recherche-ajax.php?' + params.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (reponse) { return reponse.json(); })
      .then(function (data) {
        if (!data.success) return;
        let zone = document.getElementById('resultats-recherche');
        if (!zone) {
          zone = document.createElement('div');
          zone.id = 'resultats-recherche';
          zone.className = 'row gy-4';
          form.parentNode.insertBefore(zone, form.nextSibling);
        }
        if (!data.items.length) {
          zone.innerHTML = '<p class="text-center w-100" role="status">Aucun article trouvé.</p>';
          return;
        }
        zone.innerHTML = data.items.map(function (article) {
          const hashtags = article.hashtags.map(function (h) {
            return '<a class="me-1" href="articles.php?hashtag=' + encodeURIComponent(h) + '">#' + echappe(h) + '</a>';
          }).join('');
          return '<div class="col-lg-4 col-md-6"><article class="carte-campagne h-100">' +
            '<h2 class="h5"><a href="article-detail.php?id=' + article.id + '">' + echappe(article.titre) + '</a></h2>' +
            '<p class="small text-muted">' + echappe(article.auteur) + ' · ' + echappe(article.date) + '</p>' +
            '<p>' + echappe(article.contenu) + '</p>' +
            '<p class="small">' + hashtags + '</p>' +
            '<p class="small"><i class="bi bi-chat-left-text"></i> ' + article.commentaires + ' commentaire(s)</p>' +
            '<a href="article-detail.php?id=' + article.id + '" class="btn btn-vivora">Lire l’article</a></article></div>';
        }).join('');
      })
      .catch(function () {});
  }
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
