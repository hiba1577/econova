<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/DonController.php';

exigerConnexion();

$donController = new DonController();
$filtres = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'type' => in_array($_GET['type'] ?? '', ['financier', 'physique'], true) ? $_GET['type'] : '',
    'statut' => in_array($_GET['statut'] ?? '', ['en_attente', 'valide', 'refuse', 'recu'], true) ? $_GET['statut'] : '',
    'categorie' => isset(DonPhysiqueController::CATEGORIES[$_GET['categorie'] ?? '']) ? $_GET['categorie'] : '',
    'du' => (string) ($_GET['du'] ?? ''),
    'au' => (string) ($_GET['au'] ?? '')
];
$dons = $donController->readDonsByUtilisateur($_SESSION['user']['id'], $filtres);
$tousLesDons = $donController->readDonsByUtilisateur($_SESSION['user']['id']);
$filtreActif = implode('', $filtres) !== '';
$statsDonateur = $donController->statistiquesDonateur($_SESSION['user']['id']);
$badges = $donController->badges($statsDonateur);
$prochainBadge = $donController->prochainBadge($statsDonateur);
$prochainSang = $donController->prochainDonSang($_SESSION['user']['id']);

$total = 0;
$nbPhysiques = 0;
foreach ($tousLesDons as $d) {
    if ($d['type_don'] === 'financier' && $d['statut'] === 'valide') {
        $total += $d['montant'];
    }
    if ($d['type_don'] === 'physique') {
        $nbPhysiques++;
    }
}

$statuts = [
    'en_attente' => ['En attente', 'bg-warning text-dark'],
    'valide' => ['Validé', 'bg-success'],
    'refuse' => ['Refusé', 'bg-danger'],
    'recu' => ['Reçu', 'bg-info text-dark']
];
$moyens = ['carte' => 'Carte bancaire', 'virement' => 'Virement', 'especes' => 'Espèces'];

$titre = 'Mes dons';
$sousTitre = 'L\'historique de vos dons aux partenaires de Vivora';
$pageActive = 'dons';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
          <p class="mb-2">
            Total de vos dons financiers validés : <strong><?= htmlspecialchars(number_format($total, 2, ',', ' ')) ?> DT</strong><br>
            Dons physiques : <strong><?= $nbPhysiques ?></strong>
          </p>
          <a href="faire-don.php" class="btn btn-vivora"><i class="bi bi-plus-circle" aria-hidden="true"></i> Faire un nouveau don</a>
        </div>

        <?php include __DIR__ . '/includes/badges.php'; ?>

        <form method="get" action="mes-dons.php" class="formulaire-vivora mb-4" role="search">
          <div class="row g-3 align-items-end">
            <div class="col-lg-3">
              <label for="q" class="form-label">Recherche</label>
              <input type="search" id="q" name="q" class="form-control" value="<?= htmlspecialchars($filtres['q']) ?>">
            </div>
            <div class="col-lg-2">
              <label for="type" class="form-label">Type</label>
              <select id="type" name="type" class="form-select">
                <option value="">Tous</option>
                <option value="financier" <?= $filtres['type'] === 'financier' ? 'selected' : '' ?>>Financier</option>
                <option value="physique" <?= $filtres['type'] === 'physique' ? 'selected' : '' ?>>Physique</option>
              </select>
            </div>
            <div class="col-lg-2">
              <label for="statut" class="form-label">Statut</label>
              <select id="statut" name="statut" class="form-select">
                <option value="">Tous</option>
                <?php foreach ($statuts as $cle => $s): ?>
                  <option value="<?= $cle ?>" <?= $filtres['statut'] === $cle ? 'selected' : '' ?>><?= htmlspecialchars($s[0]) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-lg-2">
              <label for="categorie" class="form-label">Categorie</label>
              <select id="categorie" name="categorie" class="form-select">
                <option value="">Toutes</option>
                <?php foreach (DonPhysiqueController::CATEGORIES as $cle => $libelle): ?>
                  <option value="<?= htmlspecialchars($cle) ?>" <?= $filtres['categorie'] === $cle ? 'selected' : '' ?>><?= htmlspecialchars($libelle) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-lg-1">
              <label for="du" class="form-label">Du</label>
              <input type="date" id="du" name="du" class="form-control" value="<?= htmlspecialchars($filtres['du']) ?>">
            </div>
            <div class="col-lg-1">
              <label for="au" class="form-label">Au</label>
              <input type="date" id="au" name="au" class="form-control" value="<?= htmlspecialchars($filtres['au']) ?>">
            </div>
            <div class="col-lg-1 d-flex gap-2">
              <button type="submit" class="btn btn-vivora">Filtrer</button>
              <a href="mes-dons.php" class="btn btn-outline-vivora">Réinitialiser</a>
            </div>
          </div>
        </form>

        <?php if (empty($dons)): ?>
          <p class="text-center"><?= $filtreActif ? 'Aucun don ne correspond à votre recherche.' : 'Vous n\'avez pas encore fait de don.' ?></p>
        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover align-middle tableau-vivora">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Partenaire</th>
                  <th>Type</th>
                  <th>Catégorie</th>
                  <th>Montant / détail</th>
                  <th>Paiement</th>
                  <th>Message</th>
                  <th>Statut</th>
                  <th><span class="visually-hidden">Reçu</span></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($dons as $d): ?>
                  <tr>
                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($d['date_don']))) ?></td>
                    <td><a href="partenaire-detail.php?id=<?= (int) $d['partenaire_id'] ?>"><?= htmlspecialchars($d['partenaire_nom']) ?></a></td>
                    <td><?= $d['type_don'] === 'physique' ? 'Physique' : 'Financier' ?></td>
                    <td><?= $d['categorie'] !== null ? htmlspecialchars(DonPhysiqueController::CATEGORIES[$d['categorie']]) : '-' ?></td>
                    <td><?= htmlspecialchars($donController->detail($d)) ?></td>
                    <td><?= htmlspecialchars($moyens[$d['moyen_paiement']] ?? '-') ?></td>
                    <td><?= htmlspecialchars($d['message'] ?? '') ?></td>
                    <td><span class="badge <?= $statuts[$d['statut']][1] ?>"><?= $statuts[$d['statut']][0] ?></span></td>
                    <td><a href="recu-don.php?id=<?= (int) $d['id'] ?>" class="btn btn-sm btn-outline-vivora" aria-label="Reçu du don du <?= htmlspecialchars(date('d/m/Y', strtotime($d['date_don']))) ?>"><i class="bi bi-receipt" aria-hidden="true"></i> Reçu</a></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
