<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CategorieController.php';

exigerAdmin();

$categorieController = new CategorieController();
$categories = $categorieController->readCategorie();

$titre = 'Catégories d\'activités';
$menu = 'categories';
$cssPage = ['assets/css/activites-admin.css'];
include __DIR__ . '/includes/header.php';
?>

        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title"><?= count($categories) ?> catégorie(s)</h3>
            <div class="card-tools">
              <a href="categorie-ajout.php" class="btn btn-sm btn-vivora"><i class="bi bi-plus-lg"></i> Ajouter</a>
            </div>
          </div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Icône</th>
                  <th>Nom</th>
                  <th>Description</th>
                  <th class="text-center">Activités</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($categories)): ?>
                  <tr><td colspan="5" class="text-center">Aucune catégorie.</td></tr>
                <?php endif; ?>
                <?php foreach ($categories as $c): ?>
                  <tr>
                    <td><span class="icone-categorie"><i class="bi <?= htmlspecialchars($c['icone']) ?>"></i></span></td>
                    <td><?= htmlspecialchars($c['nom']) ?></td>
                    <td><?= htmlspecialchars($c['description']) ?></td>
                    <td class="text-center"><a href="activites-liste.php?categorie=<?= (int) $c['id'] ?>" class="badge text-bg-secondary text-decoration-none"><?= (int) $c['nb_activites'] ?></a></td>
                    <td class="text-end text-nowrap">
                      <a href="categorie-detail.php?id=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Détail" aria-label="Détail de <?= htmlspecialchars($c['nom']) ?>"><i class="bi bi-eye"></i></a>
                      <a href="categorie-modifier.php?id=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier" aria-label="Modifier <?= htmlspecialchars($c['nom']) ?>"><i class="bi bi-pencil"></i></a>
                      <?php if ((int) $c['nb_activites'] === 0): ?>
                        <form method="post" action="categorie-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer cette catégorie ?');">
                          <?= champJeton() ?>
                          <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer" aria-label="Supprimer <?= htmlspecialchars($c['nom']) ?>"><i class="bi bi-trash"></i></button>
                        </form>
                      <?php else: ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Impossible : cette catégorie contient des activités" aria-label="Suppression impossible : la catégorie contient des activités"><i class="bi bi-trash"></i></button>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer text-secondary small">
            Règle métier : une catégorie qui contient encore des activités ne peut pas être supprimée.
          </div>
        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
