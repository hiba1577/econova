<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/CategorieController.php';

exigerAdmin();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$categorieController = new CategorieController();
$categorie = $categorieController->getCategorieById($id);

if (!$categorie) {
    $_SESSION['erreur'] = 'Catégorie introuvable.';
} elseif (!$categorieController->peutSupprimer($id)) {
    // Règle métier : on ne supprime pas une catégorie qui contient des activités
    $_SESSION['erreur'] = 'Impossible de supprimer « ' . $categorie['nom'] . ' » : elle contient encore ' . (int) $categorie['nb_activites'] . ' activité(s). Déplacez ou supprimez-les d\'abord.';
} else {
    $categorieController->Delete($id);
    $_SESSION['message'] = 'La catégorie a été supprimée.';
}

header('Location: categories-liste.php');
exit;
