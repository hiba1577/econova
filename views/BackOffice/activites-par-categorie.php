<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';

exigerAdmin();

$activiteController = new ActiviteController();
$statistiques = $activiteController->statistiquesParCategorie();
$parBesoin = $activiteController->compterParBesoin();
$nbActives = (int) $activiteController->compterActivites('active');

$maxActivites = 1;
foreach ($statistiques as $s) {
    $maxActivites = max($maxActivites, (int) $s['nb_activites']);
}

$titre = 'Activités par catégorie';
$menu = 'activites-categorie';
$cssPage = ['assets/css/activites-admin.css'];
include __DIR__ . '/includes/header.php';
?>

        <div class="row">
          <div class="col-lg-7">
            <div class="card card-vivora mb-4">
              <div class="card-header"><h3 class="card-title">Répartition par catégorie (jointure + regroupement)</h3></div>
              <div class="card-body p-0 table-responsive">
                <table class="table align-middle mb-0">
                  <thead><tr><th>Catégorie</th><th class="text-center">Activités</th><th class="text-center">Actives</th><th class="text-center">Temps / semaine</th><th style="width:30%"></th></tr></thead>
                  <tbody>
                    <?php foreach ($statistiques as $s): ?>
                      <tr>
                        <td><i class="bi <?= htmlspecialchars($s['icone']) ?>"></i> <a href="categorie-detail.php?id=<?= (int) $s['id'] ?>"><?= htmlspecialchars($s['nom']) ?></a></td>
                        <td class="text-center"><?= (int) $s['nb_activites'] ?></td>
                        <td class="text-center"><?= (int) $s['nb_actives'] ?></td>
                        <td class="text-center"><?= htmlspecialchars(number_format($s['minutes_total'] / 60, 1, ',', ' ')) ?> h</td>
                        <td>
                          <div class="barre-stat" role="img" aria-label="<?= (int) $s['nb_activites'] ?> activité(s)"><div style="width: <?= round(100 * $s['nb_activites'] / $maxActivites) ?>%"></div></div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <div class="col-lg-5">
            <div class="card mb-4">
              <div class="card-header"><h3 class="card-title">Activités actives par besoin couvert</h3></div>
              <div class="card-body">
                <?php foreach (ActiviteController::BESOINS as $cle => $infos): ?>
                  <div class="mb-3">
                    <div class="d-flex justify-content-between">
                      <span><i class="bi <?= $infos[2] ?>"></i> <?= $infos[1] ?></span>
                      <strong><?= (int) $parBesoin[$cle] ?> / <?= $nbActives ?></strong>
                    </div>
                    <div class="barre-stat corail" role="img" aria-label="<?= (int) $parBesoin[$cle] ?> sur <?= $nbActives ?>"><div style="width: <?= $nbActives > 0 ? round(100 * $parBesoin[$cle] / $nbActives) : 0 ?>%"></div></div>
                  </div>
                <?php endforeach; ?>
                <p class="text-secondary small mb-0">Un besoin faiblement couvert indique qu'il faut créer de nouvelles activités adaptées.</p>
              </div>
            </div>
          </div>
        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
