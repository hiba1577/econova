<?php
/**
 * VIVORA – Contrôleur Evenement
 * Gère toutes les actions liées aux événements : front office et back office.
 * Inclut la partie avancée : participants, recherche, export CSV, statistiques.
 */

// Chargement des dépendances
require_once __DIR__ . '/../models/Database.php';
require_once __DIR__ . '/../models/Lieu.php';
require_once __DIR__ . '/../models/Evenement.php';
require_once __DIR__ . '/../models/Inscription.php';

class EvenementController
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
     * Affiche la liste de tous les événements à venir.
     * URL : index.php?controller=evenement&action=list
     */
    public function list(): void
    {
        $recherche  = trim($_GET['recherche'] ?? '');
        $evenements = Evenement::trouverTous([
            'a_venir'  => true,
            'recherche' => $recherche,
        ]);

        require __DIR__ . '/../views/FrontOffice/lieux-evenements/evenements-liste.php';
    }

    /**
     * Action : show
     * Affiche le détail d'un événement.
     * URL : index.php?controller=evenement&action=show&id=1
     */
    public function show(): void
    {
        $id        = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $evenement = Evenement::trouverParId($id);

        require __DIR__ . '/../views/FrontOffice/lieux-evenements/evenement-detail.php';
    }

    /**
     * Action : inscription
     * Affiche le formulaire d'inscription à un événement.
     * URL : index.php?controller=evenement&action=inscription&id=1
     */
    public function inscription(): void
    {
        $id        = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $evenement = Evenement::trouverParId($id);
        $erreurs   = [];
        $succes    = false;

        // Événement introuvable : la vue affichera un message d'erreur
        if (!$evenement) {
            require __DIR__ . '/../views/FrontOffice/lieux-evenements/evenement-inscription.php';
            return;
        }

        // Traitement du formulaire si soumis
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifierFormulaire();
            $prenom     = trim($_POST['prenom'] ?? '');
            $nom        = trim($_POST['nom'] ?? '');
            $email      = trim($_POST['email'] ?? '');
            $telephone  = trim($_POST['telephone'] ?? '');
            $besoin     = trim($_POST['besoin_accessibilite'] ?? '');
            $consent    = !empty($_POST['consentement']);

            // ── Validation ──
            if (mb_strlen($prenom) < 2) {
                $erreurs['prenom'] = 'Le prénom doit contenir au moins 2 caractères.';
            }
            if (mb_strlen($nom) < 2) {
                $erreurs['nom'] = 'Le nom doit contenir au moins 2 caractères.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $erreurs['email'] = 'Veuillez saisir une adresse e-mail valide.';
            }
            if ($telephone !== '' && !preg_match('/^[0-9+\s\-]{6,20}$/', $telephone)) {
                $erreurs['telephone'] = 'Le téléphone doit contenir 6 à 20 caractères (chiffres, +, - ou espaces).';
            }
            if (mb_strlen($besoin) > 500) {
                $erreurs['besoin_accessibilite'] = 'Le besoin d\'accessibilité ne doit pas dépasser 500 caractères.';
            }
            if (!$consent) {
                $erreurs['consentement'] = 'Vous devez accepter l\'utilisation de vos données pour vous inscrire.';
            }

            // ── Règles métier ──
            if (!$evenement->estAVenir()) {
                $erreurs['evenement'] = 'Cet événement est déjà passé : les inscriptions sont fermées.';
            } elseif ($evenement->estComplet()) {
                $erreurs['evenement'] = 'Cet événement est complet : plus de places disponibles.';
            } elseif (Inscription::emailDejaInscrit($evenement->getId(), $email)) {
                $erreurs['email'] = 'Cette adresse e-mail est déjà inscrite à cet événement.';
            }

            // ── Enregistrement ──
            if (empty($erreurs)) {
                $inscription = new Inscription([
                    'evenement_id'        => $evenement->getId(),
                    'prenom'              => $prenom,
                    'nom'                 => $nom,
                    'email'               => $email,
                    'telephone'           => $telephone !== '' ? $telephone : null,
                    'besoin_accessibilite' => $besoin !== '' ? $besoin : null,
                ]);

                if ($inscription->enregistrer()) {
                    $succes = true;
                    // Rafraîchit le compteur d'inscrits pour l'affichage
                    $evenement->setNbInscrits(Inscription::compterParEvenement($evenement->getId()));
                } else {
                    $erreurs['email'] = 'Cette adresse e-mail est déjà inscrite à cet événement.';
                }
            }
        }

        require __DIR__ . '/../views/FrontOffice/lieux-evenements/evenement-inscription.php';
    }

    // ================================================================
    // BACK OFFICE
    // ================================================================

    /**
     * Action : adminDashboard
     * Affiche le tableau de bord du module (statistiques).
     * URL : index.php?controller=evenement&action=adminDashboard
     */
    public function adminDashboard(): void
    {
        // ── Statistiques de base ──
        $stats = [
            'nb_lieux'           => 0,
            'nb_evenements'      => Evenement::compter(false),
            'evenements_a_venir'  => Evenement::compter(true),
            'lieux_accessibles'  => 0, // Lieux avec les 4 critères cochés
        ];
        foreach (Lieu::trouverTous() as $lieu) {
            $stats['nb_lieux']++;
            if ($lieu->estTotalementAccessible()) {
                $stats['lieux_accessibles']++;
            }
        }

        // ── PARTIE AVANCÉE : statistiques des inscriptions ──
        $stats['nb_inscriptions'] = Inscription::compterToutes();
        $stats['taux_remplissage_moyen'] = 0;
        $stats['nb_besoins_specifiques']  = 0;

        $recap = Inscription::recapitulatifParEvenement();
        if (!empty($recap)) {
            $stats['taux_remplissage_moyen'] = (int) round(
                array_sum(array_column($recap, 'taux_remplissage')) / count($recap)
            );
        }

        // Événement le plus demandé (nombre d'inscrits max)
        $stats['evenement_populaire'] = null;
        if (!empty($recap)) {
            usort($recap, static function ($a, $b) { return $b['nb_inscrits'] <=> $a['nb_inscrits']; });
            if ($recap[0]['nb_inscrits'] > 0) {
                $stats['evenement_populaire'] = $recap[0];
            }
            // Réordonne par date pour l'affichage
            usort($recap, static function ($a, $b) { return $b['date_evenement'] <=> $a['date_evenement']; });
        }

        // Nombre d'inscriptions avec un besoin d'accessibilité déclaré
        try {
            $stmt = $this->pdo->query(
                "SELECT COUNT(*) FROM inscription_evenement
                 WHERE besoin_accessibilite IS NOT NULL AND TRIM(besoin_accessibilite) <> ''"
            );
            $stats['nb_besoins_specifiques'] = (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('adminDashboard – ' . $e->getMessage());
        }

        $dernieresInscriptions = Inscription::dernieres(6);

        require __DIR__ . '/../views/BackOffice/lieux-evenements/dashboard.php';
    }

    /**
     * Action : adminList
     * Tableau de gestion des événements (avec nom du lieu via jointure).
     * URL : index.php?controller=evenement&action=adminList
     */
    public function adminList(): void
    {
        $recherche  = trim($_GET['recherche'] ?? '');
        $evenements = Evenement::trouverTous(['recherche' => $recherche]);

        require __DIR__ . '/../views/BackOffice/lieux-evenements/evenements-liste.php';
    }

    /**
     * Action : adminCreate
     * Formulaire d'ajout d'un événement (GET) / enregistrement (POST).
     * URL : index.php?controller=evenement&action=adminCreate
     */
    public function adminCreate(): void
    {
        $lieux     = Lieu::trouverTous();

        // ── Traitement du formulaire ──
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifierFormulaire();
            $evenement = $this->hydraEvenementDepuisPost(new Evenement());
            $erreurs   = $this->validerEvenement($evenement, true);

            if (empty($erreurs)) {
                $this->gererUploadImage($evenement, 'evenements');
                if ($evenement->enregistrer()) {
                    header('Location: evenements-liste.php?message=created');
                    exit;
                }
            }
            // En cas d'erreurs : réaffiche le formulaire pré-rempli
            $action = 'create';
            require __DIR__ . '/../views/BackOffice/lieux-evenements/evenement-formulaire.php';
            return;
        }

        $evenement = new Evenement();
        $action    = 'create';

        require __DIR__ . '/../views/BackOffice/lieux-evenements/evenement-formulaire.php';
    }

    /**
     * Action : adminEdit
     * Formulaire de modification d'un événement existant.
     * URL : index.php?controller=evenement&action=adminEdit&id=1
     */
    public function adminEdit(): void
    {
        $id        = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['id'] ?? 0);
        $lieux     = Lieu::trouverTous();
        $action    = 'edit';
        $evenement = Evenement::trouverParId($id);

        if (!$evenement) {
            header('Location: evenements-liste.php?message=notfound');
            exit;
        }

        // ── Traitement du formulaire ──
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            verifierFormulaire();
            $evenement = $this->hydraEvenementDepuisPost($evenement);
            $erreurs   = $this->validerEvenement($evenement, false);

            if (empty($erreurs)) {
                $this->gererUploadImage($evenement, 'evenements');
                if ($evenement->enregistrer()) {
                    header('Location: evenements-liste.php?message=updated');
                    exit;
                }
            }
            require __DIR__ . '/../views/BackOffice/lieux-evenements/evenement-formulaire.php';
            return;
        }

        require __DIR__ . '/../views/BackOffice/lieux-evenements/evenement-formulaire.php';
    }

    /**
     * Action : adminDelete
     * Supprime un événement (les inscriptions sont supprimées en cascade).
     * URL : index.php?controller=evenement&action=adminDelete&id=1
     */
    public function adminDelete(): void
    {
        verifierFormulaire(); // suppression uniquement en POST avec jeton CSRF
        $id        = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $evenement = Evenement::trouverParId($id);

        if ($evenement) {
            $evenement->supprimer();
            header('Location: evenements-liste.php?message=deleted');
        } else {
            header('Location: evenements-liste.php?message=notfound');
        }
        exit;
    }

    // ================================================================
    // PARTIE AVANCÉE – PARTICIPANTS
    // ================================================================

    /**
     * Action : adminParticipations
     * Onglet global "Participants" : récapitulatif des inscriptions
     * par événement (combien de personnes, taux de remplissage).
     * URL : index.php?controller=evenement&action=adminParticipations
     */
    public function adminParticipations(): void
    {
        $recap = Inscription::recapitulatifParEvenement();
        $totalInscrits = array_sum(array_column($recap, 'nb_inscrits'));
        $totalCapacite = array_sum(array_column($recap, 'capacite_max'));

        $dernieres = Inscription::dernieres(8);

        require __DIR__ . '/../views/BackOffice/lieux-evenements/evenements-participations.php';
    }

    /**
     * Action : adminParticipants
     * Affiche la liste des participants inscrits à un événement.
     * URL : index.php?controller=evenement&action=adminParticipants&id=1
     */
    public function adminParticipants(): void
    {
        $id        = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $recherche = trim($_GET['recherche'] ?? '');

        $evenement   = Evenement::trouverParId($id);
        $participants = $evenement
            ? Inscription::trouverParEvenement($id, $recherche)
            : [];

        require __DIR__ . '/../views/BackOffice/lieux-evenements/evenement-participants.php';
    }

    /**
     * Action : adminParticipantDelete
     * Supprime la participation d'une personne à un événement.
     * URL : index.php?controller=evenement&action=adminParticipantDelete&id=12&evenement=1
     */
    public function adminParticipantDelete(): void
    {
        verifierFormulaire(); // suppression uniquement en POST avec jeton CSRF
        $id          = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $evenementId = isset($_POST['evenement']) ? (int) $_POST['evenement'] : 0;

        if ($id > 0 && Inscription::supprimerParId($id)) {
            header('Location: evenement-participants.php?id=' . $evenementId . '&message=removed');
        } else {
            header('Location: evenement-participants.php?id=' . $evenementId . '&message=error');
        }
        exit;
    }

    /**
     * Action : adminParticipantsCsv
     * Exporte la liste des participants d'un événement en CSV.
     * URL : index.php?controller=evenement&action=adminParticipantsCsv&id=1
     */
    public function adminParticipantsCsv(): void
    {
        $id        = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $evenement = Evenement::trouverParId($id);

        if (!$evenement) {
            header('Location: evenements-liste.php?message=notfound');
            exit;
        }

        $participants = Inscription::trouverParEvenement($id);

        // En-têtes HTTP pour un téléchargement CSV (UTF-8 + BOM pour Excel)
        $nomFichier = 'participants-' . $id . '-' . date('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
        header('Pragma: no-cache');

        $sortie = fopen('php://output', 'w');
        fwrite($sortie, "\xEF\xBB\xBF"); // BOM UTF-8

        // Ligne d'en-tête
        fputcsv($sortie, ['Événement', 'Prénom', 'Nom', 'E-mail', 'Téléphone', 'Besoin d\'accessibilité', 'Date d\'inscription'], ';');
        foreach ($participants as $p) {
            fputcsv($sortie, [
                $evenement->getTitre(),
                $p['prenom'],
                $p['nom'],
                $p['email'],
                $p['telephone'] ?? '',
                $p['besoin_accessibilite'] ?? '',
                $p['date_inscription'] ?? ($p['created_at'] ?? ''),
            ], ';');
        }
        fclose($sortie);
        exit;
    }

    // ================================================================
    // MÉTHODES PRIVÉES (validation / helpers)
    // ================================================================

    /**
     * Construit l'objet Evenement depuis $_POST.
     */
    private function hydraEvenementDepuisPost(Evenement $evenement): Evenement
    {
        $evenement->setLieuId((int) ($_POST['lieu_id'] ?? 0));
        $evenement->setTitre(trim($_POST['titre'] ?? ''));
        $evenement->setDescription(trim($_POST['description'] ?? '') ?: null);
        $evenement->setDateEvenement(trim($_POST['date_evenement'] ?? ''));
        $evenement->setHeure(trim($_POST['heure'] ?? '00:00') . ':00');
        $evenement->setNbPlaces((int) ($_POST['nb_places'] ?? 0));
        return $evenement;
    }

    /**
     * Valide les règles métier de l'événement.
     *
     * @return array Liste des messages d'erreur (vide si valide)
     */
    private function validerEvenement(Evenement $evenement, bool $estCreation): array
    {
        $erreurs = [];

        if (mb_strlen($evenement->getTitre()) < 3) {
            $erreurs[] = 'Le titre doit contenir au moins 3 caractères.';
        }
        if (!Lieu::existe($evenement->getLieuId())) {
            $erreurs[] = 'Veuillez choisir un lieu existant.';
        }
        if ($evenement->getNbPlaces() < 1) {
            $erreurs[] = 'Le nombre de places doit être supérieur ou égal à 1.';
        }
        if ($evenement->getDateEvenement() === '' || !strtotime($evenement->getDateEvenement())) {
            $erreurs[] = 'La date de l\'événement est invalide.';
        } elseif ($estCreation && strtotime($evenement->getDateEvenement()) < strtotime(date('Y-m-d'))) {
            $erreurs[] = 'La date d\'un nouvel événement ne peut pas être dans le passé.';
        }
        if ($evenement->getHeure() === ':00' || !preg_match('/^\d{2}:\d{2}:\d{2}$/', $evenement->getHeure())) {
            $erreurs[] = 'L\'heure de l\'événement est invalide.';
        }

        return $erreurs;
    }

    /**
     * Gère l'upload facultatif de l'image de l'événement.
     * Conserve l'image existante si aucun fichier n'est envoyé.
     */
    private function gererUploadImage(Evenement $evenement, string $dossier): void
    {
        if (empty($_FILES['image']['name']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            return; // Pas de nouvelle image : on garde l'existante
        }

        $fichier = $_FILES['image'];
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
            $evenement->setImage($nom);
        }
    }
}
