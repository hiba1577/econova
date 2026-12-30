<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/AvisController.php';

exigerAdmin();
$filtre    = $_GET['filtre'] ?? 'tous';
$recherche = trim($_GET['q'] ?? '');
if (!in_array($filtre, ['tous', 'signales', 'masques', 'partenaires', 'evenements'], true)) $filtre = 'tous';
$controller = new AvisController();
$avis       = $controller->readAvisAdmin($filtre, $recherche);
$globale    = $controller->moyenneGlobale();

$titre = 'Avis des utilisateurs';
$menu  = $filtre === 'signales' ? 'avis-signales' : 'avis';
include __DIR__ . '/includes/header.php';
?>
        <div class="card mb-4">
          <div class="card-body">
            <form method="get" class="row g-2 mb-3">
              <div class="col-md-7">
                <input type="search" name="q" class="form-control"
                  value="<?= htmlspecialchars($recherche) ?>"
                  placeholder="Rechercher par commentaire, auteur, partenaire ou événement">
              </div>
              <input type="hidden" name="filtre" value="<?= htmlspecialchars($filtre) ?>">
              <div class="col-md-5">
                <button type="submit" class="btn btn-vivora w-100">Rechercher</button>
              </div>
            </form>
            <div class="d-flex flex-wrap gap-2" role="group" aria-label="Filtrer les avis">
              <?php
              $filtres = ['tous' => 'Tous', 'partenaires' => 'Partenaires', 'evenements' => 'Événements', 'signales' => 'Signalés', 'masques' => 'Masqués'];
              foreach ($filtres as $k => $l): ?>
                <a href="?filtre=<?= $k ?>&amp;q=<?= urlencode($recherche) ?>"
                   class="btn <?= $filtre === $k ? 'btn-vivora' : 'btn-outline-secondary' ?>">
                  <?= htmlspecialchars($l) ?>
                </a>
              <?php endforeach; ?>
              <span class="btn btn-outline-vivora disabled" aria-disabled="true">
                Note moyenne : <?= $globale['moyenne'] !== null ? htmlspecialchars(str_replace('.', ',', (string) $globale['moyenne'])) : '—' ?>/5
                · <?= (int) $globale['nombre'] ?> avis visible(s)
              </span>
            </div>
          </div>
        </div>

        <div class="card mb-4">
          <div class="card-header"><h3 class="card-title"><?= count($avis) ?> avis</h3></div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Cible</th>
                  <th>Auteur</th>
                  <th>Note</th>
                  <th>Date</th>
                  <th>Commentaire</th>
                  <th>État</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($avis)): ?>
                  <tr><td colspan="7" class="text-center">Aucun avis.</td></tr>
                <?php endif; ?>
                <?php foreach ($avis as $a): ?>
                  <tr>
                    <td>
                      <?php if (!empty($a['partenaire_nom'])): ?>
                        <span class="badge text-bg-vivora me-1">Partenaire</span>
                        <a href="../FrontOffice/partenaire-detail.php?id=<?= (int) $a['partenaire_id'] ?>#avis">
                          <?= htmlspecialchars($a['partenaire_nom']) ?>
                        </a>
                      <?php elseif (!empty($a['evenement_titre'])): ?>
                        <span class="badge text-bg-info me-1">Événement</span>
                        <a href="../FrontOffice/evenement-detail.php?id=<?= (int) $a['evenement_id'] ?>#avis">
                          <?= htmlspecialchars($a['evenement_titre']) ?>
                        </a>
                      <?php else: ?>
                        <span class="text-muted">Cible supprimée</span>
                      <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars(($a['prenom'] ?? '') . ' ' . ($a['nom'] ?? 'Utilisateur supprimé')) ?></td>
                    <td>
                      <span class="etoiles" role="img" aria-label="Note : <?= (int) $a['note'] ?> sur 5">
                        <?= $controller->etoiles($a['note']) ?>
                      </span>
                      <span class="small text-muted">(<?= (int) $a['note'] ?>/5)</span>
                    </td>
                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($a['date_avis']))) ?></td>
                    <td class="small"><?= nl2br(htmlspecialchars($a['commentaire'] ?? '')) ?></td>
                    <td>
                      <?php if ((int) $a['signale']): ?><span class="badge text-bg-warning">Signalé</span><?php endif; ?>
                      <?php if ($a['statut'] === 'masque'): ?><span class="badge text-bg-secondary">Masqué</span><?php endif; ?>
                      <?php if (!(int) $a['signale'] && $a['statut'] !== 'masque'): ?><span class="badge text-bg-success">Visible</span><?php endif; ?>
                    </td>
                    <td class="text-end text-nowrap">
                      <?php foreach ([
                        ['masquer',        'Masquer',                   'btn-outline-secondary', 'eye-slash'],
                        ['rendre_visible', 'Rendre visible',            'btn-outline-success',   'eye'],
                        ['ignorer',        'Ignorer le signalement',    'btn-outline-warning',   'x-circle'],
                      ] as $action): ?>
                        <form method="post" action="avis-statut.php" class="d-inline">
                          <?= champJeton() ?>
                          <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                          <input type="hidden" name="action" value="<?= htmlspecialchars($action[0]) ?>">
                          <button type="submit"
                            class="btn btn-sm <?= htmlspecialchars($action[2]) ?>"
                            aria-label="<?= htmlspecialchars($action[1]) ?>"
                            title="<?= htmlspecialchars($action[1]) ?>">
                            <i class="bi bi-<?= htmlspecialchars($action[3]) ?>"></i>
                          </button>
                        </form>
                      <?php endforeach; ?>
                      <form method="post" action="avis-statut.php" class="d-inline"
                            onsubmit="return confirm('Supprimer cet avis définitivement ?');">
                        <?= champJeton() ?>
                        <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                        <input type="hidden" name="action" value="supprimer">
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
<?php include __DIR__ . '/includes/footer.php'; ?>
