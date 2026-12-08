<?php
/**
 * VIVORA – Contrôleur Evenement
 * Front office : liste, détail, inscription.
 * Back office : tableau de bord, CRUD, participants.
 * Validation PHP + règles métiers (date, capacité, doublon d'inscription, conflit de lieu).
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/Lieu.php';
require_once __DIR__ . '/../models/Evenement.php';
require_once __DIR__ . '/../models/LieuRepository.php';
require_once __DIR__ . '/../models/EvenementRepository.php';
require_once __DIR__ . '/../models/ImageUploader.php';

class EvenementController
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

    /** Action : list – événements à venir avec le nom du lieu (JOIN). */
    public function list(): void
    {
        $evenements = $this->evenementRepo->findAll(true);

        require __DIR__ . '/../views/front/evenements/liste.php';
    }

    /** Action : show – détail d'un événement et de son lieu. */
    public function show(): void
    {
        $id        = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $evenement = $this->evenementRepo->findById($id);

        if ($evenement === null) {
            http_response_code(404);
        }

        require __DIR__ . '/../views/front/evenements/detail.php';
    }

    /**
     * Action : inscription – formulaire (GET) puis enregistrement (POST).
     * Règles métiers : événement non passé, places restantes, email unique par événement.
     */
    public function inscription(): void
    {
        $id        = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $evenement = $this->evenementRepo->findById($id);
        $erreurs   = [];
        $succes    = false;

        if ($evenement === null) {
            http_response_code(404);
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $donnees = [
                'prenom'               => trim($_POST['prenom'] ?? ''),
                'nom'                  => trim($_POST['nom'] ?? ''),
                'email'                => mb_strtolower(trim($_POST['email'] ?? '')),
                'telephone'            => trim($_POST['telephone'] ?? ''),
                'besoin_accessibilite' => trim(strip_tags($_POST['besoin_accessibilite'] ?? '')),
            ];
            $erreurs = $this->validerInscription($donnees, !empty($_POST['consentement']));

            if (empty($erreurs)) {
                $resultat = $this->evenementRepo->inscrire($id, $donnees);

                switch ($resultat) {
                    case EvenementRepository::INSCRIT:
                        $succes = true;
                        break;
                    case EvenementRepository::COMPLET:
                        $erreurs['evenement'] = 'Désolé, cet événement est complet.';
                        break;
                    case EvenementRepository::DEJA_INSCRIT:
                        $erreurs['email'] = 'Cette adresse email est déjà inscrite à cet événement.';
                        break;
                    case EvenementRepository::EVENEMENT_PASSE:
                        $erreurs['evenement'] = 'Cet événement est déjà passé : les inscriptions sont closes.';
                        break;
                    default:
                        $erreurs['evenement'] = 'Événement introuvable.';
                }
                // Recharge l'événement pour afficher les places restantes à jour
                $evenement = $this->evenementRepo->findById($id);
            }
        }

        require __DIR__ . '/../views/front/evenements/inscription.php';
    }

    // ================================================================
    // BACK OFFICE
    // ================================================================

    /** Action : adminDashboard – statistiques du module. */
    public function adminDashboard(): void
    {
        $stats = [
            'nb_lieux'           => $this->lieuRepo->count(),
            'nb_evenements'      => $this->evenementRepo->count(),
            'evenements_a_venir' => $this->evenementRepo->countAVenir(),
            'lieux_accessibles'  => $this->lieuRepo->countTotalementAccessibles(),
        ];

        require __DIR__ . '/../views/back/dashboard.php';
    }

    /** Action : adminList – tous les événements (JOIN avec lieu). */
    public function adminList(): void
    {
        $evenements = $this->evenementRepo->findAll(false);

        require __DIR__ . '/../views/back/evenements/liste.php';
    }

    /** Action : adminCreate – formulaire (GET) puis enregistrement (POST). */
    public function adminCreate(): void
    {
        $action    = 'create';
        $erreurs   = [];
        $lieux     = $this->lieuRepo->findAll();
        $evenement = new Evenement();
        $evenement->setNbPlaces(50); // valeur par défaut proposée

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $evenement = $this->construireDepuisPost(new Evenement(), $_POST);
            $erreurs   = $this->valider($_POST, 0, null);

            $erreurImage = null;
            $image = ImageUploader::enregistrer($_FILES['image'] ?? [], 'evenements', $erreurImage);
            if ($erreurImage) {
                $erreurs['image'] = $erreurImage;
            }

            if (empty($erreurs)) {
                $evenement->setImage($image);
                $this->evenementRepo->create($evenement);
                header('Location: index.php?controller=evenement&action=adminList&message=created');
                exit;
            }
        }

        require __DIR__ . '/../views/back/evenements/formulaire.php';
    }

    /** Action : adminEdit – formulaire pré-rempli (GET) puis mise à jour (POST). */
    public function adminEdit(): void
    {
        $id        = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $evenement = $this->evenementRepo->findById($id);

        if ($evenement === null) {
            header('Location: index.php?controller=evenement&action=adminList');
            exit;
        }

        $action  = 'edit';
        $erreurs = [];
        $lieux   = $this->lieuRepo->findAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $imageActuelle = $evenement->getImage();
            $dateOrigine   = $evenement->getDateEvenement();
            $evenement = $this->construireDepuisPost($evenement, $_POST);
            $erreurs   = $this->valider($_POST, $id, $dateOrigine);

            $erreurImage = null;
            $nouvelle = ImageUploader::enregistrer($_FILES['image'] ?? [], 'evenements', $erreurImage);
            if ($erreurImage) {
                $erreurs['image'] = $erreurImage;
            }

            if (empty($erreurs)) {
                $evenement->setImage($nouvelle ?? $imageActuelle);
                $this->evenementRepo->update($evenement);
                header('Location: index.php?controller=evenement&action=adminList&message=updated');
                exit;
            }
            $evenement->setImage($imageActuelle);
        }

        require __DIR__ . '/../views/back/evenements/formulaire.php';
    }

    /** Action : adminDelete – supprime un événement (ses inscriptions partent en cascade). */
    public function adminDelete(): void
    {
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

        if ($this->evenementRepo->findById($id) !== null) {
            $this->evenementRepo->delete($id);
        }

        header('Location: index.php?controller=evenement&action=adminList&message=deleted');
        exit;
    }

    /**
     * Action : adminParticipants – liste des inscrits ; supprime un participant (POST).
     */
    public function adminParticipants(): void
    {
        $id        = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $evenement = $this->evenementRepo->findById($id);

        if ($evenement !== null && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['supprimer_id'])) {
            $this->evenementRepo->supprimerParticipant((int) $_POST['supprimer_id'], $id);
            header('Location: index.php?controller=evenement&action=adminParticipants&id=' . $id . '&message=participant_deleted');
            exit;
        }

        $participants = $evenement ? $this->evenementRepo->getParticipants($id) : [];

        require __DIR__ . '/../views/back/evenements/participants.php';
    }

    // ================================================================
    // BACK OFFICE – TASK 1 : TOUS LES PARTICIPANTS (GLOBAL)
    // ================================================================

    /**
     * Action : adminTousParticipants
     * Tableau global de toutes les inscriptions avec filtres, recherche et pagination.
     * URL : index.php?controller=evenement&action=adminTousParticipants
     */
    public function adminTousParticipants(): void
    {
        $pdo = Database::getInstance()->getConnection();

        // ── Paramètres de filtre / recherche / pagination ────
        $filtreEvenement = isset($_GET['evenement_id']) ? (int) $_GET['evenement_id'] : 0;
        $recherche       = trim($_GET['q'] ?? '');
        $page            = max(1, (int) ($_GET['page'] ?? 1));
        $parPage         = 10;
        $offset          = ($page - 1) * $parPage;

        // ── Construction de la requête dynamique ────────────
        $where  = '1 = 1';
        $params = [];

        if ($filtreEvenement > 0) {
            $where .= ' AND i.evenement_id = :ev_id';
            $params[':ev_id'] = $filtreEvenement;
        }
        if ($recherche !== '') {
            $where .= ' AND (i.nom LIKE :q OR i.prenom LIKE :q OR i.email LIKE :q)';
            $params[':q'] = '%' . $recherche . '%';
        }

        $sqlBase =
            'FROM inscription_evenement i
             INNER JOIN evenement e ON e.id = i.evenement_id
             INNER JOIN lieu l ON l.id = e.lieu_id
             WHERE ' . $where;

        // Total pour la pagination
        $stmtTotal = $pdo->prepare('SELECT COUNT(*) ' . $sqlBase);
        $stmtTotal->execute($params);
        $total = (int) $stmtTotal->fetchColumn();
        $nbPages = max(1, (int) ceil($total / $parPage));

        // Page courante
        $stmtPage = $pdo->prepare(
            'SELECT i.id, i.prenom, i.nom, i.email, i.telephone,
                    i.besoin_accessibilite, i.date_inscription, i.created_at,
                    e.id AS ev_id, e.titre AS ev_titre,
                    e.date_evenement, e.heure,
                    l.nom AS lieu_nom
             ' . $sqlBase . '
             ORDER BY i.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $k => $v) {
            $stmtPage->bindValue($k, $v);
        }
        $stmtPage->bindValue(':limit',  $parPage, PDO::PARAM_INT);
        $stmtPage->bindValue(':offset', $offset,  PDO::PARAM_INT);
        $stmtPage->execute();
        $inscriptions = $stmtPage->fetchAll();

        // Liste des événements pour le filtre
        $evenements = $this->evenementRepo->findAll(false);

        $titreOnglet = 'Tous les participants';
        $pageActive  = 'tous-participants';
        $menuActif   = 'lieux-evenements';

        require __DIR__ . '/../views/back/evenements/tous_participants.php';
    }

    /**
     * Action : adminExportCsv
     * Export CSV UTF-8 BOM de toutes les inscriptions (respecte les filtres actifs).
     * URL : index.php?controller=evenement&action=adminExportCsv
     */
    public function adminExportCsv(): void
    {
        $pdo = Database::getInstance()->getConnection();

        $filtreEvenement = isset($_GET['evenement_id']) ? (int) $_GET['evenement_id'] : 0;
        $recherche       = trim($_GET['q'] ?? '');

        $where  = '1 = 1';
        $params = [];

        if ($filtreEvenement > 0) {
            $where .= ' AND i.evenement_id = :ev_id';
            $params[':ev_id'] = $filtreEvenement;
        }
        if ($recherche !== '') {
            $where .= ' AND (i.nom LIKE :q OR i.prenom LIKE :q OR i.email LIKE :q)';
            $params[':q'] = '%' . $recherche . '%';
        }

        $stmt = $pdo->prepare(
            'SELECT i.prenom, i.nom, i.email, i.telephone,
                    i.besoin_accessibilite,
                    e.titre AS evenement,
                    e.date_evenement, e.heure,
                    i.date_inscription
             FROM inscription_evenement i
             INNER JOIN evenement e ON e.id = i.evenement_id
             INNER JOIN lieu l ON l.id = e.lieu_id
             WHERE ' . $where . '
             ORDER BY e.date_evenement ASC, i.nom ASC'
        );
        $stmt->execute($params);
        $lignes = $stmt->fetchAll();

        // En-têtes HTTP pour le téléchargement
        $filename = 'participants_vivora_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, no-store, must-revalidate');

        $out = fopen('php://output', 'w');

        // BOM UTF-8 pour Excel
        fputs($out, "\xEF\xBB\xBF");

        // En-tête du CSV
        fputcsv($out, [
            'Prénom', 'Nom', 'E-mail', 'Téléphone',
            'Besoin d\'accessibilité',
            'Événement', 'Date événement', 'Heure',
            'Date d\'inscription',
        ], ';');

        foreach ($lignes as $l) {
            fputcsv($out, [
                $l['prenom'],
                $l['nom'],
                $l['email'],
                $l['telephone'] ?? '',
                $l['besoin_accessibilite'] ?? '',
                $l['evenement'],
                $l['date_evenement'],
                substr($l['heure'], 0, 5),
                $l['date_inscription'] ?? '',
            ], ';');
        }

        fclose($out);
        exit;
    }

    // ── Fin Task 1 ───────────────────────────────────────────────────

    // ================================================================
    // BACK OFFICE – TASK 4 : STATISTIQUES CHART.JS
    // ================================================================

    /**
     * Action : adminStatistiques
     * Page de statistiques avancées avec graphiques Chart.js.
     * URL : index.php?controller=evenement&action=adminStatistiques
     */
    public function adminStatistiques(): void
    {
        // Inscriptions par événement
        $statsParEvenement = $this->evenementRepo->statsInscriptionsParEvenement();

        // Inscriptions par mois (12 derniers mois)
        $statsParMois = $this->evenementRepo->statsInscriptionsParMois();

        // Top 5 événements les mieux notés
        $statsTop5 = $this->evenementRepo->statsTop5Notes();

        // Taux de remplissage global
        $statsTaux = $this->evenementRepo->statsTauxRemplissageGlobal();

        // Statistiques de base du dashboard
        $stats = [
            'nb_lieux'           => $this->lieuRepo->count(),
            'nb_evenements'      => $this->evenementRepo->count(),
            'evenements_a_venir' => $this->evenementRepo->countAVenir(),
            'lieux_accessibles'  => $this->lieuRepo->countTotalementAccessibles(),
        ];

        $titreOnglet = 'Statistiques';
        $pageActive  = 'statistiques';
        $menuActif   = 'lieux-evenements';

        require __DIR__ . '/../views/back/statistiques.php';
    }

    /** Remplit l'objet Evenement avec les données du formulaire. */
    private function construireDepuisPost(Evenement $ev, array $post): Evenement
    {
        $ev->setLieuId((int) ($post['lieu_id'] ?? 0));
        $ev->setTitre($post['titre'] ?? '');
        $ev->setDescription($post['description'] ?? null);
        $ev->setDateEvenement(trim($post['date_evenement'] ?? ''));
        $heure = trim($post['heure'] ?? '');
        $ev->setHeure(strlen($heure) === 5 ? $heure . ':00' : $heure);
        $ev->setNbPlaces((int) ($post['nb_places'] ?? 0));

        return $ev;
    }

    /**
     * Validation côté serveur (PHP) + règles métiers du formulaire événement.
     * @param int         $id          id de l'événement (0 si création)
     * @param string|null $dateOrigine date enregistrée avant modification (null si création)
     */
    private function valider(array $post, int $id, ?string $dateOrigine): array
    {
        $erreurs = [];
        $titre   = trim($post['titre'] ?? '');
        $lieuId  = (int) ($post['lieu_id'] ?? 0);
        $date    = trim($post['date_evenement'] ?? '');
        $heure   = trim($post['heure'] ?? '');
        $nb      = $post['nb_places'] ?? '';
        $desc    = trim($post['description'] ?? '');

        // Titre
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 200) {
            $erreurs['titre'] = 'Le titre est obligatoire (3 à 200 caractères).';
        }

        // Lieu : doit exister (clé étrangère)
        if ($lieuId <= 0 || $this->lieuRepo->findById($lieuId) === null) {
            $erreurs['lieu_id'] = 'Veuillez choisir un lieu valide.';
        }

        // Date : format valide + règle « pas dans le passé »
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $erreurs['date_evenement'] = 'La date est invalide (format attendu : AAAA-MM-JJ).';
        } elseif ($date < date('Y-m-d') && $date !== $dateOrigine) {
            // En modification, on tolère la date d'origine (événement déjà passé que l'on corrige)
            $erreurs['date_evenement'] = 'La date de l\'événement ne peut pas être dans le passé.';
        }

        // Heure
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $heure)) {
            $erreurs['heure'] = 'L\'heure est invalide (format HH:MM).';
        }

        // Capacité : entier entre 1 et 10000
        if (filter_var($nb, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]) === false) {
            $erreurs['nb_places'] = 'La capacité doit être un nombre entier entre 1 et 10 000.';
        } elseif ($id > 0) {
            // Règle : on ne peut pas descendre sous le nombre d'inscrits actuel
            $inscrits = $this->evenementRepo->countInscrits($id);
            if ((int) $nb < $inscrits) {
                $erreurs['nb_places'] = "La capacité ne peut pas être inférieure au nombre d'inscrits actuel ($inscrits).";
            }
        }

        if (mb_strlen($desc) > 3000) {
            $erreurs['description'] = 'La description est trop longue (3000 caractères maximum).';
        }

        // Règle : un lieu ne peut pas accueillir deux événements au même moment
        if (!isset($erreurs['lieu_id']) && !isset($erreurs['date_evenement']) && !isset($erreurs['heure'])) {
            $heureSql = strlen($heure) === 5 ? $heure . ':00' : $heure;
            if ($this->evenementRepo->existeConflit($lieuId, $date, $heureSql, $id)) {
                $erreurs['conflit'] = 'Ce lieu accueille déjà un événement à cette date et à cette heure.';
            }
        }

        return $erreurs;
    }

    /** Validation côté serveur du formulaire d'inscription. */
    private function validerInscription(array $d, bool $consentement): array
    {
        $erreurs = [];
        $regexNom = '/^[\p{L}][\p{L}\s\'’-]*$/u';

        if (mb_strlen($d['prenom']) < 2 || mb_strlen($d['prenom']) > 100 || !preg_match($regexNom, $d['prenom'])) {
            $erreurs['prenom'] = 'Le prénom est obligatoire (2 à 100 lettres).';
        }
        if (mb_strlen($d['nom']) < 2 || mb_strlen($d['nom']) > 100 || !preg_match($regexNom, $d['nom'])) {
            $erreurs['nom'] = 'Le nom est obligatoire (2 à 100 lettres).';
        }
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($d['email']) > 150) {
            $erreurs['email'] = 'Veuillez saisir une adresse email valide.';
        }
        if ($d['telephone'] !== '' && !preg_match('/^\+?[0-9 ()-]{8,20}$/', $d['telephone'])) {
            $erreurs['telephone'] = 'Numéro de téléphone invalide (8 à 20 chiffres, ex. : +216 22 111 222).';
        }
        if (mb_strlen($d['besoin_accessibilite']) > 500) {
            $erreurs['besoin_accessibilite'] = 'Le champ besoins d\'accessibilité est trop long (500 caractères maximum).';
        }
        if (!$consentement) {
            $erreurs['consentement'] = 'Vous devez accepter le traitement de vos données pour vous inscrire.';
        }

        return $erreurs;
    }
}
