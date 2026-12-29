<?php
/**
 * VIVORA – Modèle Lieu (entité + accès aux données)
 * Représente un lieu accessible (salle, parc, centre culturel, etc.).
 * Les méthodes statiques contiennent les requêtes PDO préparées :
 * ainsi, aucune requête SQL ne figure dans les vues ni les contrôleurs (MVC strict).
 *
 * Usage : $lieu = Lieu::trouverParId(3);
 *         $lieux = Lieu::trouverTous(['rampe_acces' => true]);
 */

require_once __DIR__ . '/Database.php';

class Lieu
{
    // ── Attributs privés ────────────────────────────────────
    private $id;
    private $nom;
    private $ville;
    private $adresse;
    private $description;
    private $rampeAcces;        // Rampe d'accès présente
    private $ascenseur;         // Ascenseur présent
    private $toilettesAdaptees; // Toilettes adaptées PMR
    private $parkingPmr;        // Parking réservé PMR
    private $image;             // Nom du fichier image

    // ── Constructeur (hydratation depuis un tableau PDO) ────
    public function __construct(array $donnees = [])
    {
        $this->id                = isset($donnees['id']) ? (int) $donnees['id'] : null;
        $this->nom               = $donnees['nom']                ?? '';
        $this->ville             = $donnees['ville']              ?? '';
        $this->adresse           = $donnees['adresse']            ?? '';
        $this->description       = $donnees['description']        ?? null;
        $this->rampeAcces        = (bool) ($donnees['rampe_acces']        ?? false);
        $this->ascenseur         = (bool) ($donnees['ascenseur']          ?? false);
        $this->toilettesAdaptees = (bool) ($donnees['toilettes_adaptees'] ?? false);
        $this->parkingPmr        = (bool) ($donnees['parking_pmr']        ?? false);
        $this->image             = $donnees['image'] ?? null;
    }

    // ════════════════════════════════════════════════════════════
    // GETTERS / SETTERS
    // ════════════════════════════════════════════════════════════
    public function getId(): ?int                { return $this->id; }
    public function getNom(): string             { return $this->nom; }
    public function getVille(): string           { return $this->ville; }
    public function getAdresse(): string        { return $this->adresse; }
    public function getDescription(): ?string    { return $this->description; }
    public function hasRampeAcces(): bool        { return $this->rampeAcces; }
    public function hasAscenseur(): bool         { return $this->ascenseur; }
    public function hasToilettesAdaptees(): bool { return $this->toilettesAdaptees; }
    public function hasParkingPmr(): bool        { return $this->parkingPmr; }
    public function getImage(): ?string          { return $this->image; }

    public function setId(?int $id): void                  { $this->id = $id; }
    public function setNom(string $nom): void              { $this->nom = $nom; }
    public function setVille(string $ville): void           { $this->ville = $ville; }
    public function setAdresse(string $adresse): void       { $this->adresse = $adresse; }
    public function setDescription(?string $desc): void     { $this->description = $desc; }
    public function setRampeAcces(bool $val): void          { $this->rampeAcces = $val; }
    public function setAscenseur(bool $val): void           { $this->ascenseur = $val; }
    public function setToilettesAdaptees(bool $val): void   { $this->toilettesAdaptees = $val; }
    public function setParkingPmr(bool $val): void          { $this->parkingPmr = $val; }
    public function setImage(?string $image): void           { $this->image = $image; }

    // ── Méthodes utilitaires d'accessibilité ─────────────────
    /** Nombre de critères d'accessibilité satisfaits (0 à 4). */
    public function getNombreCriteres(): int
    {
        return (int) $this->rampeAcces
             + (int) $this->ascenseur
             + (int) $this->toilettesAdaptees
             + (int) $this->parkingPmr;
    }

    /** Le lieu est-il 100 % accessible (4 critères sur 4) ? */
    public function estTotalementAccessible(): bool
    {
        return $this->getNombreCriteres() === 4;
    }

    // ════════════════════════════════════════════════════════════
    // ACCÈS AUX DONNÉES (requêtes PDO préparées)
    // ════════════════════════════════════════════════════════════

