<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';
require_once __DIR__ . '/../../controllers/ReactionController.php';
require_once __DIR__ . '/../../controllers/HashtagController.php';

$id = (int) ($_GET['id'] ?? 0);
$articleController = new ArticleController();
$commentaireController = new CommentaireController();
$article = $articleController->getArticleById($id);
if (!$article) {
    $_SESSION['erreur'] = 'Article introuvable.';
    header('Location: articles.php');
    exit;
}
if (($article['statut'] ?? 'visible') !== 'visible' &&
    (!estConnecte() || (!estAdmin() && (int) $article['auteur_id'] !== (int) $_SESSION['user']['id']))) {
    $_SESSION['erreur'] = 'Cette publication n’est pas accessible publiquement.';
    header('Location: articles.php');
    exit;
}
$commentaires = $commentaireController->readCommentairesByArticle($id);
$reactionController = new ReactionController();
$reactionArticle = $reactionController->compteArticle($id);
$reactionArticle['personnelle'] = estConnecte()
    ? $reactionController->personnelleArticle($id, $_SESSION['user']['id'])
    : null;
$hashtagController = new HashtagController();
$hashtagsArticle = $hashtagController->lireArticle($id);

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
          <?php if (!empty($article['categorie'])): ?><p class="small text-muted">Catégorie : <?= htmlspecialchars($article['categorie']) ?></p><?php endif; ?>
          <?php if (!empty($hashtagsArticle)): ?>
            <p>
              <?php foreach ($hashtagsArticle as $hashtagArticle): ?>
                <a class="badge text-bg-light text-decoration-none" href="articles.php?hashtag=<?= urlencode($hashtagArticle['nom_normalise']) ?>">#<?= htmlspecialchars($hashtagArticle['nom_normalise']) ?></a>
              <?php endforeach; ?>
            </p>
          <?php endif; ?>
          <div class="d-flex flex-wrap gap-2 align-items-center mb-3 reactions-publication" data-cible="article" data-id="<?= (int) $article['id'] ?>">
            <?php foreach (['jaime' => '❤️ J’aime', 'jadore' => '😍 J’adore', 'interessant' => '💡 Intéressant', 'soutien' => '🤝 Soutien'] as $type => $label): ?>
              <button type="button"
                class="btn btn-sm <?= $reactionArticle['personnelle'] === $type ? 'btn-vivora' : 'btn-outline-vivora' ?> reaction-bouton"
                data-type="<?= htmlspecialchars($type) ?>" <?= estConnecte() ? '' : 'disabled' ?> title="<?= htmlspecialchars($label) ?>">
                <?= htmlspecialchars($label) ?> <span class="badge text-bg-light ms-1"><?= (int) ($reactionArticle['par_type'][$type] ?? 0) ?></span>
              </button>
            <?php endforeach; ?>
            <span class="small text-muted reaction-total"><?= (int) $reactionArticle['total'] ?> réaction(s)</span>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <?php if (estConnecte() && $articleController->peutModifier($article, $_SESSION['user'])): ?>
              <a href="article-modifier.php?id=<?= (int) $article['id'] ?>" class="btn btn-outline-secondary"><i class="bi bi-pencil" aria-hidden="true"></i> Modifier</a>
              <form method="post" action="article-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer définitivement cette publication ?');">
                <?= champJeton() ?><input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash" aria-hidden="true"></i> Supprimer</button>
              </form>
            <?php endif; ?>
            <?php if (estConnecte()): ?>
              <form method="post" action="article-signaler.php" class="d-inline" onsubmit="return confirm('Signaler cette publication à la modération ?');">
                <?= champJeton() ?><input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                <input type="hidden" name="motif" value="Contenu signalé par un membre">
                <button type="submit" class="btn btn-outline-danger"><i class="bi bi-flag" aria-hidden="true"></i> Signaler</button>
              </form>
            <?php endif; ?>
          </div>
        </article>

        <section id="commentaires" class="mt-5" aria-labelledby="titre-commentaires">
          <h2 id="titre-commentaires" class="h4">Commentaires (<?= count($commentaires) ?>)</h2>
          <?php if (empty($commentaires)): ?><p>Aucun commentaire pour le moment.</p><?php endif; ?>
          <?php foreach ($commentaires as $commentaire): ?>
            <?php
              $reactionCommentaire = $reactionController->compteCommentaire((int) $commentaire['id']);
              $reactionCommentaire['personnelle'] = estConnecte()
                ? $reactionController->personnelleCommentaire((int) $commentaire['id'], $_SESSION['user']['id'])
                : null;
            ?>
            <article class="border rounded p-3 mb-3">
              <p class="small text-muted mb-1 d-flex align-items-center gap-2">
                <?= afficherAvatar($commentaire['prenom'] ?? '', $commentaire['nom'] ?? 'Utilisateur supprimé', $commentaire['photo'] ?? null, 'mini') ?>
                <?= htmlspecialchars(($commentaire['prenom'] ?? '') . ' ' . ($commentaire['nom'] ?? 'Utilisateur supprimé')) ?> · <?= htmlspecialchars(date('d/m/Y H:i', strtotime($commentaire['date_commentaire']))) ?>
              </p>
              <div><?= nl2br(htmlspecialchars($commentaire['contenu'])) ?></div>
              <div class="d-flex flex-wrap gap-1 align-items-center mt-2 reactions-commentaire" data-cible="commentaire" data-id="<?= (int) $commentaire['id'] ?>">
                <?php foreach (['jaime' => '❤️', 'jadore' => '😍', 'bravo' => '👏', 'utile' => '👍'] as $type => $emoji): ?>
                  <button type="button"
                    class="btn btn-sm <?= $reactionCommentaire['personnelle'] === $type ? 'btn-vivora' : 'btn-outline-vivora' ?> reaction-bouton"
                    data-type="<?= htmlspecialchars($type) ?>" <?= estConnecte() ? '' : 'disabled' ?> title="<?= htmlspecialchars($type) ?>">
                    <?= htmlspecialchars($emoji) ?> <span class="badge text-bg-light ms-1"><?= (int) ($reactionCommentaire['par_type'][$type] ?? 0) ?></span>
                  </button>
                <?php endforeach; ?>
                <span class="small text-muted reaction-total"><?= (int) $reactionCommentaire['total'] ?> réaction(s)</span>
              </div>
              <?php if (estConnecte()): ?>
                <div class="mt-2 d-flex gap-2">
                  <?php if ((int) $commentaire['utilisateur_id'] !== (int) $_SESSION['user']['id']): ?>
                    <form method="post" action="commentaire-signaler.php" onsubmit="return confirm('Signaler ce commentaire à la modération ?');">
                      <?= champJeton() ?>
                      <input type="hidden" name="id" value="<?= (int) $commentaire['id'] ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-flag" aria-hidden="true"></i> Signaler</button>
                    </form>
                  <?php endif; ?>
                  <?php if ((int) $commentaire['utilisateur_id'] === (int) $_SESSION['user']['id'] || estAdmin()): ?>
                    <?php if ((int) $commentaire['utilisateur_id'] === (int) $_SESSION['user']['id']): ?>
                      <a href="commentaire-modifier.php?id=<?= (int) $commentaire['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil" aria-hidden="true"></i> Modifier</a>
                    <?php endif; ?>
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

