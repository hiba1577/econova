<?php
/**
 * VIVORA – Contrôleur Avis (Task 2)
 * Front : créer, modifier, supprimer ses propres avis + page "Mes avis".
 * Back  : liste admin, masquer/afficher, supprimer.
 *
 * Actions front  : creer, modifier, supprimer, mesAvis
 * Actions admin  : adminAvis, adminToggle, adminSupprimer
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/AvisRepository.php';
require_once __DIR__ . '/../models/EvenementRepository.php';

class AvisController
{
    private AvisRepository      $avisRepo;
    private EvenementRepository $evenementRepo;

    public function __construct()
    {
        $this->avisRepo      = new AvisRepository();
        $this->evenementRepo = new EvenementRepository();
    }

    // ================================================================
    // FRONT OFFICE
    // ================================================================

    /**
     * Action : creer
     * POST depuis la section avis du détail événement.
     * Règle : utilisateur connecté + événement PASSÉ + pas d'avis existant.
     */
    public function creer(): void
    {
        requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'index.php?controller=evenement&action=list');
            exit;
        }

        // Vérification CSRF
        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Jeton CSRF invalide.');
        }

        $evenementId   = (int) ($_POST['evenement_id'] ?? 0);
        $utilisateurId = (int) $_SESSION['user']['id'];
        $note          = (int) ($_POST['note'] ?? 0);
        $commentaire   = trim($_POST['commentaire'] ?? '');

        $evenement = $this->evenementRepo->findById($evenementId);

        // Vérifications métier
        $erreur = null;
        if (!$evenement) {
            $erreur = 'Événement introuvable.';
        } elseif ($evenement->estAVenir()) {
            $erreur = 'Vous ne pouvez laisser un avis qu\'après la date de l\'événement.';
        } elseif ($this->avisRepo->findByUtilisateurEtEvenement($utilisateurId, $evenementId)) {
            $erreur = 'Vous avez déjà laissé un avis pour cet événement.';
        } elseif ($note < 1 || $note > 5) {
            $erreur = 'La note doit être comprise entre 1 et 5.';
        } elseif (mb_strlen($commentaire) < 10 || mb_strlen($commentaire) > 500) {
            $erreur = 'Le commentaire doit contenir entre 10 et 500 caractères.';
        }

        if ($erreur) {
            $_SESSION['erreur'] = $erreur;
            header('Location: ' . BASE_URL . 'index.php?controller=evenement&action=show&id=' . $evenementId . '#avis');
            exit;
        }

        $this->avisRepo->create($evenementId, $utilisateurId, $note, $commentaire);
        $_SESSION['message'] = 'Votre avis a bien été publié. Merci !';
        header('Location: ' . BASE_URL . 'index.php?controller=evenement&action=show&id=' . $evenementId . '#avis');
        exit;
    }

    /**
     * Action : modifier
     * GET = affiche le formulaire pré-rempli.
     * POST = enregistre les modifications.
     * Règle : seul le propriétaire peut modifier son avis.
     */
    public function modifier(): void
    {
        requireAuth();

        $id            = (int) ($_GET['id'] ?? 0);
        $utilisateurId = (int) $_SESSION['user']['id'];
        $avis          = $this->avisRepo->findById($id);

        // Vérification : l'avis appartient bien à cet utilisateur
        if (!$avis || (int) $avis['utilisateur_id'] !== $utilisateurId) {
            $_SESSION['erreur'] = 'Avis introuvable ou accès non autorisé.';
            header('Location: ' . BASE_URL . 'index.php?controller=avis&action=mesAvis');
            exit;
        }

        $erreurs   = [];
        $evenement = $this->evenementRepo->findById((int) $avis['evenement_id']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                http_response_code(403);
                exit('Jeton CSRF invalide.');
            }

            $note        = (int) ($_POST['note'] ?? 0);
            $commentaire = trim($_POST['commentaire'] ?? '');

            if ($note < 1 || $note > 5) {
                $erreurs['note'] = 'La note doit être comprise entre 1 et 5 étoiles.';
            }
            if (mb_strlen($commentaire) < 10 || mb_strlen($commentaire) > 500) {
                $erreurs['commentaire'] = 'Le commentaire doit contenir entre 10 et 500 caractères.';
            }

            if (empty($erreurs)) {
                $this->avisRepo->update($id, $note, $commentaire);
                $_SESSION['message'] = 'Votre avis a bien été modifié.';
                header('Location: ' . BASE_URL . 'index.php?controller=avis&action=mesAvis');
                exit;
            }

            // Mettre à jour les valeurs pour ré-afficher le formulaire
            $avis['note']        = $note;
            $avis['commentaire'] = $commentaire;
        }

        require __DIR__ . '/../views/front/avis/modifier.php';
    }

    /**
     * Action : supprimer
     * POST uniquement + CSRF.
     * Règle : seul le propriétaire peut supprimer son avis.
     */
    public function supprimer(): void
    {
        requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . BASE_URL . 'index.php?controller=avis&action=mesAvis');
            exit;
        }

        if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Jeton CSRF invalide.');
        }

        $id            = (int) ($_POST['avis_id'] ?? 0);
        $utilisateurId = (int) $_SESSION['user']['id'];
        $avis          = $this->avisRepo->findById($id);

        if (!$avis || (int) $avis['utilisateur_id'] !== $utilisateurId) {
            $_SESSION['erreur'] = 'Avis introuvable ou accès non autorisé.';
        } else {
            $this->avisRepo->delete($id);
            $_SESSION['message'] = 'Votre avis a bien été supprimé.';
        }

        header('Location: ' . BASE_URL . 'index.php?controller=avis&action=mesAvis');
        exit;
    }

    /**
     * Action : mesAvis
     * Page "Mes avis" : liste des avis de l'utilisateur connecté.
     */
    public function mesAvis(): void
    {
        requireAuth();

        $utilisateurId = (int) $_SESSION['user']['id'];
        $avis          = $this->avisRepo->findByUtilisateur($utilisateurId);

        $titreOnglet    = 'Mes avis';
        $metaDescription = 'Consultez et gérez vos avis sur les événements Vivora.';
        $pageActive     = 'mes-avis';

        require __DIR__ . '/../views/front/avis/mes_avis.php';
    }

    // ================================================================
    // BACK OFFICE (Task 3)
    // ================================================================

    /**
     * Action : adminAvis
     * Liste tous les avis avec filtres (événement, note, statut).
     */
    public function adminAvis(): void
    {
        $filtres = [
            'evenement_id' => isset($_GET['evenement_id']) ? (int) $_GET['evenement_id'] : 0,
            'note'         => isset($_GET['note']) ? (int) $_GET['note'] : 0,
            'statut'       => $_GET['statut'] ?? '',
        ];

        $avis       = $this->avisRepo->findAllAdmin($filtres);
        $evenements = $this->evenementRepo->findAll(false);

        $titreOnglet = 'Gestion des avis';
        $pageActive  = 'admin-avis';
        $menuActif   = 'lieux-evenements';

        require __DIR__ . '/../views/back/avis/liste.php';
    }

    /**
     * Action : adminToggle
     * Bascule visible ↔ masqué (POST + CSRF).
     */
    public function adminToggle(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Accès refusé.');
        }

        $id = (int) ($_POST['avis_id'] ?? 0);
        if ($id > 0) {
            $this->avisRepo->toggleStatut($id);
        }

        // Revenir à la liste avec les mêmes filtres
        $params = http_build_query([
            'controller'   => 'avis',
            'action'       => 'adminAvis',
            'evenement_id' => $_POST['filtre_evenement_id'] ?? 0,
            'note'         => $_POST['filtre_note']         ?? 0,
            'statut'       => $_POST['filtre_statut']       ?? '',
        ]);
        header('Location: ' . BASE_URL . 'index.php?' . $params);
        exit;
    }

    /**
     * Action : adminSupprimer
     * Supprime définitivement un avis (POST + CSRF).
     */
    public function adminSupprimer(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            exit('Accès refusé.');
        }

        $id = (int) ($_POST['avis_id'] ?? 0);
        if ($id > 0) {
            $this->avisRepo->delete($id);
        }

        $params = http_build_query([
            'controller'   => 'avis',
            'action'       => 'adminAvis',
            'evenement_id' => $_POST['filtre_evenement_id'] ?? 0,
            'note'         => $_POST['filtre_note']         ?? 0,
            'statut'       => $_POST['filtre_statut']       ?? '',
        ]);
        header('Location: ' . BASE_URL . 'index.php?' . $params);
        exit;
    }
}
