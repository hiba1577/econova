<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/AssistantController.php';

exigerAdmin();

$ctrl = new AssistantController();
$logs = $ctrl->lireLogs(200);
$total = $ctrl->compterLogs();

$titre = 'Logs de l\'assistant IA';
$menu  = 'assistant-logs';
include __DIR__ . '/includes/header.php';
?>
        <div class="card mb-4">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0"><i class="bi bi-robot me-2" aria-hidden="true"></i>Conversations Vivi</h3>
            <span class="badge text-bg-vivora"><?= (int) $total ?> message(s) au total</span>
          </div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Utilisateur</th>
                  <th>Question</th>
                  <th>Réponse de Vivi</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($logs)): ?>
                  <tr><td colspan="4" class="text-center py-4">Aucune conversation enregistrée pour l'instant.</td></tr>
                <?php endif; ?>
                <?php foreach ($logs as $l): ?>
                  <tr>
                    <td class="text-nowrap small"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($l['date_message']))) ?></td>
                    <td class="small">
                      <?php if ($l['prenom'] ?? null): ?>
                        <?= htmlspecialchars($l['prenom'] . ' ' . ($l['nom'] ?? '')) ?>
                      <?php else: ?>
                        <span class="text-muted">Visiteur</span>
                      <?php endif; ?>
                    </td>
                    <td class="small" style="max-width:220px;"><?= nl2br(htmlspecialchars($l['question'])) ?></td>
                    <td class="small" style="max-width:320px;"><?= nl2br(htmlspecialchars($l['reponse'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
<?php include __DIR__ . '/includes/footer.php'; ?>
