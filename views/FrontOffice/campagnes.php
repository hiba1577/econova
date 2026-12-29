<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CampagneController.php';

$campagneController = new CampagneController();
$campagnes = $campagneController->readCampagnesEnCours();

$titre = 'Campagnes de dons';
$sousTitre = 'Soutenez un projet précis de nos partenaires et suivez sa progression';
$pageActive = 'campagnes';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <?php if (empty($campagnes)): ?>
          <p class="text-center">Aucune campagne en cours pour le moment.</p>
        <?php endif; ?>
        <div class="row gy-4">
          <?php foreach ($campagnes as $c): ?>
            <?php $progression = $campagneController->progression($c); $jours = $campagneController->joursRestants($c); ?>
            <div class="col-lg-4 col-md-6">
              <article class="carte-campagne h-100 <?= $c['urgence'] ? 'urgente' : '' ?>" aria-labelledby="campagne-<?= (int) $c['id'] ?>">
                <?php if ($c['urgence']): ?>
                  <span class="badge text-bg-danger mb-2"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Besoin urgent</span>
                <?php endif; ?>
                <h2 class="h5" id="campagne-<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['titre']) ?></h2>
                <p class="small mb-2"><i class="bi bi-building-heart" aria-hidden="true"></i> <a href="partenaire-detail.php?id=<?= (int) $c['partenaire_id'] ?>"><?= htmlspecialchars($c['partenaire_nom']) ?></a></p>
                <p><?= htmlspecialchars($c['description']) ?></p>

                <div class="progress progression-campagne mb-2" role="progressbar" aria-label="Progression de la campagne" aria-valuenow="<?= $progression ?>" aria-valuemin="0" aria-valuemax="100" aria-valuetext="<?= $progression ?> % de l'objectif atteint">
                  <div class="progress-bar" style="width: <?= $progression ?>%"></div>
                </div>
                <p class="mb-1">
                  <strong><?= htmlspecialchars(number_format((float) $c['montant_collecte'], 2, ',', ' ')) ?> DT</strong>
                  collectés sur <?= htmlspecialchars(number_format((float) $c['objectif_montant'], 0, ',', ' ')) ?> DT
                  (<?= $progression ?> %)
                </p>
                <p class="small mb-3">
                  <i class="bi bi-clock" aria-hidden="true"></i>
                  <?php if ($jours === 0): ?>
                    Dernier jour !
                  <?php else: ?>
                    Encore <strong><?= $jours ?></strong> jour<?= $jours > 1 ? 's' : '' ?> (jusqu'au <?= htmlspecialchars(date('d/m/Y', strtotime($c['date_fin']))) ?>)
                  <?php endif; ?>
                </p>
                <a href="faire-don.php?campagne=<?= (int) $c['id'] ?>" class="btn btn-vivora"><i class="bi bi-heart" aria-hidden="true"></i> Contribuer<span class="visually-hidden"> à la campagne « <?= htmlspecialchars($c['titre']) ?> »</span></a>
              </article>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
