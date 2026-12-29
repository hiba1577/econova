<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/CampagneController.php';

exigerAdmin();

$partenaireController = new PartenaireController();
$campagneController = new CampagneController();
$partenaires = $partenaireController->readPartenaire();
$idsValides = array_map('strval', array_column($partenaires, 'id'));

$erreurs = [];
$valeurs = [
    'statut' => 'active',
    'date_debut' => date('Y-m-d'),
    'date_fin' => date('Y-m-d', strtotime('+30 days'))
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $valeurs = $_POST;
    $erreurs = $campagneController->valider($_POST, $idsValides);

    if (empty($erreurs) && $campagneController->Create($campagneController->depuisFormulaire($_POST))) {
        $_SESSION['message'] = 'La campagne a été ajoutée.';
        header('Location: campagnes-liste.php');
        exit;
    }
}

$titre = 'Ajouter une campagne';
$menu = 'campagne-ajout';
include __DIR__ . '/includes/header.php';
?>

        <div class="card card-vivora mb-4">
          <div class="card-header"><h3 class="card-title">Nouvelle campagne de dons</h3></div>
          <form method="post" action="campagne-ajout.php" novalidate>
            <?php if (!empty($erreurs)): ?>
              <div class="alert alert-danger m-3 mb-0">Veuillez corriger les erreurs en rouge.</div>
            <?php endif; ?>
            <?php include __DIR__ . '/includes/campagne-formulaire.php'; ?>
            <div class="card-footer d-flex gap-2">
              <button type="submit" class="btn btn-vivora"><i class="bi bi-check-lg" aria-hidden="true"></i> Ajouter</button>
              <a href="campagnes-liste.php" class="btn btn-outline-secondary">Annuler</a>
            </div>
          </form>
        </div>

<?php include __DIR__ . '/includes/footer.php'; ?>
