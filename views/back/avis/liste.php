<?php
/**
 * VIVORA – Vue Back : Gestion des avis (Task 3)
 * Variables : $avis (array[]), $evenements (Evenement[]),
 *             $filtres ['evenement_id','note','statut']
 */
require __DIR__ . '/../layout/header.php';
?>

<!-- ── En-tête ───────────────────────────────────────────────── -->
<div class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="m-0">
          <i class="bi bi-chat-square-text me-2" aria-hidden="true"></i>
          Gestion des avis
        </h1>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
          <li class="breadcrumb-item">
            <a href="<?= BASE_URL ?>index.php?controller=evenement&action=adminDashboard">Tableau de bord</a>
          </li>
          <li class="breadcrumb-item active">Avis</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<section class="content">
  <div class="container-fluid">

    <!-- ── Filtres ───────────────────────────────────────────── -->
    <form method="GET" action="<?= BASE_URL ?>index.php"
          class="card card-outline mb-4">
      <input type="hidden" name="controller" value="avis">
      <input type="hidden" name="action"     value="adminAvis">
      <div class="card-body">
        <div class="row g-3 align-items-end">

          <div class="col-md-4">
            <label for="f-evenement" class="form-label fw-semibold">Événement</label>
            <select name="evenement_id" id="f-evenement" class="form-select">
              <option value="0">Tous les événements</option>
              <?php foreach ($evenements as $ev): ?>
                <option value="<?= $ev->getId() ?>"
                  <?= (int) $filtres['evenement_id'] === $ev->getId() ? 'selected' : '' ?>>
                  <?= htmlspecialchars($ev->getTitre()) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="col-md-2">
            <label for="f-note" class="form-label fw-semibold">Note</label>
            <select name="note" id="f-note" class="form-select">
              <option value="0">Toutes</option>
              <?php for ($n = 5; $n >= 1; $n--): ?>
                <option value="<?= $n ?>"
                  <?= (int) $filtres['note'] === $n ? 'selected' : '' ?>>
                  <?= $n ?> ★
                </option>
              <?php endfor; ?>
            </select>
          </div>

          <div class="col-md-2">
            <label for="f-statut" class="form-label fw-semibold">Statut</label>
            <select name="statut" id="f-statut" class="form-select">
              <option value="">Tous</option>
              <option value="visible" <?= $filtres['statut'] === 'visible' ? 'selected' : '' ?>>Visible</option>
              <option value="masque"  <?= $filtres['statut'] === 'masque'  ? 'selected' : '' ?>>Masqué</option>
            </select>
          </div>

          <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-vivora">
              <i class="bi bi-funnel me-1"></i>Filtrer
            </button>
            <a href="<?= BASE_URL ?>index.php?controller=avis&action=adminAvis"
               class="btn btn-outline-secondary">
              <i class="bi bi-x-circle me-1"></i>Réinitialiser
            </a>
          </div>
        </div>
      </div>
    </form>

    <!-- ── Résumé ─────────────────────────────────────────────── -->
    <p class="text-muted mb-3">
      <strong><?= count($avis) ?></strong>
      avis trouvé<?= count($avis) > 1 ? 's' : '' ?>
    </p>

    <!-- ── Tableau ───────────────────────────────────────────── -->
    <div class="card">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-striped mb-0"
                 aria-label="Liste des avis">
            <thead class="table-dark">
              <tr>
                <th>#</th>
                <th>Auteur</th>
                <th>Événement</th>
                <th>Note</th>
                <th>Commentaire</th>
                <th>Statut</th>
                <th>Date</th>
                <th class="text-center">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($avis)): ?>
                <tr>
                  <td colspan="8" class="text-center py-5 text-muted">
                    <i class="bi bi-chat-x" style="font-size:2rem;"></i>
                    <p class="mt-2">Aucun avis trouvé.</p>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($avis as $k => $av): ?>
                <tr>
                  <td class="text-muted"><?= $k + 1 ?></td>
                  <td>
                    <strong><?= htmlspecialchars($av['prenom'] . ' ' . $av['nom']) ?></strong>
                    <br>
                    <small class="text-muted"><?= htmlspecialchars($av['email']) ?></small>
                  </td>
                  <td>
                    <span style="font-size:.85rem;">
                      <?= htmlspecialchars($av['evenement_titre']) ?>
                    </span>
                    <br>
                    <small class="text-muted">
                      <?= htmlspecialchars(date('d/m/Y', strtotime($av['date_evenement']))) ?>
                    </small>
                  </td>
                  <td>
                    <span style="color:#f5a623;font-size:1rem;" aria-label="<?= (int) $av['note'] ?> sur 5">
                      <?php for ($s = 1; $s <= 5; $s++): ?>
                        <i class="bi <?= $s <= (int) $av['note'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
                      <?php endfor; ?>
                    </span>
                  </td>
                  <td style="max-width:260px;">
                    <span title="<?= htmlspecialchars($av['commentaire']) ?>"
                          style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                      <?= htmlspecialchars(mb_substr($av['commentaire'], 0, 80)) ?>
                      <?= mb_strlen($av['commentaire']) > 80 ? '…' : '' ?>
                    </span>
                  </td>
                  <td>
                    <?php if ($av['statut'] === 'visible'): ?>
                      <span class="badge" style="background:#d0ecea;color:#123B3A;border:1px solid #1F7A72;">
                        <i class="bi bi-eye me-1"></i>Visible
                      </span>
                    <?php else: ?>
                      <span class="badge" style="background:#fce8e3;color:#9b3a28;border:1px solid #e07a5f;">
                        <i class="bi bi-eye-slash me-1"></i>Masqué
                      </span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <small><?= htmlspecialchars(date('d/m/Y', strtotime($av['created_at']))) ?></small>
                  </td>
                  <td class="text-center">
                    <div class="d-flex gap-1 justify-content-center flex-wrap">

                      <!-- Masquer / Afficher -->
                      <form method="POST"
                            action="<?= BASE_URL ?>index.php?controller=avis&action=adminToggle"
                            class="d-inline">
                        <?= champCsrf() ?>
                        <input type="hidden" name="avis_id"            value="<?= (int) $av['id'] ?>">
                        <input type="hidden" name="filtre_evenement_id" value="<?= (int) $filtres['evenement_id'] ?>">
                        <input type="hidden" name="filtre_note"         value="<?= (int) $filtres['note'] ?>">
                        <input type="hidden" name="filtre_statut"       value="<?= htmlspecialchars($filtres['statut']) ?>">
                        <button type="submit"
                                class="btn btn-sm <?= $av['statut'] === 'visible' ? 'btn-warning' : 'btn-success' ?>"
                                title="<?= $av['statut'] === 'visible' ? 'Masquer' : 'Rendre visible' ?>"
                                aria-label="<?= $av['statut'] === 'visible' ? 'Masquer cet avis' : 'Rendre visible cet avis' ?>">
                          <i class="bi <?= $av['statut'] === 'visible' ? 'bi-eye-slash' : 'bi-eye' ?>"></i>
                        </button>
                      </form>

                      <!-- Supprimer -->
                      <form method="POST"
                            action="<?= BASE_URL ?>index.php?controller=avis&action=adminSupprimer"
                            class="d-inline"
                            onsubmit="return confirm('Supprimer définitivement cet avis ?')">
                        <?= champCsrf() ?>
                        <input type="hidden" name="avis_id"            value="<?= (int) $av['id'] ?>">
                        <input type="hidden" name="filtre_evenement_id" value="<?= (int) $filtres['evenement_id'] ?>">
                        <input type="hidden" name="filtre_note"         value="<?= (int) $filtres['note'] ?>">
                        <input type="hidden" name="filtre_statut"       value="<?= htmlspecialchars($filtres['statut']) ?>">
                        <button type="submit"
                                class="btn btn-sm btn-danger"
                                aria-label="Supprimer cet avis">
                          <i class="bi bi-trash"></i>
                        </button>
                      </form>

                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div><!-- Fin card -->

  </div>
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
