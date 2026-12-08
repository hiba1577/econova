<?php
/**
 * VIVORA – Contrôleur Lieu
 * Gère les actions liées aux lieux : front office (consultation, filtres)
 * et back office (CRUD complet avec validation PHP et règles métiers).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Lieu.php';
require_once __DIR__ . '/../models/Evenement.php';
require_once __DIR__ . '/../models/LieuRepository.php';
require_once __DIR__ . '/../models/EvenementRepository.php';
require_once __DIR__ . '/../models/ImageUploader.php';

class LieuController
{
    private LieuRepository $lieuRepo;
    private EvenementRepository $evenementRepo;

    public function __construct()
    {
        $this->lieuRepo      = new LieuRepository();
        $this->evenementRepo = new EvenementRepository();
    }

    // ================================================================
    // FRONT OFFICE
    // ================================================================

    /**
     * Action : list – liste des lieux avec filtres (ville + critères d'accessibilité).
     * URL : index.php?controller=lieu&action=list
     */
    public function list(): void
    {
        $filtres = [
            'ville'              => trim($_GET['ville'] ?? ''),
            'rampe_acces'        => isset($_GET['rampe_acces']),
            'ascenseur'          => isset($_GET['ascenseur']),
            'toilettes_adaptees' => isset($_GET['toilettes_adaptees']),
            'parking_pmr'        => isset($_GET['parking_pmr']),
        ];

        $lieux  = $this->lieuRepo->findAll($filtres);
        $villes = $this->lieuRepo->findVilles();

        require __DIR__ . '/../views/front/lieux/liste.php';
    }

    /**
     * Action : show – fiche d'un lieu + ses événements à venir (JOIN).
     * URL : index.php?controller=lieu&action=show&id=1
     */
    public function show(): void
    {
        $id         = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $lieu       = $this->lieuRepo->findById($id);
        $evenements = [];

        if ($lieu === null) {
            http_response_code(404);
        } else {
            $evenements = $this->evenementRepo->findByLieu($id, true);
        }

        require __DIR__ . '/../views/front/lieux/fiche.php';
    }

    // ================================================================
    // BACK OFFICE
    // ================================================================

    /** Action : adminList – tableau de gestion des lieux. */
    public function adminList(): void
    {
        $lieux = $this->lieuRepo->findAll();

        require __DIR__ . '/../views/back/lieux/liste.php';
    }

    /** Action : adminCreate – formulaire (GET) puis enregistrement (POST). */
    public function adminCreate(): void
    {
        $action  = 'create';
        $erreurs = [];
        $lieu    = new Lieu();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $lieu    = $this->construireDepuisPost(new Lieu(), $_POST);
            $erreurs = $this->valider($_POST);

            $erreurImage = null;
            $image = ImageUploader::enregistrer($_FILES['image'] ?? [], 'lieux', $erreurImage);
            if ($erreurImage) {
                $erreurs['image'] = $erreurImage;
            }

            if (empty($erreurs)) {
                $lieu->setImage($image);
                $this->lieuRepo->create($lieu);
                header('Location: index.php?controller=lieu&action=adminList&message=created');
                exit;
            }
        }

        require __DIR__ . '/../views/back/lieux/formulaire.php';
    }

    /** Action : adminEdit – formulaire pré-rempli (GET) puis mise à jour (POST). */
    public function adminEdit(): void
    {
        $id   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $lieu = $this->lieuRepo->findById($id);

        if ($lieu === null) {
            header('Location: index.php?controller=lieu&action=adminList');
            exit;
        }

        $action  = 'edit';
        $erreurs = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $imageActuelle = $lieu->getImage();
            $lieu    = $this->construireDepuisPost($lieu, $_POST);
            $erreurs = $this->valider($_POST);

            $erreurImage = null;
            $nouvelle = ImageUploader::enregistrer($_FILES['image'] ?? [], 'lieux', $erreurImage);
            if ($erreurImage) {
                $erreurs['image'] = $erreurImage;
            }

            if (empty($erreurs)) {
                $lieu->setImage($nouvelle ?? $imageActuelle); // on garde l'ancienne image si pas de nouvelle
                $this->lieuRepo->update($lieu);
                header('Location: index.php?controller=lieu&action=adminList&message=updated');
                exit;
            }
            $lieu->setImage($imageActuelle);
        }

        require __DIR__ . '/../views/back/lieux/formulaire.php';
    }

    /**
     * Action : adminDelete – supprime un lieu.
     * Règle métier : refusé si le lieu a des événements à venir avec des inscrits.
     */
    public function adminDelete(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

        if ($this->lieuRepo->findById($id) === null) {
            header('Location: index.php?controller=lieu&action=adminList');
            exit;
        }

        if ($this->lieuRepo->aInscriptionsAVenir($id)) {
            header('Location: index.php?controller=lieu&action=adminList&message=blocked');
            exit;
        }

        $this->lieuRepo->delete($id);
        header('Location: index.php?controller=lieu&action=adminList&message=deleted');
        exit;
    }

    // ================================================================
    // OUTILS PRIVÉS
    // ================================================================

    /** Remplit l'objet Lieu avec les données du formulaire. */
    private function construireDepuisPost(Lieu $lieu, array $post): Lieu
    {
        $lieu->setNom($post['nom'] ?? '');
        $lieu->setVille($post['ville'] ?? '');
        $lieu->setAdresse($post['adresse'] ?? '');
        $lieu->setDescription($post['description'] ?? null);
        $lieu->setRampeAcces(isset($post['rampe_acces']));
        $lieu->setAscenseur(isset($post['ascenseur']));
        $lieu->setToilettesAdaptees(isset($post['toilettes_adaptees']));
        $lieu->setParkingPmr(isset($post['parking_pmr']));

        return $lieu;
    }

    /**
     * Validation côté serveur (PHP) du formulaire lieu.
     * @return array tableau [champ => message] (vide si tout est valide)
     */
    private function valider(array $post): array
    {
        $erreurs = [];
        $nom     = trim($post['nom'] ?? '');
        $ville   = trim($post['ville'] ?? '');
        $adresse = trim($post['adresse'] ?? '');
        $desc    = trim($post['description'] ?? '');

        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 150) {
            $erreurs['nom'] = 'Le nom du lieu est obligatoire (2 à 150 caractères).';
        } elseif (!preg_match('/\p{L}/u', $nom)) {
            $erreurs['nom'] = 'Le nom du lieu doit contenir des lettres.';
        }

        if ($ville === '') {
            $erreurs['ville'] = 'La ville est obligatoire.';
        } elseif (mb_strlen($ville) > 60) {
            $erreurs['ville'] = 'La ville est trop longue (60 caractères maximum).';
        }

        if (mb_strlen($adresse) < 5 || mb_strlen($adresse) > 255) {
            $erreurs['adresse'] = 'L\'adresse est obligatoire (5 à 255 caractères).';
        }

        if (mb_strlen($desc) > 2000) {
            $erreurs['description'] = 'La description est trop longue (2000 caractères maximum).';
        }

        return $erreurs;
    }
}
