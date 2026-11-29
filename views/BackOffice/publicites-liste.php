<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/PubliciteController.php';

exigerAdmin();

$partenaireController = new PartenaireController();
$publiciteController = new PubliciteController();
$partenaires = $partenaireController->readPartenaire();

$partenaireId = $_GET['partenaire'] ?? '';
$statut = $_GET['statut'] ?? '';
if (!in_array((string) $partenaireId, array_map('strval', array_column($partenaires, 'id')), true)) {
    $partenaireId = '';
}
if (!in_array($statut, ['active', 'inactive', 'expiree'], true)) {
    $statut = '';
}
$tris = ['date' => 'Plus récentes', 'taux' => 'Meilleur taux de clic', 'clics' => 'Plus de clics', 'vues' => 'Plus de vues'];
$tri = $_GET['tri'] ?? 'date';
if (!isset($tris[$tri])) {
    $tri = 'date';
}
$publicites = $publiciteController->readPublicite($partenaireId, $statut, $tri);
$aujourdhui = date('Y-m-d');

$totalVues = array_sum(array_column($publicites, 'vues'));
$totalClics = array_sum(array_column($publicites, 'clics'));
$tauxMoyen = $totalVues > 0 ? round($totalClics * 100 / $totalVues, 1) : 0;
$tauxMax = empty($publicites) ? 0 : max(array_column($publicites, 'taux_clic'));

$titre = 'Publicités';
$menu = 'publicites';
include __DIR__ . '/includes/header.php';
?>

        <div class="card mb-4">
          <div class="card-body">
            <form method="get" action="publicites-liste.php" class="row g-3 align-items-end">
              <div class="col-md-4">
                <label for="partenaire" class="form-label">Partenaire</label>
                <select id="partenaire" name="partenaire" class="form-select">
                  <option value="">Tous les partenaires</option>
                  <?php foreach ($partenaires as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" <?= (string) $partenaireId === (string) $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label for="statut" class="form-label">Statut</label>
                <select id="statut" name="statut" class="form-select">
                  <option value="">Tous</option>
                  <option value="active" <?= $statut === 'active' ? 'selected' : '' ?>>Active</option>
                  <option value="inactive" <?= $statut === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                  <option value="expiree" <?= $statut === 'expiree' ? 'selected' : '' ?>>Expirée</option>
                </select>
              </div>
              <div class="col-md-3">
                <label for="tri" class="form-label">Trier par performance</label>
                <select id="tri" name="tri" class="form-select">
                  <?php foreach ($tris as $cle => $libelle): ?>
                    <option value="<?= $cle ?>" <?= $tri === $cle ? 'selected' : '' ?>><?= htmlspecialchars($libelle) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-vivora w-100"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrer</button>
                <a href="publicites-liste.php" class="btn btn-outline-secondary" title="Effacer les filtres" aria-label="Effacer les filtres"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
              </div>
            </form>
          </div>
        </div>

        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title"><?= count($publicites) ?> publicité(s) - <?= (int) $totalVues ?> vues, <?= (int) $totalClics ?> clics, taux de clic moyen : <strong><?= htmlspecialchars(number_format($tauxMoyen, 1, ',', ' ')) ?> %</strong></h3>
            <div class="card-tools"><a href="publicite-ajout.php" class="btn btn-sm btn-vivora"><i class="bi bi-plus-lg" aria-hidden="true"></i> Ajouter</a></div>
          </div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Image</th>
                  <th>Titre</th>
                  <th>Partenaire</th>
                  <th>Période</th>
                  <th class="text-end">Vues</th>
                  <th class="text-end">Clics</th>
                  <th class="text-end">Taux de clic</th>
                  <th>Statut</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($publicites)): ?>
                  <tr><td colspan="9" class="text-center">Aucune publicité.</td></tr>
                <?php endif; ?>
                <?php foreach ($publicites as $pub): ?>
                  <tr>
                    <td>
                      <?php if (!empty($pub['image'])): ?>
                        <img src="../../uploads/<?= htmlspecialchars($pub['image']) ?>" alt="" class="vignette">
                      <?php else: ?>
                        <i class="bi bi-image fs-4 text-secondary" aria-hidden="true"></i>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= htmlspecialchars($pub['titre']) ?><br>
                      <a href="<?= htmlspecialchars($pub['lien']) ?>" target="_blank" rel="noopener noreferrer" class="small"><?= htmlspecialchars($pub['lien']) ?></a>
                    </td>
                    <td><a href="partenaire-detail.php?id=<?= (int) $pub['partenaire_id'] ?>"><?= htmlspecialchars($pub['partenaire_nom']) ?></a></td>
                    <td>
                      <?= htmlspecialchars(date('d/m/Y', strtotime($pub['date_debut']))) ?> - <?= htmlspecialchars(date('d/m/Y', strtotime($pub['date_fin']))) ?>
                      <?php if ($pub['date_debut'] > $aujourdhui): ?><br><span class="badge text-bg-light">À venir</span><?php endif; ?>
                    </td>
                    <td class="text-end"><?= (int) $pub['vues'] ?></td>
                    <td class="text-end"><?= (int) $pub['clics'] ?></td>
                    <td class="text-end text-nowrap">
                      <strong><?= htmlspecialchars(number_format((float) $pub['taux_clic'], 1, ',', ' ')) ?> %</strong>
                      <div class="progress mt-1" style="height: 6px;" aria-hidden="true">
                        <div class="progress-bar bg-success" style="width: <?= $tauxMax > 0 ? round((float) $pub['taux_clic'] * 100 / $tauxMax) : 0 ?>%"></div>
                      </div>
                    </td>
                    <td>
                      <?php if ($publiciteController->estExpiree($pub)): ?>
                        <span class="badge text-bg-dark">Expirée</span>
                      <?php else: ?>
                        <span class="badge <?= $pub['statut'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= htmlspecialchars(ucfirst($pub['statut'])) ?></span>
                      <?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                      <form method="post" action="publicite-statut.php" class="d-inline">
                        <?= champJeton() ?>
                        <input type="hidden" name="id" value="<?= (int) $pub['id'] ?>">
                        <?php if ($pub['statut'] === 'active'): ?>
                          <input type="hidden" name="statut" value="inactive">
                          <button type="submit" class="btn btn-sm btn-outline-warning" title="Désactiver" aria-label="Désactiver"><i class="bi bi-pause-circle" aria-hidden="true"></i></button>
                        <?php else: ?>
                          <input type="hidden" name="statut" value="active">
                          <button type="submit" class="btn btn-sm btn-outline-success" title="Activer" aria-label="Activer"><i class="bi bi-play-circle" aria-hidden="true"></i></button>
                        <?php endif; ?>
                      </form>
                      <a href="publicite-modifier.php?id=<?= (int) $pub['id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                      <form method="post" action="publicite-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer cette publicité ?');">
                        <?= champJeton() ?>
                        <input type="hidden" name="id" value="<?= (int) $pub['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer" aria-label="Supprimer"><i class="bi bi-trash" aria-hidden="true"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
