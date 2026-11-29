<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CampagneController.php';

exigerAdmin();

$campagneController = new CampagneController();
$campagnes = $campagneController->readCampagne();

$titre = 'Campagnes de dons';
$menu = 'campagnes';
include __DIR__ . '/includes/header.php';
?>

        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title"><?= count($campagnes) ?> campagne(s)</h3>
            <div class="card-tools"><a href="campagne-ajout.php" class="btn btn-sm btn-vivora"><i class="bi bi-plus-lg" aria-hidden="true"></i> Ajouter</a></div>
          </div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Titre</th>
                  <th>Partenaire</th>
                  <th>Période</th>
                  <th class="text-end">Objectif</th>
                  <th style="min-width: 180px;">Progression</th>
                  <th>Statut</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($campagnes)): ?>
                  <tr><td colspan="7" class="text-center">Aucune campagne.</td></tr>
                <?php endif; ?>
                <?php foreach ($campagnes as $c): ?>
                  <?php $progression = $campagneController->progression($c); $jours = $campagneController->joursRestants($c); ?>
                  <tr>
                    <td>
                      <?= htmlspecialchars($c['titre']) ?>
                      <?php if ($c['urgence']): ?><br><span class="badge text-bg-danger"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Urgent</span><?php endif; ?>
                    </td>
                    <td><a href="partenaire-detail.php?id=<?= (int) $c['partenaire_id'] ?>"><?= htmlspecialchars($c['partenaire_nom']) ?></a></td>
                    <td class="text-nowrap">
                      <?= htmlspecialchars(date('d/m/Y', strtotime($c['date_debut']))) ?> - <?= htmlspecialchars(date('d/m/Y', strtotime($c['date_fin']))) ?><br>
                      <span class="small text-muted"><?= $jours < 0 ? 'Terminée' : $jours . ' jour(s) restant(s)' ?></span>
                    </td>
                    <td class="text-end text-nowrap"><?= htmlspecialchars(number_format((float) $c['objectif_montant'], 2, ',', ' ')) ?> DT</td>
                    <td>
                      <div class="progress" role="progressbar" aria-label="Progression de la campagne" aria-valuenow="<?= $progression ?>" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-success" style="width: <?= $progression ?>%"><?= $progression ?> %</div>
                      </div>
                      <span class="small"><?= htmlspecialchars(number_format((float) $c['montant_collecte'], 2, ',', ' ')) ?> DT collectés, <?= (int) $c['nombre_dons'] ?> don(s)</span>
                    </td>
                    <td><span class="badge <?= $c['statut'] === 'active' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= htmlspecialchars(ucfirst($c['statut'])) ?></span></td>
                    <td class="text-end text-nowrap">
                      <a href="dons-liste.php?campagne=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Voir les dons" aria-label="Voir les dons de la campagne"><i class="bi bi-list-ul" aria-hidden="true"></i></a>
                      <a href="campagne-modifier.php?id=<?= (int) $c['id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier" aria-label="Modifier"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                      <form method="post" action="campagne-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer cette campagne ? Ses dons resteront dans l\'historique.');">
                        <?= champJeton() ?>
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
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
