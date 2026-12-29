<?php
/**
 * VIVORA – Vue Back : Tableau de gestion des événements
 * Affiche les événements avec le nom du lieu (jointure SQL).
 * Variables attendues depuis EvenementController::adminList() :
 *   $evenements (array) – liste des objets Evenement (avec nom_lieu)
 */

$titreOnglet = 'Gestion des événements';
$pageActive  = 'evenements-liste';
$menuActif   = 'lieux-evenements';

$titre = $titreOnglet ?? 'Lieux et événements';
$menu = 'evenements';
$cssPage = ['assets/css/lieux-evenements.css'];
$jsPage = ['assets/js/lieux-evenements.js'];
include __DIR__ . '/../includes/header.php';
?>


<!-- ── Contenu ───────────────────────────────────────────────── -->
<section class="content">
  <div class="container-fluid">

    <!-- Messages flash -->
    <?php if (isset($_GET['message'])): ?>
      <?php if ($_GET['message'] === 'deleted'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert" aria-live="polite">
          <i class="bi bi-check-circle me-2" aria-hidden="true"></i>
          L'événement a été supprimé.
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
      <?php elseif ($_GET['message'] === 'created'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert" aria-live="polite">
          <i class="bi bi-check-circle me-2" aria-hidden="true"></i>
          L'événement a été créé avec succès.
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
      <?php elseif ($_GET['message'] === 'updated'): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert" aria-live="polite">
          <i class="bi bi-check-circle me-2" aria-hidden="true"></i>
          L'événement a été modifié avec succès.
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
      <?php elseif ($_GET['message'] === 'notfound'): ?>
        <div class="alert alert-warning alert-dismissible fade show" role="alert" aria-live="polite">
          <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>
          L'événement demandé n'existe pas (ou a déjà été supprimé).
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
      <?php endif; ?>
    <?php endif; ?>

    <!-- Carte principale -->
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="card-title mb-0">
          <i class="bi bi-table me-2" aria-hidden="true"></i>
          Liste des événements (<?= count($evenements) ?>)
        </h2>
        <a href="evenement-ajout.php"
           class="btn btn-vivora-cta"
           aria-label="Créer un nouvel événement">
          <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>
          Ajouter un événement
        </a>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover dt-table w-100"
                 id="table-evenements"
                 aria-label="Tableau des événements">
            <thead>
              <tr>
                <th scope="col">#</th>
                <th scope="col">Titre</th>
                <th scope="col">Lieu</th>
                <th scope="col">Date</th>
                <th scope="col">Heure</th>
                <th scope="col" class="text-center">Places</th>
                <th scope="col" class="text-center">Inscrits</th>
                <th scope="col" class="text-center">Statut</th>
                <th scope="col" class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($evenements)): ?>
                <tr>
                  <td colspan="9" class="text-center text-muted py-4">
                    <i class="bi bi-inbox me-2" aria-hidden="true"></i>
                    Aucun événement enregistré pour l'instant.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($evenements as $ev): ?>
                <tr>
                  <td><?= $ev->getId() ?></td>
                  <td><strong><?= htmlspecialchars($ev->getTitre()) ?></strong></td>
                  <td>
                    <a href="lieu-modifier.php?id=<?= $ev->getLieuId() ?>"
                       style="color: var(--vivora-sarcelle);">
                      <?= htmlspecialchars($ev->getNomLieu() ?? '—') ?>
                    </a>
                  </td>
                  <td>
                    <span title="<?= htmlspecialchars($ev->getDateFormatee()) ?>">
                      <?= htmlspecialchars(date('d/m/Y', strtotime($ev->getDateEvenement()))) ?>
                    </span>
                  </td>
                  <td><?= htmlspecialchars($ev->getHeureCourte()) ?></td>
                  <td class="text-center">
                    <span class="badge"
                          style="background-color: <?= $ev->getNbPlaces() > 0 ? 'var(--vivora-sarcelle)' : '#dc3545' ?>; color: #fff;">
                      <?= $ev->getNbPlaces() ?>
                    </span>
                  </td>
                  <!-- Nombre d'inscrits (partie avancée) -->
                  <td class="text-center">
                    <?php if ($ev->estComplet()): ?>
                      <span class="badge bg-danger" title="Événement complet">
                        <?= $ev->getNbInscrits() ?> / <?= $ev->getNbPlaces() ?>
                      </span>
                    <?php elseif ($ev->getNbInscrits() > 0): ?>
                      <a href="evenement-participants.php?id=<?= $ev->getId() ?>"
                         class="badge"
                         style="background-color: var(--vivora-corail); color: #fff;"
                         title="Voir les participants"
                         aria-label="<?= $ev->getNbInscrits() ?> inscrits sur <?= $ev->getNbPlaces() ?> places">
                        <?= $ev->getNbInscrits() ?> / <?= $ev->getNbPlaces() ?>
                      </a>
                    <?php else: ?>
                      <span class="text-muted"
                            title="Aucun inscrit pour l'instant">0 / <?= $ev->getNbPlaces() ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <?php if ($ev->estAVenir()): ?>
                      <span class="badge" style="background-color: var(--vivora-sarcelle); color: #fff;">
                        À venir
                      </span>
                    <?php else: ?>
                      <span class="badge bg-secondary">Passé</span>
                    <?php endif; ?>
                  </td>
                  <!-- Actions -->
                  <td class="text-center" style="white-space: nowrap;">
                    <!-- Voir les participants -->
                    <a href="evenement-participants.php?id=<?= $ev->getId() ?>"
                       class="btn btn-sm btn-outline-secondary me-1"
                       aria-label="Participants de <?= htmlspecialchars($ev->getTitre()) ?>">
                      <i class="bi bi-people" aria-hidden="true"></i>
                    </a>
                    <!-- Modifier -->
                    <a href="evenement-modifier.php?id=<?= $ev->getId() ?>"
                       class="btn btn-sm btn-vivora me-1"
                       aria-label="Modifier <?= htmlspecialchars($ev->getTitre()) ?>">
                      <i class="bi bi-pencil" aria-hidden="true"></i>
                    </a>
                    <!-- Supprimer -->
                    <form method="post" action="evenement-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer l\'événement « <?= htmlspecialchars(addslashes($ev->getTitre())) ?> » ?')">
  <?= champJeton() ?>
  <input type="hidden" name="id" value="<?= $ev->getId() ?>">
  <button type="submit" class="btn btn-sm btn-danger" aria-label="Supprimer <?= htmlspecialchars($ev->getTitre()) ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
</form>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div><!-- Fin table-responsive -->
      </div><!-- Fin card-body -->
    </div><!-- Fin card -->

  </div><!-- Fin container-fluid -->
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
