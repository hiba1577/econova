<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/JournalController.php';

exigerAdmin();
verifierFormulaire();

$utilisateurController = new UtilisateurController();
$journalController = new JournalController();
$actions = ['bloquer' => 'bloqué(s)', 'debloquer' => 'débloqué(s)', 'supprimer' => 'supprimé(s)'];
$action = $_POST['action'] ?? '';
$ids = array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))));

// Retour à la même page de la liste (seulement les filtres connus)
parse_str((string) ($_POST['retour'] ?? ''), $retour);
$retour = array_intersect_key($retour, array_flip(['recherche', 'role', 'statut', 'tri', 'page']));
$adresse = 'utilisateurs-liste.php' . (empty($retour) ? '' : '?' . http_build_query($retour));

if (!isset($actions[$action])) {
    $_SESSION['erreur'] = 'Veuillez choisir une action.';
} elseif (empty($ids) || count($ids) > 100) {
    $_SESSION['erreur'] = 'Cochez entre 1 et 100 utilisateurs.';
} else {
    $faits = 0;
    $ignores = [];
    foreach ($ids as $id) {
        $utilisateur = $utilisateurController->getUtilisateurById($id);
        if (!$utilisateur) {
            continue;
        }
        if ($id === (int) $_SESSION['user']['id']) {
            $ignores[] = 'votre propre compte';
            continue;
        }
        if ($action !== 'debloquer' && $utilisateurController->estDernierAdmin($utilisateur)) {
            $ignores[] = 'le dernier administrateur (' . $utilisateur['prenom'] . ' ' . $utilisateur['nom'] . ')';
            continue;
        }
        if ($action === 'bloquer' && $utilisateur['statut'] !== 'bloque') {
            $utilisateurController->changerStatut($id, 'bloque');
            $journalController->ajouter('blocage', $id, 'Compte bloqué (action groupée) : ' . $journalController->decrire($utilisateur));
            $faits++;
        } elseif ($action === 'debloquer' && $utilisateur['statut'] !== 'actif') {
            $utilisateurController->changerStatut($id, 'actif');
            $journalController->ajouter('deblocage', $id, 'Compte réactivé (action groupée) : ' . $journalController->decrire($utilisateur));
            $faits++;
        } elseif ($action === 'supprimer') {
            $utilisateurController->Delete($id);
            $journalController->ajouter('suppression', $id, 'Compte supprimé (action groupée) : ' . $journalController->decrire($utilisateur));
            $faits++;
        }
    }
    $_SESSION['message'] = $faits . ' compte(s) ' . $actions[$action] . '.';
    if (!empty($ignores)) {
        $_SESSION['message'] .= ' Ignoré(s) : ' . implode(', ', array_unique($ignores)) . '.';
    }
}

header('Location: ' . $adresse);
exit;
