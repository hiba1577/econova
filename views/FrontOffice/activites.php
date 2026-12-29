<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';
require_once __DIR__ . '/../../controllers/CategorieController.php';

$activiteController = new ActiviteController();
$categorieController = new CategorieController();
$categories = $categorieController->readCategorie();

// Filtres : on ne garde que des valeurs connues
$besoinsChoisis = array_values(array_intersect((array) ($_GET['besoin'] ?? []), array_keys(ActiviteController::BESOINS)));
$filtres = [
    'q' => trim($_GET['q'] ?? ''),
    'categorie' => (int) ($_GET['categorie'] ?? 0),
    'niveau' => isset(ActiviteController::NIVEAUX[$_GET['niveau'] ?? '']) ? $_GET['niveau'] : '',
    'besoins' => $besoinsChoisis,
    'statut' => 'active'   // règle métier : le site n'affiche que les activités actives
];

// Règle métier avancée : les besoins du profil d'accessibilité de l'utilisateur connecté
$besoinsProfil = estConnecte() ? $activiteController->getBesoinsUtilisateur($_SESSION['user']['id']) : [];
$pourMoi = isset($_GET['pour_moi']) && !empty($besoinsProfil);
if ($pourMoi) {
    $filtres['besoins'] = $besoinsProfil;
    $besoinsChoisis = $besoinsProfil;
}

$activites = $activiteController->readActivites($filtres, 'jour');

$titre = 'Activités adaptées';
$sousTitre = 'Des activités de bien-être pensées pour chaque besoin : visuel, auditif, moteur ou cognitif';
$pageActive = 'activites';
$cssPage = ['assets/css/activites.css'];
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">

        <?php if (estConnecte() && !empty($besoinsProfil)): ?>
          <div class="bandeau-profil mb-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-universal-access-circle"></i> Votre profil d'accessibilité indique :
              <strong><?= htmlspecialchars(implode(', ', array_map(function ($b) { return ActiviteController::BESOINS[$b][1]; }, $besoinsProfil))) ?></strong>.</span>
            <?php if ($pourMoi): ?>
              <a href="activites.php" class="btn btn-outline-vivora btn-sm">Voir toutes les activités</a>
            <?php else: ?>
              <a href="activites.php?pour_moi=1" class="btn btn-vivora btn-sm"><i class="bi bi-stars"></i> Activités adaptées à mon profil</a>
            <?php endif; ?>
          </div>
        <?php elseif (!estConnecte()): ?>
          <div class="bandeau-profil mb-4">
            <i class="bi bi-info-circle"></i> <a href="connexion.php">Connectez-vous</a> pour voir en priorité les activités adaptées à votre profil d'accessibilité.
          </div>
        <?php endif; ?>

        <form method="get" action="activites.php" class="filtres-activites mb-5" role="search" aria-label="Filtrer les activités">
          <div class="row g-3 align-items-end">
            <div class="col-md-5">
              <label for="q" class="form-label fw-bold">Rechercher</label>
              <input type="search" id="q" name="q" maxlength="100" class="form-control" placeholder="Ex. : yoga, méditation..." value="<?= htmlspecialchars($filtres['q']) ?>">
            </div>
            <div class="col-md-4">
              <label for="categorie" class="form-label fw-bold">Catégorie</label>
              <select id="categorie" name="categorie" class="form-select">
                <option value="0">Toutes les catégories</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= (int) $c['id'] ?>" <?= $filtres['categorie'] === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-3">
              <label for="niveau" class="form-label fw-bold">Niveau</label>
              <select id="niveau" name="niveau" class="form-select">
                <option value="">Tous les niveaux</option>
                <?php foreach (ActiviteController::NIVEAUX as $cle => $libelle): ?>
                  <option value="<?= $cle ?>" <?= $filtres['niveau'] === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <fieldset>
                <legend class="form-label fw-bold fs-6 mb-2">Adaptée au besoin</legend>
                <?php foreach (ActiviteController::BESOINS as $cle => $infos): ?>
                  <label class="puce-besoin">
                    <input type="checkbox" name="besoin[]" value="<?= $cle ?>" <?= in_array($cle, $besoinsChoisis, true) ? 'checked' : '' ?>>
                    <span><i class="bi <?= $infos[2] ?>" aria-hidden="true"></i><?= $infos[1] ?></span>
                  </label>
                <?php endforeach; ?>
              </fieldset>
            </div>
            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <p class="mb-0 fw-bold" role="status" aria-live="polite"><?= count($activites) ?> activité<?= count($activites) > 1 ? 's' : '' ?> trouvée<?= count($activites) > 1 ? 's' : '' ?></p>
              <div class="d-flex gap-2">
                <a href="activites.php" class="btn btn-outline-vivora btn-sm">Réinitialiser</a>
                <button type="submit" class="btn btn-vivora btn-sm"><i class="bi bi-funnel"></i> Filtrer</button>
              </div>
            </div>
          </div>
        </form>

        <div class="row gy-4">
          <?php if (empty($activites)): ?>
            <p class="text-center">Aucune activité ne correspond à votre recherche. Essayez de retirer un filtre.</p>
          <?php endif; ?>
          <?php foreach ($activites as $a): ?>
            <?php include __DIR__ . '/includes/carte-activite.php'; ?>
          <?php endforeach; ?>
        </div>

        <p class="text-center mt-5"><a href="programme-semaine.php" class="btn btn-outline-vivora"><i class="bi bi-calendar-week"></i> Voir le programme de la semaine</a></p>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
