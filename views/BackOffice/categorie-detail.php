<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CategorieController.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';

exigerAdmin();

$categorieController = new CategorieController();
$activiteController = new ActiviteController();
$id = (int) ($_GET['id'] ?? 0);
$categorie = $categorieController->getCategorieById($id);
if (!$categorie) {
    $_SESSION['erreur'] = 'Catégorie introuvable.';
    header('Location: categories-liste.php');
    exit;
}
$activites = $activiteController->readActivites(['categorie' => $id]);

$titre = 'Détail de la catégorie';
$menu = 'categories';
$cssPage = ['assets/css/activites-admin.css'];
include __DIR__ . '/includes/header.php';
?>

        <div class="row">
          <div class="col-lg-4">
            <div class="card card-vivora mb-4">
              <div class="card-body text-center">
                <span class="icone-categorie grande mb-3"><i class="bi <?= htmlspecialchars($categorie['icone']) ?>"></i></span>
                <h4><?= htmlspecialchars($categorie['nom']) ?></h4>
                <p><?= htmlspecialchars($categorie['description']) ?></p>
                <p class="mb-0"><span class="badge text-bg-secondary"><?= (int) $categorie['nb_activites'] ?> activité(s)</span></p>
              </div>
              <div class="card-footer d-flex gap-2 justify-content-center">
                <a href="categorie-modifier.php?id=<?= $id ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Modifier</a>
                <a href="categories-liste.php" class="btn btn-sm btn-outline-secondary">Retour</a>
              </div>
            </div>
          </div>
          <div class="col-lg-8">
            <div class="card mb-4">
              <div class="card-header">
                <h3 class="card-title">Activités de cette catégorie</h3>
                <div class="card-tools"><a href="activite-ajout.php" class="btn btn-sm btn-vivora"><i class="bi bi-plus-lg"></i> Ajouter une activité</a></div>
              </div>
              <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                  <thead><tr><th>Nom</th><th>Jour</th><th>Heure</th><th>Durée</th><th>Statut</th><th></th></tr></thead>
                  <tbody>
                    <?php if (empty($activites)): ?>
                      <tr><td colspan="6" class="text-center">Aucune activité dans cette catégorie.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($activites as $a): ?>
                      <tr>
                        <td><?= htmlspecialchars($a['nom']) ?></td>
                        <td><?= htmlspecialchars(ActiviteController::JOURS[$a['jour']]) ?></td>
                        <td><?= htmlspecialchars(substr($a['heure'], 0, 5)) ?></td>
                        <td><?= (int) $a['duree_minutes'] ?> min</td>
                        <td><span class="badge <?= $a['statut'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $a['statut'] === 'active' ? 'Active' : 'Inactive' ?></span></td>
                        <td class="text-end"><a href="activite-detail.php?id=<?= (int) $a['id'] ?>" class="btn btn-sm btn-outline-secondary" aria-label="Détail de <?= htmlspecialchars($a['nom']) ?>"><i class="bi bi-eye"></i></a></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
