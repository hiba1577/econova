<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/PubliciteController.php';

$partenaireController = new PartenaireController();
$publiciteController = new PubliciteController();

$id = (int) ($_GET['id'] ?? 0);
$partenaire = $partenaireController->getPartenaireById($id);

if (!$partenaire || $partenaire['statut'] !== 'actif') {
    $_SESSION['erreur'] = 'Ce partenaire est introuvable.';
    header('Location: partenaires.php');
    exit;
}

$publicites = $publiciteController->readPublicitesActives($id);
$publiciteController->ajouterVues(array_column($publicites, 'id'));

$titre = $partenaire['nom'];
$sousTitre = ucfirst($partenaire['type']) . ' partenaire de Vivora';
$pageActive = 'partenaires';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container" id="fiche-partenaire">
        <?php $zoneLecture = 'fiche-partenaire'; include __DIR__ . '/includes/lecture-vocale.php'; ?>
        <div class="row gy-4">
          <div class="col-lg-4">
            <div class="carte-partenaire text-center">
              <?php if (!empty($partenaire['logo'])): ?>
                <img src="../../uploads/<?= htmlspecialchars($partenaire['logo']) ?>" alt="Logo <?= htmlspecialchars($partenaire['nom']) ?>" class="logo-partenaire grand mb-3">
              <?php else: ?>
                <span class="logo-partenaire logo-vide grand mb-3"><i class="bi bi-building-heart" aria-hidden="true"></i></span>
              <?php endif; ?>
              <h2 class="h4"><?= htmlspecialchars($partenaire['nom']) ?></h2>
              <span class="badge badge-vivora mb-3"><?= htmlspecialchars(ucfirst($partenaire['type'])) ?></span>
              <?php $niveau = $partenaire['niveau_sponsor']; include __DIR__ . '/includes/badge-sponsor.php'; ?>
              <ul class="list-unstyled text-start mt-3">
                <li class="mb-2"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars($partenaire['adresse']) ?></li>
                <li class="mb-2"><i class="bi bi-envelope" aria-hidden="true"></i> <?= htmlspecialchars($partenaire['email']) ?></li>
                <li class="mb-2"><i class="bi bi-telephone" aria-hidden="true"></i> <?= htmlspecialchars($partenaire['telephone']) ?></li>
                <li class="mb-2"><i class="bi bi-calendar-check" aria-hidden="true"></i> Partenaire depuis le <?= htmlspecialchars(date('d/m/Y', strtotime($partenaire['date_debut']))) ?></li>
              </ul>
              <?php $score = $partenaireController->scoreAccessibilite($partenaire); ?>
              <div class="bloc-score text-start mb-3">
                <h3 class="h6 mb-1">Accessibilité du lieu</h3>
                <p class="mb-2">
                  <span class="etoiles grand" role="img" aria-label="Score d'accessibilité : <?= $score ?> sur 5"><?= $partenaireController->etoiles($score) ?></span>
                  <strong><?= $score ?>/5</strong>
                </p>
                <ul class="list-unstyled liste-criteres mb-0">
                  <?php foreach (PartenaireController::CRITERES as $cle => $libelle): ?>
                    <li class="<?= $partenaire[$cle] ? 'oui' : 'non' ?>">
                      <i class="bi <?= $partenaire[$cle] ? 'bi-check-circle-fill' : 'bi-x-circle' ?>" aria-hidden="true"></i>
                      <?= htmlspecialchars($libelle) ?> : <?= $partenaire[$cle] ? 'oui' : 'non' ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <a href="faire-don.php?partenaire=<?= (int) $partenaire['id'] ?>" class="btn btn-vivora btn-lg w-100"><i class="bi bi-heart" aria-hidden="true"></i> Faire un don</a>
            </div>
          </div>

          <div class="col-lg-8">
            <h3>À propos</h3>
            <p><?= nl2br(htmlspecialchars($partenaire['description'] ?? '')) ?></p>

            <h3 class="mt-4">Offres en cours</h3>
            <?php if (empty($publicites)): ?>
              <p>Ce partenaire n'a pas d'offre en cours.</p>
            <?php endif; ?>
            <div class="row gy-4">
              <?php foreach ($publicites as $pub): ?>
                <div class="col-md-6">
                  <div class="carte-publicite h-100">
                    <?php if (!empty($pub['image'])): ?>
                      <img src="../../uploads/<?= htmlspecialchars($pub['image']) ?>" alt="<?= htmlspecialchars($pub['titre']) ?>" class="img-fluid">
                    <?php endif; ?>
                    <div class="p-3">
                      <h4 class="h5"><?= htmlspecialchars($pub['titre']) ?></h4>
                      <p><?= htmlspecialchars($pub['description'] ?? '') ?></p>
                      <p class="small text-muted">Du <?= htmlspecialchars(date('d/m/Y', strtotime($pub['date_debut']))) ?> au <?= htmlspecialchars(date('d/m/Y', strtotime($pub['date_fin']))) ?></p>
                      <a href="pub-clic.php?id=<?= (int) $pub['id'] ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-vivora btn-sm">En savoir plus</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
