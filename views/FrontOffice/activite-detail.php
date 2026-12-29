<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';

$activiteController = new ActiviteController();
$id = (int) ($_GET['id'] ?? 0);
$a = $activiteController->getActiviteById($id);

// Règle métier : une activité inactive (masquée) n'est pas visible sur le site
if (!$a || $a['statut'] !== 'active') {
    $_SESSION['erreur'] = 'Cette activité n\'existe pas ou n\'est plus proposée.';
    header('Location: activites.php');
    exit;
}

$besoinsProfil = estConnecte() ? $activiteController->getBesoinsUtilisateur($_SESSION['user']['id']) : [];
$recommandee = $activiteController->estRecommandee($a, $besoinsProfil);
$similaires = $activiteController->readSimilaires($a['categorie_id'], $id, 3);

$debut = (int) substr($a['heure'], 0, 2) * 60 + (int) substr($a['heure'], 3, 2);
$fin = $debut + (int) $a['duree_minutes'];
$heureFin = sprintf('%02d:%02d', intdiv($fin, 60) % 24, $fin % 60);

$titre = $a['nom'];
$sousTitre = $a['categorie_nom'] . ' · ' . ActiviteController::JOURS[$a['jour']] . ' à ' . substr($a['heure'], 0, 5);
$pageActive = 'activites';
$cssPage = ['assets/css/activites.css'];
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-8">
            <div class="fiche-activite">
              <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <span class="badge badge-vivora"><i class="bi <?= htmlspecialchars($a['categorie_icone']) ?>"></i> <?= htmlspecialchars($a['categorie_nom']) ?></span>
                <span class="badge badge-vivora"><?= htmlspecialchars(ActiviteController::NIVEAUX[$a['niveau']]) ?></span>
                <?php if ($recommandee): ?><span class="badge text-bg-warning"><i class="bi bi-stars"></i> Recommandée pour votre profil</span><?php endif; ?>
              </div>
              <h2 class="h3">À propos de cette activité</h2>
              <p class="fs-5"><?= nl2br(htmlspecialchars($a['description'])) ?></p>
              <p class="fs-5 mt-4">
                <span class="pastille-info"><i class="bi bi-calendar-event"></i><strong>Jour :</strong>&nbsp;<?= htmlspecialchars(ActiviteController::JOURS[$a['jour']]) ?></span>
                <span class="pastille-info"><i class="bi bi-clock"></i><strong>Horaire :</strong>&nbsp;<?= htmlspecialchars(substr($a['heure'], 0, 5)) ?> - <?= $heureFin ?></span>
                <span class="pastille-info"><i class="bi bi-hourglass-split"></i><strong>Durée :</strong>&nbsp;<?= (int) $a['duree_minutes'] ?> min</span>
              </p>
              <div class="mt-4 d-flex flex-wrap gap-2">
                <a href="activites.php" class="btn btn-outline-vivora"><i class="bi bi-arrow-left"></i> Retour aux activités</a>
                <a href="programme-semaine.php" class="btn btn-vivora"><i class="bi bi-calendar-week"></i> Programme de la semaine</a>
              </div>
            </div>
          </div>

          <aside class="col-lg-4" aria-labelledby="titre-adaptations">
            <div class="fiche-activite">
              <h2 class="h5 mb-3" id="titre-adaptations"><i class="bi bi-universal-access-circle"></i> Adaptations proposées</h2>
              <ul class="liste-adaptations">
                <?php foreach (ActiviteController::BESOINS as $cle => $infos): $oui = !empty($a[$infos[0]]); ?>
                  <li>
                    <i class="bi <?= $oui ? 'bi-check-circle-fill oui' : 'bi-dash-circle non' ?>" aria-hidden="true"></i>
                    <span class="<?= $oui ? '' : 'texte-non' ?>"><i class="bi <?= $infos[2] ?>" aria-hidden="true"></i> <?= $infos[1] ?></span>
                    <span class="visually-hidden"><?= $oui ? 'Oui' : 'Non' ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </aside>
        </div>

        <?php if (!empty($similaires)): ?>
          <h2 class="h4 mt-5 mb-4">Dans la même catégorie</h2>
          <div class="row gy-4">
            <?php foreach ($similaires as $a): ?>
              <?php include __DIR__ . '/includes/carte-activite.php'; ?>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
