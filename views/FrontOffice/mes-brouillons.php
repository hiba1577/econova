<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';

exigerConnexion();
$controller = new ArticleController();
$brouillons = $controller->lireBrouillons($_SESSION['user']['id']);

$titre = 'Mes brouillons';
$pageActive = 'communaute';
include __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h2 class="h4 mb-0"><?= count($brouillons) ?> brouillon(s)</h2>
    <a href="article-ajout.php" class="btn btn-vivora"><i class="bi bi-plus-lg"></i> Nouvelle publication</a>
  </div>
  <?php if (empty($brouillons)): ?><p>Aucun brouillon enregistré.</p><?php endif; ?>
  <?php foreach ($brouillons as $article): ?>
    <article class="carte-campagne p-3 mb-3">
      <h3 class="h5"><?= htmlspecialchars($article['titre']) ?></h3>
      <p class="small text-muted">Dernière modification : <?= htmlspecialchars(date('d/m/Y H:i', strtotime($article['date_modification'] ?? $article['date_publication']))) ?></p>
      <p><?= htmlspecialchars($controller->extrait($article['contenu'], 220)) ?></p>
      <a href="article-modifier.php?id=<?= (int) $article['id'] ?>" class="btn btn-sm btn-outline-secondary">Modifier</a>
      <form method="post" action="article-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer ce brouillon ?');">
        <?= champJeton() ?>
        <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
        <button type="submit" class="btn btn-sm btn-outline-danger">Supprimer</button>
      </form>
    </article>
  <?php endforeach; ?>
</div></section>
<?php include __DIR__ . '/includes/footer.php'; ?>
