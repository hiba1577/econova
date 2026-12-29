<?php
/**
 * VIVORA – Vue Back : Liste des participants d'un événement
 * Variables attendues depuis EvenementController::adminParticipants() :
 *   $evenement    (Evenement|null) – l'événement concerné (avec nb_inscrits)
 *   $participants (array)          – liste des participants (table inscription_evenement)
 *   $recherche    (string)         – filtre courant (partie avancée)
 */

$titreEv     = $evenement ? $evenement->getTitre() : 'Participants';
$titreOnglet = 'Participants – ' . $titreEv;
$pageActive  = 'evenements-participants';
$menuActif   = 'lieux-evenements';

$titre = $titreOnglet ?? 'Lieux et événements';
$menu = 'evenements';
$cssPage = ['assets/css/lieux-evenements.css'];
$jsPage = ['assets/js/lieux-evenements.js'];
include __DIR__ . '/../includes/header.php';

$nbInscrits = $evenement ? $evenement->getNbInscrits() : 0;
$capacite   = $evenement ? $evenement->getNbPlaces() : 0;
$restantes  = $evenement ? $evenement->getPlacesRestantes() : 0;
$taux       = $evenement ? $evenement->getTauxRemplissage() : 0;
?>


<!-- ── Contenu ───────────────────────────────────────────────── -->
<section class="content">
  <div class="container-fluid">

    <!-- Messages flash (participation supprimée / erreur) -->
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

    <!-- Résumé de l'événement -->
    <?php if ($evenement): ?>
      <div class="card mb-4" style="background-color: var(--vivora-sarcelle-clair); border: none;">
        <div class="card-body d-flex align-items-center gap-4 flex-wrap">
          <i class="bi bi-calendar-event-fill"
             style="font-size: 2.5rem; color: var(--vivora-sarcelle);" aria-hidden="true"></i>
          <div class="flex-grow-1">
            <h2 class="h5 mb-1" style="font-family: 'Lexend', sans-serif; color: var(--vivora-vert-profond);">
              <?= htmlspecialchars($evenement->getTitre()) ?>
            </h2>
            <p class="mb-0 text-muted">
              <i class="bi bi-calendar me-1" aria-hidden="true"></i>
              <?= htmlspecialchars($evenement->getDateFormatee()) ?>
              à <?= htmlspecialchars($evenement->getHeureCourte()) ?>
              <?php if ($evenement->getNomLieu()): ?>
                &nbsp;·&nbsp;
                <i class="bi bi-geo-alt me-1" aria-hidden="true"></i>
                <?= htmlspecialchars($evenement->getNomLieu()) ?>
              <?php endif; ?>
            </p>
          </div>
          <div class="text-center" role="status">
            <div style="font-family: 'Lexend', sans-serif; font-size: 1.8rem; color: var(--vivora-vert-profond); color: var(--vivora-vert-profond); line-height: 1;">
              <strong><?= $nbInscrits ?></strong>
              <span class="text-muted" style="font-size: 1rem;">/ <?= $capacite ?></span>
            </div>
            <small class="text-muted">
              inscrit<?= $nbInscrits > 1 ? 's' : '' ?> sur <?= $capacite ?> places
            </small>
          </div>
        </div>
        <div class="card-body pt-0">
          <!-- Barre de remplissage (partie avancée) -->
          <div class="d-flex align-items-center gap-3">
            <div class="progress flex-grow-1" role="progressbar"
                 aria-label="Taux de remplissage de l'événement"
                 aria-valuenow="<?= $taux ?>" aria-valuemin="0" aria-valuemax="100"
                 style="height: 14px;">
              <div class="progress-bar"
                   style="width: <?= $taux ?>%; background-color: <?= $evenement->estComplet() ? '#dc3545' : 'var(--vivora-sarcelle)' ?>;">
                <?= $taux ?>%
              </div>
            </div>
            <?php if ($evenement->estComplet()): ?>
              <span class="badge bg-danger">Complet</span>
            <?php else: ?>
              <span class="badge" style="background-color: var(--vivora-sarcelle); color: #fff;">
                <?= $restantes ?> place<?= $restantes > 1 ? 's' : '' ?> restante<?= $restantes > 1 ? 's' : '' ?>
              </span>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- Tableau des participants -->
    <div class="card">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h2 class="card-title mb-0">
          <i class="bi bi-person-lines-fill me-2" aria-hidden="true"></i>
          Liste des participants (<?= count($participants) ?>)
        </h2>

        <div class="d-flex gap-2 flex-wrap">
          <!-- Recherche de participant (partie avancée) -->
          <form method="GET" action="evenement-participants.php" class="d-flex gap-2" role="search"
                aria-label="Rechercher un participant">
            <input type="hidden" name="id" value="<?= $evenement ? (int) $evenement->getId() : 0 ?>">
            <input type="search"
                   class="form-control form-control-sm"
                   name="recherche"
                   value="<?= htmlspecialchars($recherche ?? '') ?>"
                   placeholder="Nom, e-mail, besoin…"
                   aria-label="Rechercher un participant par nom, e-mail ou besoin">
            <button type="submit" class="btn btn-sm btn-outline-secondary">
              <i class="bi bi-search" aria-hidden="true"></i>
            </button>
            <?php if (($recherche ?? '') !== ''): ?>
              <a href="evenement-participants.php?id=<?= $evenement ? (int) $evenement->getId() : 0 ?>"
                 class="btn btn-sm btn-outline-secondary"
                 aria-label="Réinitialiser la recherche">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
              </a>
            <?php endif; ?>
          </form>

          <!-- Bouton export CSV (partie avancée) -->
          <a href="evenement-participants-export.php?id=<?= $evenement ? (int) $evenement->getId() : 0 ?>"
             class="btn btn-outline-secondary btn-sm"
             aria-label="Exporter la liste des participants au format CSV"
             <?= empty($participants) ? 'tabindex="-1" style="pointer-events: none; opacity: 0.5;"' : '' ?>>
            <i class="bi bi-download me-1" aria-hidden="true"></i>
            Exporter CSV
          </a>
        </div>
      </div>
      <div class="card-body">

        <?php if (empty($participants)): ?>
          <div class="text-center py-5 text-muted">
            <i class="bi bi-person-x" style="font-size: 3rem;" aria-hidden="true"></i>
            <h3 class="h5 mt-3">Aucun participant<?= ($recherche ?? '') !== '' ? ' ne correspond à votre recherche' : ' inscrit' ?></h3>
            <p><?= ($recherche ?? '') !== '' ? 'Essayez avec un autre nom ou e-mail.' : "Les inscriptions pour cet événement n'ont pas encore commencé." ?></p>
          </div>

        <?php else: ?>
          <div class="table-responsive">
            <table class="table table-hover dt-table w-100"
                   aria-label="Liste des participants">
              <thead>
                <tr>
                  <th scope="col">#</th>
                  <th scope="col">Prénom</th>
                  <th scope="col">Nom</th>
                  <th scope="col">E-mail</th>
                  <th scope="col">Téléphone</th>
                  <th scope="col">Besoin d'accessibilité</th>
                  <th scope="col">Date d'inscription</th>
                  <th scope="col" class="text-center">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($participants as $i => $p): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td><?= htmlspecialchars($p['prenom'] ?? '—') ?></td>
                  <td><?= htmlspecialchars($p['nom'] ?? '—') ?></td>
                  <td>
                    <a href="mailto:<?= htmlspecialchars($p['email'] ?? '') ?>"
                       style="color: var(--vivora-sarcelle);">
                      <?= htmlspecialchars($p['email'] ?? '—') ?>
                    </a>
                  </td>
                  <td><?= htmlspecialchars($p['telephone'] ?? '—') ?></td>
                  <td>
                    <?php if (!empty($p['besoin_accessibilite'])): ?>
                      <span class="badge" style="background-color: var(--vivora-sarcelle); color: #fff;"
                            title="<?= htmlspecialchars($p['besoin_accessibilite']) ?>">
                        <i class="bi bi-universal-access" aria-hidden="true"></i>
                        Besoin spécifique
                      </span>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?= isset($p['created_at'])
                        ? htmlspecialchars(date('d/m/Y à H:i', strtotime($p['created_at'])))
                        : '—' ?>
                  </td>
                  <td class="text-center">
                    <!-- Supprimer la participation (partie avancée) -->
                    <form method="post" action="participant-supprimer.php" class="d-inline" onsubmit="return confirm('Supprimer la participation de <?= htmlspecialchars(addslashes(($p['prenom'] ?? '') . ' ' . ($p['nom'] ?? ''))) ?> ?')">
  <?= champJeton() ?>
  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
  <input type="hidden" name="evenement" value="<?= $evenement ? (int) $evenement->getId() : 0 ?>">
  <button type="submit" class="btn btn-sm btn-danger" aria-label="Supprimer la participation de <?= htmlspecialchars(($p['prenom'] ?? '') . ' ' . ($p['nom'] ?? '')) ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
</form>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

      </div><!-- Fin card-body -->
    </div><!-- Fin card -->

    <!-- Bouton retour -->
    <div class="mt-3">
      <a href="evenements-liste.php"
         class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
        Retour à la liste des événements
      </a>
    </div>

    <!-- Note -->
    <div class="callout callout-info mt-4" role="note">
      <h3 class="h6">
        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
        Gestion des participants
      </h3>
      <p class="mb-0 small">
        Les inscriptions proviennent de la table <code>inscription_evenement</code>
        (un e-mail unique par événement). Depuis cet onglet, vous pouvez rechercher
        un participant, exporter la liste en CSV et supprimer une participation.
        Vue globale : <a href="evenements-participations.php">Participants &amp; inscriptions</a>.
      </p>
    </div>

  </div><!-- Fin container-fluid -->
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
