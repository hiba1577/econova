<?php
/**
 * VIVORA – Contrôleur Lieu
 * Gère toutes les actions liées aux lieux : front office et back office.
 */

// Chargement des dépendances
require_once __DIR__ . '/../models/Database.php';
require_once __DIR__ . '/../models/Lieu.php';
require_once __DIR__ . '/../models/Evenement.php';

class LieuController
{
    // ── Instance PDO ─────────────────────────────────────────
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    // ================================================================
    // FRONT OFFICE
    // ================================================================

    /**
     * Action : list
     * Affiche la liste des lieux accessibles avec filtres.
     * URL : index.php?controller=lieu&action=list
     */
    public function list(): void
    {
        // Construction des critères depuis les filtres GET
        $criteres = [];
        if (!empty($_GET['ville'])) {
            $criteres['ville'] = trim($_GET['ville']);
        }
        foreach (['rampe_acces', 'ascenseur', 'toilettes_adaptees', 'parking_pmr'] as $critere) {
            if (isset($_GET[$critere])) {
                $criteres[$critere] = true;
            }
        }

        $lieux = Lieu::trouverTous($criteres);

        require __DIR__ . '/../views/FrontOffice/lieux-evenements/lieux-liste.php';
    }

    /**
     * Action : show
     * Affiche la fiche détaillée d'un lieu et ses événements.
     * URL : index.php?controller=lieu&action=show&id=1
     */
    public function show(): void
    {
        $id    = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $lieu  = Lieu::trouverParId($id);

        // Les événements à venir de ce lieu (le passé n'apparaît pas)
        $evenements = $lieu
            ? Evenement::trouverTous(['lieu_id' => $lieu->getId(), 'a_venir' => true])
            : [];

        require __DIR__ . '/../views/FrontOffice/lieux-evenements/lieu-fiche.php';
    }

    // ================================================================
    // BACK OFFICE
    // ================================================================

    /**
     * Action : adminList
     * Affiche le tableau de gestion des lieux (back office).
     * URL : index.php?controller=lieu&action=adminList
     */
    public function adminList(): void
    {
        $lieux = Lieu::trouverTous();

        require __DIR__ . '/../views/BackOffice/lieux-evenements/lieux-liste.php';
    }

    /**
     * Action : adminCreate
     * Affiche le formulaire d'ajout d'un nouveau lieu (GET) / enregistre (POST).
     * URL : index.php?controller=lieu&action=adminCreate
     */
    public function adminCreate(): void
    {
        // ── Traitement du formulaire ──
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifierFormulaire();
            $lieu    = $this->hydraLieuDepuisPost(new Lieu());
            $erreurs = $this->validerLieu($lieu);

            if (empty($erreurs)) {
                $this->gererUploadImage($lieu, 'lieux');
                if ($lieu->enregistrer()) {
                    header('Location: lieux-liste.php?message=created');
                    exit;
                }
            }
            $action = 'create';
            require __DIR__ . '/../views/BackOffice/lieux-evenements/lieu-formulaire.php';
            return;
        }

        $lieu   = new Lieu(); // Objet vide pour le formulaire
        $action = 'create';  // Indique au formulaire qu'il est en mode "création"

