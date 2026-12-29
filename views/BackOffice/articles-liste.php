<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';

exigerAdmin();
$articleController = new ArticleController();
$recherche = trim($_GET['q'] ?? '');
$tri = $_GET['tri'] ?? 'recent';
$statutFiltre = $_GET['statut'] ?? 'tous';
if (!in_array($statutFiltre, ['tous','visible','brouillon','en_attente','masque','programme'], true)) $statutFiltre='tous';
$nombrePages = (int) ceil($articleController->compterArticles($recherche) / ArticleController::PAR_PAGE);
$articles = [];
for ($page = 1; $page <= $nombrePages; $page++) {
    $articles = array_merge($articles, $articleController->readArticles($recherche, $page, $tri));
}
if ($tri === 'titre') usort($articles, function ($a, $b) { return strcasecmp($a['titre'], $b['titre']); });
if ($statutFiltre !== 'tous') {
    $articles = array_values(array_filter($articles, function ($article) use ($statutFiltre) {
        return ($article['statut'] ?? 'visible') === $statutFiltre;
    }));
}

$titre = 'Liste des articles';
$menu = 'articles';
include __DIR__ . '/includes/header.php';
?>
        <div class="card mb-4">
          <div class="card-body">
            <form method="get" action="articles-liste.php" class="row g-3 align-items-end">
              <div class="col-md-6">
                <label for="q" class="form-label">Recherche</label>
                <input id="q" name="q" type="search" class="form-control" value="<?= htmlspecialchars($recherche) ?>">
              </div>
              <div class="col-md-3">
                <label for="tri" class="form-label">Tri</label>
                <select id="tri" name="tri" class="form-select">
                  <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récents</option>
                  <option value="titre" <?= $tri === 'titre' ? 'selected' : '' ?>>Titre</option>
                </select>
              </div>
              <div class="col-md-3">
                <label for="statut" class="form-label">Statut</label>
                <select id="statut" name="statut" class="form-select">
                  <?php foreach (['tous'=>'Tous','visible'=>'Visibles','brouillon'=>'Brouillons','en_attente'=>'En attente','masque'=>'Masqués','programme'=>'Programmées'] as $valeur=>$label): ?>
                    <option value="<?= htmlspecialchars($valeur) ?>" <?= $statutFiltre === $valeur ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3"><button type="submit" class="btn btn-vivora w-100">Appliquer</button></div>
            </form>
          </div>
        </div>
        <div class="card mb-4">
          <div class="card-header"><h3 class="card-title"><?= count($articles) ?> article(s)</h3></div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead><tr><th>Titre</th><th>Auteur</th><th>Date</th><th>Commentaires</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
                <?php if (empty($articles)): ?><tr><td colspan="5" class="text-center">Aucun article.</td></tr><?php endif; ?>
                <?php foreach ($articles as $article): ?>
                  <tr>
                    <td><a href="../FrontOffice/article-detail.php?id=<?= (int) $article['id'] ?>"><?= htmlspecialchars($article['titre']) ?></a></td>
                    <td><?= htmlspecialchars(($article['prenom'] ?? '') . ' ' . ($article['nom'] ?? 'Auteur supprimé')) ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($article['date_publication']))) ?></td>
                    <td><?= (int) $article['nb_commentaires'] ?></td>
                    <td class="text-end">
                      <a href="../FrontOffice/article-modifier.php?id=<?= (int) $article['id'] ?>" class="btn btn-sm btn-outline-secondary" aria-label="Modifier"><i class="bi bi-pencil"></i></a>
                      <form method="post" action="article-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer cet article et tous ses commentaires ?');">
                        <?= champJeton() ?>
                        <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Supprimer"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
<?php include __DIR__ . '/includes/footer.php'; ?>
