<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';
require_once __DIR__ . '/../../controllers/CategorieController.php';

exigerAdmin();

$activiteController = new ActiviteController();
$categorieController = new CategorieController();

// Filtres (GET) : valeurs contrôlées avant d'être transmises au contrôleur
$filtres = [
    'q' => trim($_GET['q'] ?? ''),
    'categorie' => (int) ($_GET['categorie'] ?? 0),
    'statut' => in_array($_GET['statut'] ?? '', ['active', 'inactive'], true) ? $_GET['statut'] : '',
    'niveau' => isset(ActiviteController::NIVEAUX[$_GET['niveau'] ?? '']) ? $_GET['niveau'] : '',
    'besoins' => isset(ActiviteController::BESOINS[$_GET['besoin'] ?? '']) ? [$_GET['besoin']] : []
];
$tri = in_array($_GET['tri'] ?? '', ['jour', 'nom', 'categorie', 'statut', 'recent'], true) ? $_GET['tri'] : 'jour';

$activites = $activiteController->readActivites($filtres, $tri);
$categories = $categorieController->readCategorie();
$nbTotal = $activiteController->compterActivites();
$nbActives = $activiteController->compterActivites('active');
$nbInactives = $activiteController->compterActivites('inactive');
$nbCategories = $categorieController->compterCategories();

