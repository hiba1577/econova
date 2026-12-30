<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/AvisController.php';
require_once __DIR__ . '/../../controllers/JournalController.php';

exigerAdmin();
verifierFormulaire();

$id = (int) ($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';
$controller = new AvisController();
$avis = $controller->getAvisById($id);
$ok = false;
if ($avis) {
    if ($action === 'masquer') $ok = $controller->masquer($id);
    elseif ($action === 'rendre_visible') $ok = $controller->rendreVisible($id);
    elseif ($action === 'ignorer') $ok = $controller->ignorerSignalement($id);
    elseif ($action === 'supprimer') $ok = $controller->Delete($id);
}
if (!$avis) {
    $_SESSION['erreur'] = 'Avis introuvable.';
} elseif (!$ok) {
    $_SESSION['erreur'] = 'Action de modération invalide ou impossible.';
} else {
    $libelles = ['masquer' => 'Avis masqué', 'rendre_visible' => 'Avis rendu visible', 'ignorer' => 'Signalement de l\'avis ignoré', 'supprimer' => 'Avis supprimé'];
    (new JournalController())->ajouter('avis', $id, $libelles[$action]);
    $_SESSION['message'] = $libelles[$action] . '.';
}
header('Location: avis-liste.php');
exit;
