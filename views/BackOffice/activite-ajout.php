<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';
require_once __DIR__ . '/../../controllers/CategorieController.php';

exigerAdmin();

$activiteController = new ActiviteController();
$categorieController = new CategorieController();
$categories = $categorieController->readCategorie();

$erreurs = [];
$valeurs = ['duree_minutes' => '60', 'niveau' => 'debutant', 'statut' => 'active', 'categorie_id' => (int) ($_GET['categorie'] ?? 0)];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $valeurs = $_POST;
    $erreurs = $activiteController->valider($_POST);

    if (empty($erreurs)) {
        $activite = new Activite(
            null,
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
        $id = $activiteController->Create($activite);
        if ($id) {
            $_SESSION['message'] = 'L\'activité a été ajoutée.';
            header('Location: activite-detail.php?id=' . $id);
            exit;
        }
    }
}

$titre = 'Ajouter une activité';
$menu = 'activite-ajout';
$cssPage = ['assets/css/activites-admin.css'];
$jsPage = ['assets/js/activites-form.js'];
$action = 'activite-ajout.php';
$libelleCarte = 'Nouvelle activité adaptée';
$libelleBouton = 'Ajouter';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/form-activite.php';
include __DIR__ . '/includes/footer.php';
