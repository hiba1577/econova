<?php
/**
 * VIVORA – Vue Back (PARTIE AVANCÉE) : Onglet Participants
 * Récapitulatif global des inscriptions : combien de personnes
 * se sont inscrites à chaque événement, taux de remplissage,
 * dernières inscriptions et accès aux listes détaillées.
 *
 * Variables attendues depuis EvenementController::adminParticipations() :
 *   $recap          (array) – lignes : id, titre, nom_lieu, ville,
 *                            date_evenement, capacite_max, nb_inscrits,
 *                            places_restantes, taux_remplissage, complet
 *   $totalInscrits  (int)
 *   $totalCapacite  (int)
 *   $dernieres      (array) – dernières inscriptions (avec titre_evenement)
 */

$titreOnglet = 'Participants & inscriptions';
$pageActive  = 'evenements-participants';
$menuActif   = 'lieux-evenements';

$titre = $titreOnglet ?? 'Lieux et événements';
$menu = 'participations';
$cssPage = ['assets/css/lieux-evenements.css'];
$jsPage = ['assets/js/lieux-evenements.js'];
include __DIR__ . '/../includes/header.php';

// Formatage date française
$moisFr = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin',
           'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
?>


<!-- ── Contenu ───────────────────────────────────────────────── -->
<section class="content">
  <div class="container-fluid">

    <!-- Messages flash -->
    <?php if (($_GET['message'] ?? '') === 'removed'): ?>
      <div class="alert alert-success alert-dismissible fade show" role="alert" aria-live="polite">
        <i class="bi bi-check-circle me-2" aria-hidden="true"></i>
        La participation a été supprimée.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
      </div>
    <?php elseif (($_GET['message'] ?? '') === 'error'): ?>
      <div class="alert alert-danger alert-dismissible fade show" role="alert" aria-live="polite">
        <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>
        Une erreur est survenue pendant la suppression.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
      </div>
    <?php endif; ?>

    <!-- ── Cartes statistiques ───────────────────────────────── -->
    <div class="row">
      <div class="col-lg-4 col-6">
        <div class="small-box bg-vivora-sarcelle" role="region" aria-label="Total des inscriptions">
          <div class="inner">
            <h3><?= (int) $totalInscrits ?></h3>
            <p>Inscriptions au total</p>
          </div>
          <div class="icon" aria-hidden="true"><i class="bi bi-person-check-fill"></i></div>
          <a href="#tableau-participations" class="small-box-footer">
            Voir le détail par événement
            <i class="bi bi-arrow-right-circle ms-1" aria-hidden="true"></i>
          </a>
        </div>
      </div>
      <div class="col-lg-4 col-6">
        <div class="small-box bg-vivora-vert" role="region" aria-label="Capacité cumulée">
          <div class="inner">
            <h3><?= (int) $totalCapacite ?></h3>
            <p>Places cumulées proposées</p>
          </div>
          <div class="icon" aria-hidden="true"><i class="bi bi-grid-3x3-gap-fill"></i></div>
        </div>
      </div>
      <div class="col-lg-4 col-6">
        <div class="small-box bg-vivora-corail" role="region" aria-label="Taux de remplissage global">
          <div class="inner">
            <h3><?= $totalCapacite > 0 ? (int) round($totalInscrits * 100 / $totalCapacite) : 0 ?>%</h3>
            <p>Taux de remplissage global</p>
          </div>
          <div class="icon" aria-hidden="true"><i class="bi bi-speedometer"></i></div>
        </div>
      </div>
    </div><!-- Fin row stats -->

    <!-- ── Récapitulatif par événement ──────────────────────── -->
    <div class="card" id="tableau-participations">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="card-title mb-0">
          <i class="bi bi-clipboard-data me-2" aria-hidden="true"></i>
          Qui a participé, événement par événement
        </h2>
        <span class="badge" style="background-color: var(--vivora-sarcelle); color: #fff;">
          <?= count($recap) ?> événement<?= count($recap) > 1 ? 's' : '' ?>
        </span>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover dt-table w-100"
                 id="table-recap"
                 aria-label="Nombre de participants par événement">
            <thead>
              <tr>
                <th scope="col">Événement</th>
                <th scope="col">Lieu</th>
                <th scope="col">Date</th>
                <th scope="col" class="text-center">Inscrits</th>
                <th scope="col" class="text-center">Capacité</th>
                <th scope="col" style="min-width: 160px;">Remplissage</th>
                <th scope="col" class="text-center">Statut</th>
                <th scope="col" class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($recap)): ?>
                <tr>
                  <td colspan="8" class="text-center text-muted py-4">
                    <i class="bi bi-inbox me-2" aria-hidden="true"></i>
                    Aucun événement enregistré.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($recap as $r):
                    $ts = strtotime($r['date_evenement']);
                ?>
                <tr>
                  <td><strong><?= htmlspecialchars($r['titre']) ?></strong></td>
                  <td>
                    <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>
                    <?= htmlspecialchars($r['nom_lieu']) ?>,
                    <?= htmlspecialchars($r['ville']) ?>
                  </td>
                  <td><?= date('d/m/Y', $ts) ?> à <?= substr($r['heure'], 0, 5) ?></td>
                  <td class="text-center">
                    <span class="badge"
                          style="background-color: <?= $r['nb_inscrits'] > 0 ? 'var(--vivora-corail)' : '#6c757d' ?>; color: #fff; font-size: 0.9rem;">
                      <i class="bi bi-people me-1" aria-hidden="true"></i>
                      <?= (int) $r['nb_inscrits'] ?>
                    </span>
                  </td>
                  <td class="text-center"><?= (int) $r['capacite_max'] ?></td>
                  <td>
                    <div class="progress" role="progressbar"
                         aria-label="Taux de remplissage de <?= htmlspecialchars($r['titre']) ?>"
                         aria-valuenow="<?= (int) $r['taux_remplissage'] ?>"
                         aria-valuemin="0" aria-valuemax="100"
                         style="height: 14px;">
                      <div class="progress-bar"
                           style="width: <?= (int) $r['taux_remplissage'] ?>%;
                                  background-color: <?= $r['complet'] ? '#dc3545' : 'var(--vivora-sarcelle)' ?>;">
                        <?= (int) $r['taux_remplissage'] ?>%
                      </div>
                    </div>
                  </td>
                  <td class="text-center">
                    <?php if ($r['complet']): ?>
                      <span class="badge bg-danger">Complet</span>
                    <?php elseif ($ts < strtotime(date('Y-m-d'))): ?>
                      <span class="badge bg-secondary">Passé</span>
                    <?php else: ?>
                      <span class="badge" style="background-color: var(--vivora-sarcelle); color: #fff;">
                        <?= (int) $r['places_restantes'] ?> place<?= $r['places_restantes'] > 1 ? 's' : '' ?>
                      </span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center" style="white-space: nowrap;">
                    <a href="evenement-participants.php?id=<?= (int) $r['id'] ?>"
                       class="btn btn-sm btn-vivora me-1"
                       aria-label="Voir les participants de <?= htmlspecialchars($r['titre']) ?>">
                      <i class="bi bi-people" aria-hidden="true"></i>
                      Participants
                    </a>
                    <a href="evenement-participants-export.php?id=<?= (int) $r['id'] ?>"
                       class="btn btn-sm btn-outline-secondary"
                       aria-label="Exporter les participants de <?= htmlspecialchars($r['titre']) ?> en CSV">
                      <i class="bi bi-download" aria-hidden="true"></i>
                    </a>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div><!-- Fin card récap -->

    <!-- ── Dernières inscriptions ───────────────────────────── -->
    <?php if (!empty($dernieres)): ?>
      <div class="card mt-4">
        <div class="card-header">
          <h2 class="card-title mb-0">
            <i class="bi bi-clock-history me-2" aria-hidden="true"></i>
            Dernières inscriptions
          </h2>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-hover dt-table w-100"
                   id="table-dernieres"
                   aria-label="Dernières inscriptions reçues">
              <thead>
                <tr>
                  <th scope="col">Participant</th>
                  <th scope="col">E-mail</th>
                  <th scope="col">Événement</th>
                  <th scope="col">Besoin d'accessibilité</th>
                  <th scope="col">Date d'inscription</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($dernieres as $d): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($d['prenom'] . ' ' . $d['nom']) ?></strong></td>
                  <td>
                    <a href="mailto:<?= htmlspecialchars($d['email']) ?>"
                       style="color: var(--vivora-sarcelle);">
                      <?= htmlspecialchars($d['email']) ?>
                    </a>
                  </td>
                  <td><?= htmlspecialchars($d['titre_evenement']) ?></td>
                  <td>
                    <?php if (!empty(trim((string) $d['besoin_accessibilite']))): ?>
                      <span class="badge" style="background-color: var(--vivora-sarcelle); color: #fff;">
                        <i class="bi bi-universal-access" aria-hidden="true"></i>
                        Besoin spécifique
                      </span>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?= htmlspecialchars(date('d/m/Y à H:i', strtotime($d['date_inscription'] ?? ($d['created_at'] ?? '')))) ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

  </div><!-- Fin container-fluid -->
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
