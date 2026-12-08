<?php
/**
 * VIVORA – Vue Back : Tous les participants (global)
 * Variables : $inscriptions, $evenements, $total, $nbPages, $page,
 *             $filtreEvenement, $recherche
 */
require __DIR__ . '/../layout/header.php';
?>

<!-- ── En-tête ───────────────────────────────────────────────── -->
<div class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="m-0">
          <i class="bi bi-people-fill me-2" aria-hidden="true"></i>
          Tous les participants
        </h1>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right" aria-label="Fil d'Ariane">
          <li class="breadcrumb-item">
            <a href="<?= BASE_URL ?>index.php?controller=evenement&action=adminDashboard">Tableau de bord</a>
          </li>
          <li class="breadcrumb-item active">Participants</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<!-- ── Contenu ───────────────────────────────────────────────── -->
<section class="content">
  <div class="container-fluid">

    <!-- ── Formulaire filtres ─────────────────────────────────── -->
    <form method="GET"
          action="<?= BASE_URL ?>index.php"
          class="card card-outline mb-4"
          role="search"
          aria-label="Filtres participants">
      <input type="hidden" name="controller" value="evenement">
      <input type="hidden" name="action"     value="adminTousParticipants">

      <div class="card-body">
        <div class="row g-3 align-items-end">

          <!-- Filtre événement -->
          <div class="col-md-4">
            <label for="filtre-evenement" class="form-label fw-semibold">
              <i class="bi bi-calendar-event me-1"></i> Événement
            </label>
            <select name="evenement_id" id="filtre-evenement" class="form-select">
              <option value="0">Tous les événements</option>
              <?php foreach ($evenements as $ev): ?>
                <option value="<?= $ev->getId() ?>"
                  <?= $filtreEvenement === $ev->getId() ? 'selected' : '' ?>>
                  <?= htmlspecialchars($ev->getTitre()) ?>
                  (<?= htmlspecialchars($ev->getDateFormatee()) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Recherche nom / email -->
          <div class="col-md-4">
            <label for="filtre-recherche" class="form-label fw-semibold">
              <i class="bi bi-search me-1"></i> Nom ou e-mail
            </label>
            <input type="search"
                   name="q"
                   id="filtre-recherche"
                   class="form-control"
                   placeholder="Chercher…"
                   value="<?= htmlspecialchars($recherche) ?>">
          </div>

          <!-- Boutons -->
          <div class="col-md-4 d-flex gap-2 flex-wrap">
            <button type="submit" class="btn btn-vivora">
              <i class="bi bi-funnel me-1" aria-hidden="true"></i> Filtrer
            </button>
            <a href="<?= BASE_URL ?>index.php?controller=evenement&action=adminTousParticipants"
               class="btn btn-outline-secondary">
              <i class="bi bi-x-circle me-1" aria-hidden="true"></i> Réinitialiser
            </a>

            <!-- Export CSV -->
            <a href="<?= BASE_URL ?>index.php?controller=evenement&action=adminExportCsv<?=
                $filtreEvenement ? '&evenement_id=' . $filtreEvenement : ''
              ?><?= $recherche !== '' ? '&q=' . urlencode($recherche) : '' ?>"
               class="btn btn-outline-success ms-auto"
               aria-label="Exporter en CSV (respecte les filtres actifs)">
              <i class="bi bi-download me-1" aria-hidden="true"></i>
              Exporter en CSV
            </a>
          </div>

        </div>
      </div>
    </form>

    <!-- ── Résumé ──────────────────────────────────────────────── -->
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
      <p class="mb-0 text-muted">
        <strong><?= number_format($total, 0, ',', ' ') ?></strong>
        inscription<?= $total > 1 ? 's' : '' ?> trouvée<?= $total > 1 ? 's' : '' ?>
        <?php if ($filtreEvenement || $recherche !== ''): ?>
          <span class="badge bg-secondary ms-2">filtre actif</span>
        <?php endif; ?>
      </p>
      <span class="text-muted small">
        Page <?= $page ?> / <?= $nbPages ?>
      </span>
    </div>

    <!-- ── Tableau ────────────────────────────────────────────── -->
    <div class="card">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-striped mb-0"
                 aria-label="Liste de toutes les inscriptions">
            <thead class="table-dark">
              <tr>
                <th scope="col">#</th>
                <th scope="col">Nom</th>
                <th scope="col">E-mail</th>
                <th scope="col">Téléphone</th>
                <th scope="col">Accessibilité</th>
                <th scope="col">Événement</th>
                <th scope="col">Date événement</th>
                <th scope="col">Inscrit le</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($inscriptions)): ?>
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">
                    <i class="bi bi-person-x" style="font-size:2rem;"></i>
                    <p class="mt-2">Aucune inscription trouvée.</p>
                  </td>
                </tr>
              <?php else: ?>
                <?php
                $debut = ($page - 1) * 10 + 1;
                foreach ($inscriptions as $k => $ins):
                ?>
                <tr>
                  <td class="text-muted"><?= $debut + $k ?></td>
                  <td>
                    <strong><?= htmlspecialchars($ins['prenom'] . ' ' . $ins['nom']) ?></strong>
                  </td>
                  <td>
                    <a href="mailto:<?= htmlspecialchars($ins['email']) ?>"
                       style="color:var(--vivora-sarcelle);">
                      <?= htmlspecialchars($ins['email']) ?>
                    </a>
                  </td>
                  <td><?= htmlspecialchars($ins['telephone'] ?? '—') ?></td>
                  <td>
                    <?php if (!empty($ins['besoin_accessibilite'])): ?>
                      <span class="badge"
                            style="background:var(--vivora-sarcelle);color:#fff;cursor:help;"
                            title="<?= htmlspecialchars($ins['besoin_accessibilite']) ?>">
                        <i class="bi bi-universal-access me-1"></i>Besoin
                      </span>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <a href="<?= BASE_URL ?>index.php?controller=evenement&action=adminParticipants&id=<?= (int) $ins['ev_id'] ?>"
                       style="color:var(--vivora-sarcelle);">
                      <?= htmlspecialchars($ins['ev_titre']) ?>
                    </a>
                    <br>
                    <small class="text-muted"><?= htmlspecialchars($ins['lieu_nom']) ?></small>
                  </td>
                  <td>
                    <?= htmlspecialchars(date('d/m/Y', strtotime($ins['date_evenement']))) ?>
                    <small class="text-muted">
                      <?= htmlspecialchars(substr($ins['heure'], 0, 5)) ?>
                    </small>
                  </td>
                  <td>
                    <?= htmlspecialchars(
                        date('d/m/Y à H:i',
                             strtotime($ins['date_inscription'] ?? $ins['created_at'] ?? 'now'))
                    ) ?>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div><!-- Fin table-responsive -->
      </div><!-- Fin card-body -->
    </div><!-- Fin card -->

    <!-- ── Pagination ─────────────────────────────────────────── -->
    <?php if ($nbPages > 1): ?>
    <nav aria-label="Pagination des participants" class="mt-3">
      <ul class="pagination justify-content-center flex-wrap">

        <!-- Précédent -->
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
          <a class="page-link"
             href="<?= BASE_URL ?>index.php?controller=evenement&action=adminTousParticipants&page=<?= $page - 1 ?><?= $filtreEvenement ? '&evenement_id=' . $filtreEvenement : '' ?><?= $recherche !== '' ? '&q=' . urlencode($recherche) : '' ?>"
             aria-label="Page précédente">
            &laquo;
          </a>
        </li>

        <?php for ($p = 1; $p <= $nbPages; $p++): ?>
          <!-- Afficher uniquement les pages proches de la page courante -->
          <?php if ($p === 1 || $p === $nbPages || abs($p - $page) <= 2): ?>
            <?php if (abs($p - $page) === 3 && $p !== 1 && $p !== $nbPages): ?>
              <li class="page-item disabled"><span class="page-link">…</span></li>
            <?php endif; ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>"
                <?= $p === $page ? 'aria-current="page"' : '' ?>>
              <a class="page-link"
                 href="<?= BASE_URL ?>index.php?controller=evenement&action=adminTousParticipants&page=<?= $p ?><?= $filtreEvenement ? '&evenement_id=' . $filtreEvenement : '' ?><?= $recherche !== '' ? '&q=' . urlencode($recherche) : '' ?>">
                <?= $p ?>
              </a>
            </li>
          <?php endif; ?>
        <?php endfor; ?>

        <!-- Suivant -->
        <li class="page-item <?= $page >= $nbPages ? 'disabled' : '' ?>">
          <a class="page-link"
             href="<?= BASE_URL ?>index.php?controller=evenement&action=adminTousParticipants&page=<?= $page + 1 ?><?= $filtreEvenement ? '&evenement_id=' . $filtreEvenement : '' ?><?= $recherche !== '' ? '&q=' . urlencode($recherche) : '' ?>"
             aria-label="Page suivante">
            &raquo;
          </a>
        </li>

      </ul>
    </nav>
    <?php endif; ?>

  </div><!-- Fin container-fluid -->
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
