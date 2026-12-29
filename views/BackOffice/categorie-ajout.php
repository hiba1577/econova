<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CategorieController.php';

exigerAdmin();

$categorieController = new CategorieController();
$erreurs = [];
$valeurs = ['icone' => 'bi-activity'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $valeurs = $_POST;
    $erreurs = $categorieController->valider($_POST);

    if (empty($erreurs)) {
        $categorie = new Categorie(null, trim($_POST['nom']), trim($_POST['description']), $_POST['icone']);
        $id = $categorieController->Create($categorie);
        if ($id) {
            $_SESSION['message'] = 'La catégorie a été ajoutée.';
            header('Location: categorie-detail.php?id=' . $id);
            exit;
        }
    }
}

$titre = 'Ajouter une catégorie';
$menu = 'categorie-ajout';
$cssPage = ['assets/css/activites-admin.css'];
$action = 'categorie-ajout.php';
$libelleCarte = 'Nouvelle catégorie';
$libelleBouton = 'Ajouter';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/form-categorie.php';
include __DIR__ . '/includes/footer.php';