<script>
(function () {
  const jeton = <?= json_encode(creerJeton(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  document.querySelectorAll('.reactions-publication, .reactions-commentaire').forEach(function (zone) {
    let verrouille = false;
    zone.querySelectorAll('.reaction-bouton').forEach(function (bouton) {
          bouton.addEventListener('click', function () {
            if (verrouille || bouton.disabled) return;
            verrouille = true;
            bouton.disabled = true;
            const donnees = new FormData();
            donnees.append('jeton', jeton);
            donnees.append('cible', zone.dataset.cible);
            donnees.append('id', zone.dataset.id);
            donnees.append('type_reaction', bouton.dataset.type);
            fetch('reaction.php', { method: 'POST', body: donnees, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
              .then(function (reponse) { return reponse.json().then(function (data) { if (!reponse.ok) throw new Error(data.message || 'Erreur'); return data; }); })
              .then(function (data) {
                if (!data.success) return;
                const compteurs = data.compteurs;
                zone.querySelectorAll('.reaction-bouton').forEach(function (b) {
                  b.classList.toggle('btn-vivora', compteurs.personnelle === b.dataset.type);
                  b.classList.toggle('btn-outline-vivora', compteurs.personnelle !== b.dataset.type);
                  const badge = b.querySelector('.badge');
                  if (badge) badge.textContent = compteurs.par_type[b.dataset.type] || 0;
                });
                const total = zone.querySelector('.reaction-total');
                if (total) total.textContent = compteurs.total + ' réaction(s)';
              })
              .catch(function (erreur) { window.alert(erreur.message); })
              .finally(function () {
                zone.querySelectorAll('.reaction-bouton').forEach(function (b) { b.disabled = false; });
                verrouille = false;
              });
          });
    });
  });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