        require __DIR__ . '/../views/BackOffice/lieux-evenements/lieu-formulaire.php';
    }

    /**
     * Action : adminEdit
     * Affiche le formulaire de modification d'un lieu existant.
     * URL : index.php?controller=lieu&action=adminEdit&id=1
     */
    public function adminEdit(): void
    {
        $id   = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['id'] ?? 0);
        $lieu = Lieu::trouverParId($id);

        if (!$lieu) {
            header('Location: lieux-liste.php?message=notfound');
            exit;
        }

        // ── Traitement du formulaire ──
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifierFormulaire();
            $lieu    = $this->hydraLieuDepuisPost($lieu);
            $erreurs = $this->validerLieu($lieu);

            if (empty($erreurs)) {
                $this->gererUploadImage($lieu, 'lieux');
                if ($lieu->enregistrer()) {
                    header('Location: lieux-liste.php?message=updated');
                    exit;
                }
            }
            $action = 'edit';
            require __DIR__ . '/../views/BackOffice/lieux-evenements/lieu-formulaire.php';
            return;
        }

        $action = 'edit'; // Indique au formulaire qu'il est en mode "modification"

        require __DIR__ . '/../views/BackOffice/lieux-evenements/lieu-formulaire.php';
    }

    /**
     * Action : adminDelete
     * Supprime un lieu (refusé s'il a des événements liés).
     * URL : index.php?controller=lieu&action=adminDelete&id=1
     */
    public function adminDelete(): void
    {
        verifierFormulaire(); // suppression uniquement en POST avec jeton CSRF
        $id   = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $lieu = Lieu::trouverParId($id);

        if ($lieu) {
            if ($lieu->supprimer()) {
                header('Location: lieux-liste.php?message=deleted');
            } else {
                // Règle métier : lieu avec événements liés
                header('Location: lieux-liste.php?message=refused');
            }
        } else {
            header('Location: lieux-liste.php?message=notfound');
        }
        exit;
    }

    // ================================================================
    // MÉTHODES PRIVÉES (validation / helpers)
    // ================================================================

    /**
     * Construit l'objet Lieu depuis $_POST.
     */
    private function hydraLieuDepuisPost(Lieu $lieu): Lieu
    {
        $lieu->setNom(trim($_POST['nom'] ?? ''));
        $lieu->setVille(trim($_POST['ville'] ?? ''));
        $lieu->setAdresse(trim($_POST['adresse'] ?? ''));
        $lieu->setDescription(trim($_POST['description'] ?? '') ?: null);
        $lieu->setRampeAcces(!empty($_POST['rampe_acces']));
        $lieu->setAscenseur(!empty($_POST['ascenseur']));
        $lieu->setToilettesAdaptees(!empty($_POST['toilettes_adaptees']));
        $lieu->setParkingPmr(!empty($_POST['parking_pmr']));
        return $lieu;
    }

    /**
     * Valide les règles métier du lieu.
     *
     * @return array Liste des messages d'erreur (vide si valide)
     */
    private function validerLieu(Lieu $lieu): array
    {
        $erreurs = [];

        if (mb_strlen($lieu->getNom()) < 2) {
            $erreurs[] = 'Le nom du lieu doit contenir au moins 2 caractères.';
        }
        if ($lieu->getVille() === '') {
            $erreurs[] = 'Veuillez choisir une ville.';
        }
        if (mb_strlen($lieu->getAdresse()) < 5) {
            $erreurs[] = 'L\'adresse complète est obligatoire (5 caractères minimum).';
        }
        return $erreurs;
    }

    /**
     * Gère l'upload facultatif de l'image du lieu.
     * Conserve l'image existante si aucun fichier n'est envoyé.
     */
    private function gererUploadImage(Lieu $lieu, string $dossier): void
    {
        if (empty($_FILES['image']['name']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            return; // Pas de nouvelle image : on garde l'existante
        }

        $fichier   = $_FILES['image'];
        $tailleMax = 2 * 1024 * 1024; // 2 Mo

        if ($fichier['size'] > $tailleMax) {
            return; // Trop volumineux : image ignorée
        }

        $infos = getimagesize($fichier['tmp_name']);
        if ($infos === false) {
            return; // Pas une image valide
        }

        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = $infos['mime'];
        if (!isset($extensions[$mime])) {
            return; // Format non autorisé
        }

        $repertoire = __DIR__ . '/../public/assets/front/img/' . $dossier;
        if (!is_dir($repertoire)) {
            @mkdir($repertoire, 0775, true);
        }

        $nom = 'img-' . uniqid() . '.' . $extensions[$mime];
        if (move_uploaded_file($fichier['tmp_name'], $repertoire . '/' . $nom)) {
            $lieu->setImage($nom);
        }
    }
}
