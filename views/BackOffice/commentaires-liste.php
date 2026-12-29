<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';

exigerAdmin();
$filtre = $_GET['filtre'] ?? 'tous';
$recherche = trim($_GET['q'] ?? '');
if (!in_array($filtre, ['tous', 'signales', 'masques'], true)) $filtre = 'tous';
$controller = new CommentaireController();
$commentaires = $controller->readCommentairesAdmin($filtre, $recherche);

$titre = 'Liste des commentaires';
$menu = 'commentaires';
include __DIR__ . '/includes/header.php';
?>
        <div class="card mb-4">
          <div class="card-body">
            <form method="get" class="row g-2 mb-3">
              <div class="col-md-8"><input type="search" name="q" class="form-control" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher un contenu, auteur ou article"></div>
              <input type="hidden" name="filtre" value="<?= htmlspecialchars($filtre) ?>">
              <div class="col-md-4"><button type="submit" class="btn btn-vivora w-100">Rechercher</button></div>
            </form>
            <div class="d-flex flex-wrap gap-2" role="group" aria-label="Filtrer les commentaires">
              <a href="?filtre=tous&amp;q=<?= urlencode($recherche) ?>" class="btn <?= $filtre === 'tous' ? 'btn-vivora' : 'btn-outline-secondary' ?>">Tous</a>
              <a href="?filtre=signales&amp;q=<?= urlencode($recherche) ?>" class="btn <?= $filtre === 'signales' ? 'btn-vivora' : 'btn-outline-secondary' ?>">Signalés</a>
              <a href="?filtre=masques&amp;q=<?= urlencode($recherche) ?>" class="btn <?= $filtre === 'masques' ? 'btn-vivora' : 'btn-outline-secondary' ?>">Masqués</a>
            </div>
          </div>
        </div>
        <div class="card mb-4">
          <div class="card-header"><h3 class="card-title"><?= count($commentaires) ?> commentaire(s)</h3></div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead><tr><th>Article</th><th>Auteur</th><th>Date</th><th>Contenu</th><th>État</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
                <?php if (empty($commentaires)): ?><tr><td colspan="6" class="text-center">Aucun commentaire.</td></tr><?php endif; ?>
                <?php foreach ($commentaires as $commentaire): ?>
                  <tr>
                    <td><a href="../FrontOffice/article-detail.php?id=<?= (int) $commentaire['article_id'] ?>"><?= htmlspecialchars($commentaire['article_titre'] ?? 'Article supprimé') ?></a></td>
                    <td><?= htmlspecialchars(($commentaire['prenom'] ?? '') . ' ' . ($commentaire['nom'] ?? 'Utilisateur supprimé')) ?></td>
                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($commentaire['date_commentaire']))) ?></td>
                    <td><?= nl2br(htmlspecialchars($commentaire['contenu'])) ?></td>
                    <td>
                      <?php if ((int) $commentaire['signale']): ?><span class="badge text-bg-warning">Signalé</span><?php endif; ?>
                      <?php if ($commentaire['statut'] === 'masque'): ?><span class="badge text-bg-secondary">Masqué</span><?php endif; ?>
                      <?php if (!(int) $commentaire['signale'] && $commentaire['statut'] !== 'masque'): ?><span class="badge text-bg-success">Visible</span><?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                      <?php foreach ([['masquer','Masquer','btn-outline-secondary','eye-slash'],['rendre_visible','Rendre visible','btn-outline-success','eye'],['ignorer','Ignorer le signalement','btn-outline-warning','x-circle']] as $action): ?>
                        <form method="post" action="commentaire-statut.php" class="d-inline">
                          <?= champJeton() ?>
                          <input type="hidden" name="id" value="<?= (int) $commentaire['id'] ?>">
                          <input type="hidden" name="action" value="<?= htmlspecialchars($action[0]) ?>">
                          <button type="submit" class="btn btn-sm <?= htmlspecialchars($action[2]) ?>" aria-label="<?= htmlspecialchars($action[1]) ?>" title="<?= htmlspecialchars($action[1]) ?>"><i class="bi bi-<?= htmlspecialchars($action[3]) ?>"></i></button>
                        </form>
                      <?php endforeach; ?>
                      <form method="post" action="commentaire-statut.php" class="d-inline" onsubmit="return confirm('Supprimer ce commentaire ?');">
                        <?= champJeton() ?>
                        <input type="hidden" name="id" value="<?= (int) $commentaire['id'] ?>">
                        <input type="hidden" name="action" value="supprimer">
                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Supprimer" title="Supprimer"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
<?php include __DIR__ . '/includes/footer.php'; ?>
