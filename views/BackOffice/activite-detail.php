<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';

exigerAdmin();

$activiteController = new ActiviteController();
$id = (int) ($_GET['id'] ?? 0);
$a = $activiteController->getActiviteById($id);
if (!$a) {
    $_SESSION['erreur'] = 'Activité introuvable.';
    header('Location: activites-liste.php');
    exit;
}

$debut = (int) substr($a['heure'], 0, 2) * 60 + (int) substr($a['heure'], 3, 2);
$fin = $debut + (int) $a['duree_minutes'];
$heureFin = sprintf('%02d:%02d', intdiv($fin, 60) % 24, $fin % 60);

$titre = 'Détail de l\'activité';
$menu = 'activites';
$cssPage = ['assets/css/activites-admin.css'];
include __DIR__ . '/includes/header.php';
?>

        <div class="row">
          <div class="col-lg-8">
            <div class="card card-vivora mb-4">
              <div class="card-header d-flex align-items-center gap-3">
                <span class="icone-categorie"><i class="bi <?= htmlspecialchars($a['categorie_icone']) ?>"></i></span>
                <h3 class="card-title mb-0"><?= htmlspecialchars($a['nom']) ?></h3>
                <span class="badge ms-auto <?= $a['statut'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $a['statut'] === 'active' ? 'Active' : 'Inactive' ?></span>
              </div>
              <div class="card-body">
                <p><?= nl2br(htmlspecialchars($a['description'])) ?></p>
                <dl class="row mb-0">
                  <dt class="col-sm-3">Catégorie</dt>
                  <dd class="col-sm-9"><a href="categorie-detail.php?id=<?= (int) $a['categorie_id'] ?>"><?= htmlspecialchars($a['categorie_nom']) ?></a></dd>
                  <dt class="col-sm-3">Jour</dt>
                  <dd class="col-sm-9"><?= htmlspecialchars(ActiviteController::JOURS[$a['jour']]) ?></dd>
                  <dt class="col-sm-3">Horaire</dt>
                  <dd class="col-sm-9"><?= htmlspecialchars(substr($a['heure'], 0, 5)) ?> - <?= $heureFin ?> (<?= (int) $a['duree_minutes'] ?> min)</dd>
                  <dt class="col-sm-3">Niveau</dt>
                  <dd class="col-sm-9"><?= htmlspecialchars(ActiviteController::NIVEAUX[$a['niveau']]) ?></dd>
                  <dt class="col-sm-3">Adaptations</dt>
                  <dd class="col-sm-9">
                    <?php foreach ($activiteController->besoinsCouverts($a) as $infos): ?>
                      <span class="pastille-besoin"><i class="bi <?= $infos[2] ?>"></i> <?= $infos[1] ?></span>
                    <?php endforeach; ?>
                  </dd>
                </dl>
              </div>
              <div class="card-footer d-flex flex-wrap gap-2">
                <a href="activite-modifier.php?id=<?= $id ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i> Modifier</a>
                <form method="post" action="activite-statut.php" class="d-inline">
                  <?= champJeton() ?>
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <input type="hidden" name="retour" value="detail">
                  <input type="hidden" name="statut" value="<?= $a['statut'] === 'active' ? 'inactive' : 'active' ?>">
                  <button type="submit" class="btn btn-sm btn-outline-warning"><i class="bi <?= $a['statut'] === 'active' ? 'bi-eye-slash' : 'bi-eye' ?>"></i> <?= $a['statut'] === 'active' ? 'Masquer du site' : 'Rendre visible' ?></button>
                </form>
                <form method="post" action="activite-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer cette activité ?');">
                  <?= champJeton() ?>
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Supprimer</button>
                </form>
                <a href="activites-liste.php" class="btn btn-sm btn-outline-secondary ms-auto">Retour à la liste</a>
              </div>
            </div>
          </div>
        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