$titre = 'Activités adaptées';
$menu = 'activites';
$cssPage = ['assets/css/activites-admin.css'];
include __DIR__ . '/includes/header.php';
?>

        <div class="row">
          <div class="col-lg-3 col-6">
            <div class="small-box text-bg-vivora">
              <div class="inner"><h3><?= (int) $nbTotal ?></h3><p>Activités</p></div>
              <i class="small-box-icon bi bi-activity"></i>
              <a href="activites-liste.php" class="small-box-footer link-light link-underline-opacity-0">Toutes <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box text-bg-success">
              <div class="inner"><h3><?= (int) $nbActives ?></h3><p>Visibles sur le site</p></div>
              <i class="small-box-icon bi bi-eye"></i>
              <a href="activites-liste.php?statut=active" class="small-box-footer link-light link-underline-opacity-0">Voir les actives <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box text-bg-secondary">
              <div class="inner"><h3><?= (int) $nbInactives ?></h3><p>Masquées</p></div>
              <i class="small-box-icon bi bi-eye-slash"></i>
              <a href="activites-liste.php?statut=inactive" class="small-box-footer link-light link-underline-opacity-0">Voir les inactives <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box text-bg-info">
              <div class="inner"><h3><?= (int) $nbCategories ?></h3><p>Catégories</p></div>
              <i class="small-box-icon bi bi-tags"></i>
              <a href="categories-liste.php" class="small-box-footer link-light link-underline-opacity-0">Gérer <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
        </div>

        <div class="card mb-3">
          <div class="card-body">
            <form method="get" action="activites-liste.php" class="row g-2 align-items-end">
              <div class="col-md-3">
                <label for="q" class="form-label">Recherche</label>
                <input type="search" id="q" name="q" class="form-control" placeholder="Nom ou description" value="<?= htmlspecialchars($filtres['q']) ?>">
              </div>
              <div class="col-md-2">
                <label for="categorie" class="form-label">Catégorie</label>
                <select id="categorie" name="categorie" class="form-select">
                  <option value="0">Toutes</option>
                  <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= $filtres['categorie'] === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label for="besoin" class="form-label">Adaptée au besoin</label>
                <select id="besoin" name="besoin" class="form-select">
                  <option value="">Tous</option>
                  <?php foreach (ActiviteController::BESOINS as $cle => $infos): ?>
                    <option value="<?= $cle ?>" <?= ($filtres['besoins'][0] ?? '') === $cle ? 'selected' : '' ?>><?= $infos[1] ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label for="statut" class="form-label">Statut</label>
                <select id="statut" name="statut" class="form-select">
                  <option value="">Tous</option>
                  <option value="active" <?= $filtres['statut'] === 'active' ? 'selected' : '' ?>>Actives</option>
                  <option value="inactive" <?= $filtres['statut'] === 'inactive' ? 'selected' : '' ?>>Inactives</option>
                </select>
              </div>
              <div class="col-md-2">
                <label for="tri" class="form-label">Trier par</label>
                <select id="tri" name="tri" class="form-select">
                  <option value="jour" <?= $tri === 'jour' ? 'selected' : '' ?>>Jour et heure</option>
                  <option value="nom" <?= $tri === 'nom' ? 'selected' : '' ?>>Nom</option>
                  <option value="categorie" <?= $tri === 'categorie' ? 'selected' : '' ?>>Catégorie</option>
                  <option value="statut" <?= $tri === 'statut' ? 'selected' : '' ?>>Statut</option>
                  <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
                </select>
              </div>
              <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-vivora" aria-label="Filtrer"><i class="bi bi-funnel"></i></button>
              </div>
            </form>
          </div>
        </div>

        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title"><?= count($activites) ?> activité(s)</h3>
            <div class="card-tools">
              <a href="activite-ajout.php" class="btn btn-sm btn-vivora"><i class="bi bi-plus-lg"></i> Ajouter</a>
            </div>
          </div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Activité</th>
                  <th>Catégorie</th>
                  <th>Créneau</th>
                  <th>Niveau</th>
                  <th>Adaptations</th>
                  <th>Statut</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($activites)): ?>
                  <tr><td colspan="7" class="text-center">Aucune activité ne correspond à ces critères.</td></tr>
                <?php endif; ?>
                <?php foreach ($activites as $a): ?>
                  <tr>
                    <td><strong><?= htmlspecialchars($a['nom']) ?></strong></td>
                    <td><i class="bi <?= htmlspecialchars($a['categorie_icone']) ?> text-secondary"></i> <?= htmlspecialchars($a['categorie_nom']) ?></td>
                    <td class="text-nowrap"><?= htmlspecialchars(ActiviteController::JOURS[$a['jour']]) ?> <?= htmlspecialchars(substr($a['heure'], 0, 5)) ?><br><small class="text-secondary"><?= (int) $a['duree_minutes'] ?> min</small></td>
                    <td><?= htmlspecialchars(ActiviteController::NIVEAUX[$a['niveau']]) ?></td>
                    <td>
                      <?php foreach ($activiteController->besoinsCouverts($a) as $infos): ?>
                        <span class="pastille-besoin"><?= $infos[1] ?></span>
                      <?php endforeach; ?>
                    </td>
                    <td><span class="badge <?= $a['statut'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $a['statut'] === 'active' ? 'Active' : 'Inactive' ?></span></td>
                    <td class="text-end text-nowrap">
                      <a href="activite-detail.php?id=<?= (int) $a['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Détail" aria-label="Détail de <?= htmlspecialchars($a['nom']) ?>"><i class="bi bi-eye"></i></a>
                      <a href="activite-modifier.php?id=<?= (int) $a['id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier" aria-label="Modifier <?= htmlspecialchars($a['nom']) ?>"><i class="bi bi-pencil"></i></a>
                      <form method="post" action="activite-statut.php" class="d-inline">
                        <?= champJeton() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <input type="hidden" name="statut" value="<?= $a['statut'] === 'active' ? 'inactive' : 'active' ?>">
                        <button type="submit" class="btn btn-sm btn-outline-warning" title="<?= $a['statut'] === 'active' ? 'Masquer' : 'Activer' ?>" aria-label="<?= $a['statut'] === 'active' ? 'Masquer' : 'Activer' ?> <?= htmlspecialchars($a['nom']) ?>"><i class="bi <?= $a['statut'] === 'active' ? 'bi-eye-slash' : 'bi-eye' ?>"></i></button>
                      </form>
                      <form method="post" action="activite-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer cette activité ?');">
                        <?= champJeton() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer" aria-label="Supprimer <?= htmlspecialchars($a['nom']) ?>"><i class="bi bi-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
