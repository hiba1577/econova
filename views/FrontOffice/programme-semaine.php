<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';

$activiteController = new ActiviteController();
$activites = $activiteController->readActivites(['statut' => 'active'], 'jour');
$besoinsProfil = estConnecte() ? $activiteController->getBesoinsUtilisateur($_SESSION['user']['id']) : [];

// Regroupement par jour (les activités sont déjà triées par jour puis par heure)
$parJour = [];
foreach (ActiviteController::JOURS as $cle => $libelle) {
    $parJour[$cle] = [];
}
foreach ($activites as $a) {
    $parJour[$a['jour']][] = $a;
}

$titre = 'Programme de la semaine';
$sousTitre = 'Toutes les séances actives, jour par jour';
$pageActive = 'programme';
$cssPage = ['assets/css/activites.css'];
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <?php if (!empty($besoinsProfil)): ?>
          <p class="bandeau-profil mb-4"><i class="bi bi-stars"></i> Les séances marquées d'un trait corail sont adaptées à tous les besoins de votre profil.</p>
        <?php endif; ?>
        <div class="row gy-4">
          <?php foreach ($parJour as $cle => $liste): ?>
            <div class="col-lg-3 col-md-4 col-sm-6">
              <div class="programme-jour" role="group" aria-labelledby="jour-<?= $cle ?>">
                <h3 id="jour-<?= $cle ?>"><?= ActiviteController::JOURS[$cle] ?></h3>
                <?php if (empty($liste)): ?>
                  <p class="vide-jour mb-0">Aucune activité ce jour-là.</p>
                <?php endif; ?>
                <?php foreach ($liste as $a): ?>
                  <a href="activite-detail.php?id=<?= (int) $a['id'] ?>" class="creneau <?= $activiteController->estRecommandee($a, $besoinsProfil) ? 'recommandee' : '' ?>">
                    <span class="heure"><?= htmlspecialchars(substr($a['heure'], 0, 5)) ?></span>
                    <span class="small text-secondary">· <?= (int) $a['duree_minutes'] ?> min</span><br>
                    <strong><?= htmlspecialchars($a['nom']) ?></strong><br>
                    <span class="small"><i class="bi <?= htmlspecialchars($a['categorie_icone']) ?>"></i> <?= htmlspecialchars($a['categorie_nom']) ?></span>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
