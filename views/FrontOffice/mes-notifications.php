<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/NotificationController.php';

exigerConnexion();

$notificationController = new NotificationController();
$id = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    if (($_POST['action'] ?? '') === 'tout_lu') {
        $nombre = $notificationController->marquerToutLu($id);
        $_SESSION['message'] = $nombre > 0 ? 'Toutes vos notifications sont marquées comme lues.' : 'Vous n\'aviez aucune notification non lue.';
    }
    header('Location: mes-notifications.php');
    exit;
}

$notifications = $notificationController->readNotificationsByUtilisateur($id);
$nonLues = $notificationController->compterNonLues($id);

$titre = 'Mes notifications';
$sousTitre = 'Les nouvelles de vos dons';
$pageActive = 'notifications';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-8">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
              <p class="mb-0"><strong><?= $nonLues ?></strong> notification(s) non lue(s) sur <?= count($notifications) ?>.</p>
              <?php if ($nonLues > 0): ?>
                <form method="post" action="mes-notifications.php" novalidate>
                  <?= champJeton() ?>
                  <input type="hidden" name="action" value="tout_lu">
                  <button type="submit" class="btn btn-vivora btn-sm"><i class="bi bi-check2-all" aria-hidden="true"></i> Tout marquer comme lu</button>
                </form>
              <?php endif; ?>
            </div>

            <?php if (empty($notifications)): ?>
              <p class="text-center">Vous n'avez pas encore de notification.</p>
            <?php else: ?>
              <ul class="liste-notifications list-unstyled">
                <?php foreach ($notifications as $n): ?>
                  <li class="notification <?= $n['lu'] ? 'lue' : 'non-lue' ?>">
                    <i class="bi <?= $n['lu'] ? 'bi-bell' : 'bi-bell-fill' ?>" aria-hidden="true"></i>
                    <div>
                      <?php if (!$n['lu']): ?><span class="badge bg-danger me-1">Nouveau</span><?php endif; ?>
                      <?= htmlspecialchars($n['message']) ?>
                      <br><span class="small text-muted"><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($n['date_creation']))) ?></span>
                    </div>
                  </li>
                <?php endforeach; ?>
              </ul>
              <a href="mes-dons.php" class="btn btn-outline-vivora mt-2">Voir mes dons</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
