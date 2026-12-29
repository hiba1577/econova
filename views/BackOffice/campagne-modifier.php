<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/CampagneController.php';

exigerAdmin();

$partenaireController = new PartenaireController();
$campagneController = new CampagneController();
$id = (int) ($_GET['id'] ?? 0);
$campagne = $campagneController->getCampagneById($id);
if (!$campagne) {
    $_SESSION['erreur'] = 'Campagne introuvable.';
    header('Location: campagnes-liste.php');
    exit;
}

$partenaires = $partenaireController->readPartenaire();
$idsValides = array_map('strval', array_column($partenaires, 'id'));
$erreurs = [];
$valeurs = $campagne;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $valeurs = $_POST;
    $erreurs = $campagneController->valider($_POST, $idsValides);

    if (empty($erreurs) && $campagneController->Update($campagneController->depuisFormulaire($_POST), $id)) {
        $_SESSION['message'] = 'La campagne a été modifiée.';
        header('Location: campagnes-liste.php');
        exit;
    }
}

$titre = 'Modifier une campagne';
$menu = 'campagnes';
include __DIR__ . '/includes/header.php';
?>

        <div class="card card-vivora mb-4">
          <div class="card-header"><h3 class="card-title"><?= htmlspecialchars($campagne['titre']) ?></h3></div>
          <form method="post" action="campagne-modifier.php?id=<?= $id ?>" novalidate>
            <?php if (!empty($erreurs)): ?>
              <div class="alert alert-danger m-3 mb-0">Veuillez corriger les erreurs en rouge.</div>
            <?php endif; ?>
            <?php include __DIR__ . '/includes/campagne-formulaire.php'; ?>
            <div class="card-footer d-flex gap-2">
              <button type="submit" class="btn btn-vivora"><i class="bi bi-check-lg" aria-hidden="true"></i> Enregistrer</button>
              <a href="campagnes-liste.php" class="btn btn-outline-secondary">Annuler</a>
            </div>
          </form>
        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
