<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';

$id = (int) ($_GET['id'] ?? 0);
$articleController = new ArticleController();
$commentaireController = new CommentaireController();
$article = $articleController->getArticleById($id);
if (!$article) {
    $_SESSION['erreur'] = 'Article introuvable.';
    header('Location: articles.php');
    exit;
}
$commentaires = $commentaireController->readCommentairesByArticle($id);

$titre = $article['titre'];
$sousTitre = 'Publié le ' . date('d/m/Y à H:i', strtotime($article['date_publication'])) .
    ' par ' . (($article['prenom'] ?? '') . ' ' . ($article['nom'] ?? 'Auteur supprimé'));
$pageActive = 'communaute';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <article>
          <div class="mb-4"><?= nl2br(htmlspecialchars($article['contenu'])) ?></div>
          <?php if (estConnecte() && $articleController->peutModifier($article, $_SESSION['user'])): ?>
            <a href="article-modifier.php?id=<?= (int) $article['id'] ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil" aria-hidden="true"></i> Modifier</a>
          <?php endif; ?>
        </article>

        <section id="commentaires" class="mt-5" aria-labelledby="titre-commentaires">
          <h2 id="titre-commentaires" class="h4">Commentaires (<?= count($commentaires) ?>)</h2>
          <?php if (empty($commentaires)): ?><p>Aucun commentaire pour le moment.</p><?php endif; ?>
          <?php foreach ($commentaires as $commentaire): ?>
            <article class="border rounded p-3 mb-3">
              <p class="small text-muted mb-1"><?= htmlspecialchars(($commentaire['prenom'] ?? '') . ' ' . ($commentaire['nom'] ?? 'Utilisateur supprimé')) ?> · <?= htmlspecialchars(date('d/m/Y H:i', strtotime($commentaire['date_commentaire']))) ?></p>
              <div><?= nl2br(htmlspecialchars($commentaire['contenu'])) ?></div>
              <?php if (estConnecte()): ?>
                <div class="mt-2 d-flex gap-2">
                  <?php if ((int) $commentaire['utilisateur_id'] !== (int) $_SESSION['user']['id']): ?>
                    <form method="post" action="commentaire-signaler.php" onsubmit="return confirm('Signaler ce commentaire à la modération ?');">
                      <?= champJeton() ?>
                      <input type="hidden" name="id" value="<?= (int) $commentaire['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-flag" aria-hidden="true"></i> Signaler</button>
                    </form>
                  <?php endif; ?>
                  <?php if ((int) $commentaire['utilisateur_id'] === (int) $_SESSION['user']['id']): ?>
                    <form method="post" action="commentaire-supprimer.php" onsubmit="return confirm('Supprimer ce commentaire ?');">
                      <?= champJeton() ?>
                      <input type="hidden" name="id" value="<?= (int) $commentaire['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-trash" aria-hidden="true"></i> Supprimer</button>
                    </form>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>

          <?php if (estConnecte()): ?>
            <form method="post" action="commentaire-ajout.php" novalidate class="mt-4">
              <?= champJeton() ?>
              <input type="hidden" name="article_id" value="<?= (int) $article['id'] ?>">
              <label for="contenu-commentaire" class="form-label">Votre commentaire</label>
              <textarea id="contenu-commentaire" name="contenu" class="form-control" rows="4"
                data-regle="texte" data-min="3" data-max="1000" data-compteur="1000"
                aria-describedby="erreur-contenu-commentaire"><?= htmlspecialchars($_SESSION['brouillon_commentaire']['contenu'] ?? '') ?></textarea>
              <div id="erreur-contenu-commentaire" class="erreur-champ"></div>
              <button type="submit" class="btn btn-vivora mt-2">Publier le commentaire</button>
            </form>
            <?php unset($_SESSION['brouillon_commentaire']); ?>
          <?php else: ?>
            <p><a href="connexion.php">Connectez-vous pour commenter</a>.</p>
          <?php endif; ?>
        </section>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