    /**
     * Retourne tous les lieux, avec filtres optionnels.
     * Règle métier : filtrer les lieux par critères d'accessibilité
     * et/ou par ville (utilisée par le Front Office).
     *
     * @param array $criteres ['ville' => string, 'rampe_acces' => bool, ...]
     * @return Lieu[] Liste d'objets Lieu
     */
    public static function trouverTous(array $criteres = []): array
    {
        $pdo  = Database::getInstance()->getConnection();
        $sql  = 'SELECT * FROM lieu WHERE 1 = 1';
        $params = [];

        // Filtre par ville (exact)
        if (!empty($criteres['ville'])) {
            $sql .= ' AND ville = :ville';
            $params[':ville'] = $criteres['ville'];
        }
        // Filtres par critères d'accessibilité (booléens)
        foreach (['rampe_acces', 'ascenseur', 'toilettes_adaptees', 'parking_pmr'] as $critere) {
            if (!empty($criteres[$critere])) {
                $sql .= " AND $critere = 1";
            }
        }
        $sql .= ' ORDER BY nom ASC';

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $lieux = [];
            while ($ligne = $stmt->fetch()) {
                $lieux[] = new Lieu($ligne);
            }
            return $lieux;
        } catch (PDOException $e) {
            error_log('Lieu::trouverTous – ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retourne un lieu par son identifiant (ou null).
     */
    public static function trouverParId(int $id): ?Lieu
    {
        $pdo = Database::getInstance()->getConnection();
        try {
            $stmt = $pdo->prepare('SELECT * FROM lieu WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $ligne = $stmt->fetch();
            return $ligne ? new Lieu($ligne) : null;
        } catch (PDOException $e) {
            error_log('Lieu::trouverParId – ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Vérifie qu'un lieu existe (utilisé pour valider les formulaires d'événement).
     */
    public static function existe(int $id): bool
    {
        $pdo = Database::getInstance()->getConnection();
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM lieu WHERE id = :id');
            $stmt->execute([':id' => $id]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log('Lieu::existe – ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Enregistre le lieu en base (INSERT si nouveau, UPDATE sinon).
     * Retourne true en cas de succès, false sinon.
     */
    public function enregistrer(): bool
    {
        $pdo = Database::getInstance()->getConnection();

        // Tableau des données communes (placeholders nommés)
        $donnees = [
            ':nom'                => $this->nom,
            ':ville'              => $this->ville,
            ':adresse'            => $this->adresse,
            ':description'         => $this->description,
            ':rampe_acces'         => (int) $this->rampeAcces,
            ':ascenseur'          => (int) $this->ascenseur,
            ':toilettes_adaptees' => (int) $this->toilettesAdaptees,
            ':parking_pmr'        => (int) $this->parkingPmr,
            ':image'              => $this->image,
        ];

        try {
            if ($this->id === null) {
                // ── INSERT (création) ──
                $sql = 'INSERT INTO lieu
                            (nom, ville, adresse, description,
                             rampe_acces, ascenseur, toilettes_adaptees, parking_pmr, image)
                        VALUES
                            (:nom, :ville, :adresse, :description,
                             :rampe_acces, :ascenseur, :toilettes_adaptees, :parking_pmr, :image)';
                $stmt = $pdo->prepare($sql);
                $ok   = $stmt->execute($donnees);
                if ($ok) {
                    $this->id = (int) $pdo->lastInsertId();
                }
                return $ok;
            }

            // ── UPDATE (modification) ──
            $donnees[':id'] = $this->id;
            $sql = 'UPDATE lieu SET
                        nom = :nom, ville = :ville, adresse = :adresse, description = :description,
                        rampe_acces = :rampe_acces, ascenseur = :ascenseur,
                        toilettes_adaptees = :toilettes_adaptees, parking_pmr = :parking_pmr,
                        image = :image
                    WHERE id = :id';
            return $pdo->prepare($sql)->execute($donnees);
        } catch (PDOException $e) {
            error_log('Lieu::enregistrer – ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime le lieu de la base.
     * RÈGLE MÉTIER : un lieu qui a des événements ne peut PAS être supprimé
     * (il faut d'abord supprimer ou déplacer ses événements).
     * Retourne true si supprimé, false en cas d'erreur ou d'événements liés.
     */
    public function supprimer(): bool
    {
        $pdo = Database::getInstance()->getConnection();

        if ($this->id === null) {
            return false;
        }

        // Vérification de la règle métier : événements liés au lieu ?
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM evenement WHERE lieu_id = :id');
            $stmt->execute([':id' => $this->id]);
            if ((int) $stmt->fetchColumn() > 0) {
                return false; // Suppression refusée : des événements y sont liés
            }

            $stmt = $pdo->prepare('DELETE FROM lieu WHERE id = :id');
            return $stmt->execute([':id' => $this->id]);
        } catch (PDOException $e) {
            error_log('Lieu::supprimer – ' . $e->getMessage());
            return false;
        }
    }
}
