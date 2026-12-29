<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';
require_once __DIR__ . '/../../controllers/CategorieController.php';

exigerAdmin();

$activiteController = new ActiviteController();
$categorieController = new CategorieController();
$id = (int) ($_GET['id'] ?? 0);
$activite = $activiteController->getActiviteById($id);
if (!$activite) {
    $_SESSION['erreur'] = 'Activité introuvable.';
    header('Location: activites-liste.php');
    exit;
}
$categories = $categorieController->readCategorie();

$erreurs = [];
$valeurs = $activite;
$valeurs['heure'] = substr($activite['heure'], 0, 5);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $valeurs = $_POST;
    $erreurs = $activiteController->valider($_POST, $id);

    if (empty($erreurs)) {
        $modifiee = new Activite(
            $id,
            (int) $_POST['categorie_id'],
            trim($_POST['nom']),
            trim($_POST['description']),
            $_POST['jour'],
            $_POST['heure'],
            (int) $_POST['duree_minutes'],
            $_POST['niveau'],
            empty($_POST['adapte_visuel']) ? 0 : 1,
            empty($_POST['adapte_auditif']) ? 0 : 1,
            empty($_POST['adapte_moteur']) ? 0 : 1,
            empty($_POST['adapte_cognitif']) ? 0 : 1,
            $_POST['statut']
        );
        if ($activiteController->Update($modifiee, $id)) {
            $_SESSION['message'] = 'L\'activité a été modifiée.';
            header('Location: activite-detail.php?id=' . $id);
            exit;
        }
    }
}

$titre = 'Modifier l\'activité';
$menu = 'activites';
$cssPage = ['assets/css/activites-admin.css'];
$jsPage = ['assets/js/activites-form.js'];
$action = 'activite-modifier.php?id=' . $id;
$libelleCarte = 'Modifier « ' . $activite['nom'] . ' »';
$libelleBouton = 'Enregistrer';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/form-activite.php';
include __DIR__ . '/includes/footer.php';
