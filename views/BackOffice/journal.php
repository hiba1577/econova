<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/JournalController.php';

exigerAdmin();

$journalController = new JournalController();
$action = (string) ($_GET['action'] ?? '');
$du = (string) ($_GET['du'] ?? '');
$au = (string) ($_GET['au'] ?? '');
$erreurs = $journalController->validerFiltres($action, $du, $au);
$entrees = empty($erreurs) ? $journalController->readJournal($action, $du, $au) : [];

$couleurs = [
    'ajout' => 'text-bg-success',
    'modification' => 'text-bg-primary',
    'suppression' => 'text-bg-danger',
    'blocage' => 'text-bg-warning',
    'deblocage' => 'text-bg-info',
    'role' => 'text-bg-dark',
    'export' => 'text-bg-secondary'
];

$titre = 'Journal d\'audit';
$menu = 'journal';
include __DIR__ . '/includes/header.php';
?>

        <div class="card mb-4">
          <div class="card-body">
            <form method="get" action="journal.php" class="row g-3 align-items-start" novalidate>
              <div class="col-md-4">
                <label for="action" class="form-label">Action</label>
                <select id="action" name="action" class="form-select">
                  <option value="">Toutes les actions</option>
                  <?php foreach (JournalController::ACTIONS as $cle => $libelle): ?>
                    <option value="<?= $cle ?>" <?= $action === $cle ? 'selected' : '' ?>><?= htmlspecialchars($libelle) ?></option>
                  <?php endforeach; ?>
                </select>
                <div class="erreur-champ"><?= htmlspecialchars($erreurs['action'] ?? '') ?></div>
              </div>
              <div class="col-md-3">
                <label for="du" class="form-label">Du</label>
                <input type="date" id="du" name="du" class="form-control" data-regle="date" data-optionnel="1" value="<?= htmlspecialchars($du) ?>">
                <div class="erreur-champ"><?= htmlspecialchars($erreurs['du'] ?? '') ?></div>
              </div>
              <div class="col-md-3">
                <label for="au" class="form-label">Au</label>
                <input type="date" id="au" name="au" class="form-control" data-regle="dateapres" data-champ="du" data-optionnel="1" value="<?= htmlspecialchars($au) ?>">
                <div class="erreur-champ"><?= htmlspecialchars($erreurs['au'] ?? '') ?></div>
              </div>
              <div class="col-md-2 d-flex gap-2 pt-md-4 mt-md-2">
                <button type="submit" class="btn btn-vivora w-100"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrer</button>
                <a href="journal.php" class="btn btn-outline-secondary" title="Effacer les filtres" aria-label="Effacer les filtres"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
              </div>
            </form>
          </div>
        </div>

        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title"><?= count($entrees) ?> action(s)<?= count($entrees) === 200 ? ' (les 200 plus récentes)' : '' ?></h3>
          </div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th scope="col">Date</th>
                  <th scope="col">Administrateur</th>
                  <th scope="col">Action</th>
                  <th scope="col">Compte concerné</th>
                  <th scope="col">Détails</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($entrees)): ?>
                  <tr><td colspan="5" class="text-center">Aucune action pour ces filtres.</td></tr>
                <?php endif; ?>
                <?php foreach ($entrees as $e): ?>
                  <tr>
                    <td class="text-nowrap"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($e['date_action']))) ?></td>
                    <td><?= $e['admin_nom'] !== null ? htmlspecialchars($e['admin_prenom'] . ' ' . $e['admin_nom']) : '<em>Compte supprimé</em>' ?></td>
                    <td><span class="badge <?= $couleurs[$e['action']] ?? 'text-bg-light' ?>"><?= htmlspecialchars(JournalController::ACTIONS[$e['action']] ?? $e['action']) ?></span></td>
                    <td>
                      <?php if ($e['cible_id'] !== null): ?>
                        <a href="utilisateur-detail.php?id=<?= (int) $e['cible_id'] ?>">#<?= (int) $e['cible_id'] ?></a>
                      <?php else: ?>
                        -
                      <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($e['details']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
