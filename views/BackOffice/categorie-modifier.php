<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CategorieController.php';

exigerAdmin();

$categorieController = new CategorieController();
$id = (int) ($_GET['id'] ?? 0);
$categorie = $categorieController->getCategorieById($id);
if (!$categorie) {
    $_SESSION['erreur'] = 'Catégorie introuvable.';
    header('Location: categories-liste.php');
    exit;
}

$erreurs = [];
$valeurs = $categorie;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $valeurs = $_POST;
    $erreurs = $categorieController->valider($_POST, $id);

    if (empty($erreurs)) {
        $modifiee = new Categorie($id, trim($_POST['nom']), trim($_POST['description']), $_POST['icone']);
        if ($categorieController->Update($modifiee, $id)) {
            $_SESSION['message'] = 'La catégorie a été modifiée.';
            header('Location: categorie-detail.php?id=' . $id);
            exit;
        }
    }
}

$titre = 'Modifier la catégorie';
$menu = 'categories';
$cssPage = ['assets/css/activites-admin.css'];
$action = 'categorie-modifier.php?id=' . $id;
$libelleCarte = 'Modifier « ' . $categorie['nom'] . ' »';
$libelleBouton = 'Enregistrer';
include __DIR__ . '/includes/header.php';
include __DIR__ . '/includes/form-categorie.php';
include __DIR__ . '/includes/footer.php';
