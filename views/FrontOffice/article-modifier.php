<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/HashtagController.php';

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
        $statut = $article['statut'] ?? 'visible';
        $dateProgrammee = $article['date_programmee'] ?? null;
        if (isset($_POST['brouillon'])) $statut = 'brouillon';
        elseif (isset($_POST['programmer'])) {
            $timestamp = strtotime(trim($_POST['date_programmee'] ?? ''));
            if ($timestamp === false || $timestamp <= time()) {
                $erreurs['date_programmee'] = 'Choisissez une date future valide.';
            } else {
                $statut = 'programme';
                $dateProgrammee = date('Y-m-d H:i:s', $timestamp);
            }
        } elseif (isset($_POST['publier'])) $statut = 'visible';
    }
    if (empty($erreurs)) {
        if ($articleController->mettreAJourPublicationAvancee(
            $id, $brouillon['titre'], $brouillon['contenu'],
            trim($_POST['categorie'] ?? ($article['categorie'] ?? 'General')),
            $statut, $dateProgrammee
        )) {
            (new HashtagController())->synchroniser($id, $brouillon['contenu'], preg_split('/[\s,]+/', trim($_POST['hashtags'] ?? ''), -1, PREG_SPLIT_NO_EMPTY));
            $_SESSION['message'] = $statut === 'brouillon' ? 'Brouillon enregistré.' : ($statut === 'programme' ? 'Programmation mise à jour.' : 'Article modifié avec succès.');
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
            <label for="contenu-saisie" class="form-label">Contenu</label>
            <textarea id="contenu-saisie" name="contenu" class="form-control <?= isset($erreurs['contenu']) ? 'is-invalid' : '' ?>" rows="10"
              data-regle="texte" data-min="30" data-max="10000" data-compteur="10000"><?= htmlspecialchars($brouillon['contenu']) ?></textarea>
            <?php if (isset($erreurs['contenu'])): ?><div class="invalid-feedback"><?= htmlspecialchars($erreurs['contenu']) ?></div><?php endif; ?>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="categorie" class="form-label">Catégorie</label>
              <select id="categorie" name="categorie" class="form-select">
                <?php foreach (['General','Santé','Conseils','Nutrition','Bien-être','Prévention','Communauté'] as $categorie): ?>
                  <option value="<?= htmlspecialchars($categorie) ?>" <?= (($article['categorie'] ?? 'General') === $categorie) ? 'selected' : '' ?>><?= htmlspecialchars($categorie) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label for="hashtags" class="form-label">Hashtags</label>
              <input id="hashtags" name="hashtags" type="text" class="form-control" value="<?= htmlspecialchars($_POST['hashtags'] ?? '') ?>" placeholder="#Santé #Conseils">
            </div>
          </div>
          <div class="mb-3">
            <label for="date_programmee" class="form-label">Date de programmation</label>
            <input id="date_programmee" name="date_programmee" type="datetime-local" class="form-control <?= isset($erreurs['date_programmee']) ? 'is-invalid' : '' ?>"
              value="<?= htmlspecialchars($article['date_programmee'] ? date('Y-m-d\TH:i', strtotime($article['date_programmee'])) : ($_POST['date_programmee'] ?? '')) ?>">
            <?php if (isset($erreurs['date_programmee'])): ?><div class="invalid-feedback"><?= htmlspecialchars($erreurs['date_programmee']) ?></div><?php endif; ?>
          </div>
          <button type="submit" name="publier" value="1" class="btn btn-vivora">Publier</button>
          <button type="submit" name="brouillon" value="1" class="btn btn-outline-secondary">Enregistrer comme brouillon</button>
          <button type="submit" name="programmer" value="1" class="btn btn-outline-vivora">Programmer</button>
          <a href="article-detail.php?id=<?= $id ?>" class="btn btn-outline-secondary">Annuler</a>
        </form>
      </div>
    </section>
<?php include __DIR__ . '/includes/footer.php'; ?>
