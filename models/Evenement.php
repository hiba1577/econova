<?php
/**
 * VIVORA – Modèle Evenement
 * Représente un événement organisé dans un lieu accessible.
 * Relation N–1 avec Lieu via l'attribut $lieuId.
 * Entité + accès aux données (requêtes PDO préparées, pattern Lieu).
 */

require_once __DIR__ . '/Database.php';

class Evenement
{
    // ── Attributs privés ────────────────────────────────────
    private $id;
    private $lieuId;           // Clé étrangère vers lieu.id
    private $titre;
    private $description;
    private $dateEvenement;    // Format : YYYY-MM-DD
    private $heure;            // Format : HH:MM:SS
    private $nbPlaces;
    private $image;            // Nom du fichier image
    private $nbInscrits = 0;   // Nombre d'inscrits (calculé par sous-requête)

    // Attribut de jointure (non stocké en base, rempli par requête JOIN)
    private $nomLieu = null;   // Nom du lieu, pour affichage dans les vues

    // ── Constructeur ────────────────────────────────────────
    /**
     * Crée un objet Evenement à partir des données passées en tableau.
     * Accepte aussi les colonnes issues d'une jointure (ex. nom_lieu).
     *
     * @param array $donnees Tableau associatif des données de l'événement
     */
    public function __construct(array $donnees = [])
    {
        $this->id             = isset($donnees['id'])      ? (int) $donnees['id']       : null;
        $this->lieuId         = isset($donnees['lieu_id']) ? (int) $donnees['lieu_id']  : 0;
        $this->titre          = $donnees['titre']          ?? '';
        $this->description    = $donnees['description']    ?? null;
        $this->dateEvenement  = $donnees['date_evenement'] ?? '';
        $this->heure          = $donnees['heure']          ?? '00:00:00';
        // La colonne s'appelle capacite_max en base ; le formulaire
        // utilise nb_places : on accepte les deux clés.
        $this->nbPlaces = isset($donnees['nb_places'])
            ? (int) $donnees['nb_places']
            : (int) ($donnees['capacite_max'] ?? 0);
        $this->image          = $donnees['image']          ?? null;
        $this->nomLieu        = $donnees['nom_lieu']       ?? null; // Rempli par JOIN
    }

    // ── Getters ─────────────────────────────────────────────
    public function getId(): ?int             { return $this->id; }
    public function getLieuId(): int          { return $this->lieuId; }
    public function getTitre(): string        { return $this->titre; }
    public function getDescription(): ?string { return $this->description; }
    public function getDateEvenement(): string { return $this->dateEvenement; }
    public function getHeure(): string        { return $this->heure; }
    public function getNbPlaces(): int        { return $this->nbPlaces; }
    public function getNbInscrits(): int      { return $this->nbInscrits; }
    public function getImage(): ?string       { return $this->image; }
    public function getNomLieu(): ?string     { return $this->nomLieu; }

    // ── Setters ─────────────────────────────────────────────
    public function setId(?int $id): void               { $this->id = $id; }
    public function setLieuId(int $lieuId): void        { $this->lieuId = $lieuId; }
    public function setTitre(string $titre): void       { $this->titre = htmlspecialchars(strip_tags($titre)); }
    public function setDescription(?string $desc): void { $this->description = $desc; }
    public function setDateEvenement(string $date): void { $this->dateEvenement = $date; }
    public function setHeure(string $heure): void       { $this->heure = $heure; }
    public function setNbPlaces(int $nb): void          { $this->nbPlaces = max(0, $nb); }
    public function setNbInscrits(int $nb): void       { $this->nbInscrits = max(0, $nb); }

    /**
     * PARTIE AVANCÉE – Places réellement restantes
     * (capacité − inscriptions enregistrées).
     */
    public function getPlacesRestantes(): int
    {
        return max(0, $this->nbPlaces - $this->nbInscrits);
    }

    /**
     * PARTIE AVANCÉE – L'événement est-il complet ?
     */
    public function estComplet(): bool
    {
        return $this->getPlacesRestantes() <= 0;
    }

    /**
     * PARTIE AVANCÉE – Taux de remplissage en pourcentage.
     */
    public function getTauxRemplissage(): int
    {
        if ($this->nbPlaces <= 0) {
            return 0;
        }
        return (int) round($this->nbInscrits * 100 / $this->nbPlaces);
    }
    public function setImage(?string $image): void      { $this->image = $image; }
    public function setNomLieu(?string $nom): void      { $this->nomLieu = $nom; }

    // ── Méthodes utilitaires ────────────────────────────────
    /**
     * Retourne la date formatée en français (ex. : "15 janvier 2027").
     */
    public function getDateFormatee(): string
    {
        if (empty($this->dateEvenement)) {
            return '';
        }
        $timestamp = strtotime($this->dateEvenement);
        // Noms des mois en français
        $mois = [
            1  => 'janvier', 2  => 'février',  3  => 'mars',
            4  => 'avril',   5  => 'mai',       6  => 'juin',
            7  => 'juillet', 8  => 'août',      9  => 'septembre',
            10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
        ];
        return date('j', $timestamp) . ' ' . $mois[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    }

    /**
     * Indique si l'événement est à venir (date >= aujourd'hui).
     */
    public function estAVenir(): bool
    {
        return strtotime($this->dateEvenement) >= strtotime(date('Y-m-d'));
    }

    /**
     * Retourne l'heure au format HH:MM (sans les secondes).
     */
    public function getHeureCourte(): string
    {
        return substr($this->heure, 0, 5);
    }

    // ════════════════════════════════════════════════════════════
    // ACCÈS AUX DONNÉES (requêtes PDO préparées)
    // Suivant le même pattern que Lieu : aucune requête SQL
    // dans les vues ni les contrôleurs (MVC strict).
    // ════════════════════════════════════════════════════════════

    /**
     * Retourne les événements (avec nom du lieu via jointure et
     * nombre d'inscrits via sous-requête).
     *
     * @param array $criteres ['a_venir' => bool, 'lieu_id' => int]
     * @return Evenement[]
     */
    public static function trouverTous(array $criteres = []): array
    {
        $pdo = Database::getInstance()->getConnection();
        $sql = 'SELECT e.*, l.nom AS nom_lieu,
                       (SELECT COUNT(*) FROM inscription_evenement i
                         WHERE i.evenement_id = e.id) AS nb_inscrits
                FROM evenement e
                INNER JOIN lieu l ON l.id = e.lieu_id
                WHERE 1 = 1';
        $params = [];

        if (!empty($criteres['a_venir'])) {
            $sql .= ' AND e.date_evenement >= :aujourdhui';
            $params[':aujourdhui'] = date('Y-m-d');
        }
        if (!empty($criteres['lieu_id'])) {
            $sql .= ' AND e.lieu_id = :lieu_id';
            $params[':lieu_id'] = (int) $criteres['lieu_id'];
        }
        if (!empty($criteres['recherche'])) {
            $sql .= ' AND (e.titre LIKE :q OR l.nom LIKE :q OR l.ville LIKE :q)';
            $params[':q'] = '%' . $criteres['recherche'] . '%';
        }

        $sql .= ' ORDER BY e.date_evenement ASC, e.heure ASC';

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $evenements = [];
            while ($ligne = $stmt->fetch()) {
                $evenements[] = new Evenement($ligne);
            }
            return $evenements;
        } catch (PDOException $e) {
            error_log('Evenement::trouverTous – ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retourne un événement par son identifiant (ou null).
     */
    public static function trouverParId(int $id): ?Evenement
    {
        $pdo = Database::getInstance()->getConnection();
        try {
            $stmt = $pdo->prepare(
                'SELECT e.*, l.nom AS nom_lieu,
                        (SELECT COUNT(*) FROM inscription_evenement i
                          WHERE i.evenement_id = e.id) AS nb_inscrits
                 FROM evenement e
                 INNER JOIN lieu l ON l.id = e.lieu_id
                 WHERE e.id = :id'
            );
            $stmt->execute([':id' => $id]);
            $ligne = $stmt->fetch();
            return $ligne ? new Evenement($ligne) : null;
        } catch (PDOException $e) {
            error_log('Evenement::trouverParId – ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Compte les événements (total ou à venir).
     */
    public static function compter(bool $aVenirSeulement = false): int
    {
        $pdo = Database::getInstance()->getConnection();
        $sql = $aVenirSeulement
            ? 'SELECT COUNT(*) FROM evenement WHERE date_evenement >= :d'
            : 'SELECT COUNT(*) FROM evenement';
        try {
            $stmt = $pdo->prepare($sql);
            if ($aVenirSeulement) {
                $stmt->execute([':d' => date('Y-m-d')]);
            } else {
                $stmt->execute();
            }
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Evenement::compter – ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Enregistre l'événement (INSERT si nouveau, UPDATE sinon).
     */
    public function enregistrer(): bool
    {
        $pdo = Database::getInstance()->getConnection();

        $donnees = [
            ':lieu_id'     => $this->lieuId,
            ':titre'       => $this->titre,
            ':description' => $this->description,
            ':date'        => $this->dateEvenement,
            ':heure'       => $this->heure,
            ':capacite'    => $this->nbPlaces,
            ':image'       => $this->image,
        ];

        try {
            if ($this->id === null) {
                $sql = 'INSERT INTO evenement
                            (lieu_id, titre, description, date_evenement, heure, capacite_max, image)
                        VALUES
                            (:lieu_id, :titre, :description, :date, :heure, :capacite, :image)';
                $stmt = $pdo->prepare($sql);
                $ok   = $stmt->execute($donnees);
                if ($ok) {
                    $this->id = (int) $pdo->lastInsertId();
                }
                return $ok;
            }

            $donnees[':id'] = $this->id;
            $sql = 'UPDATE evenement SET
                        lieu_id = :lieu_id, titre = :titre, description = :description,
                        date_evenement = :date, heure = :heure, capacite_max = :capacite, image = :image
                    WHERE id = :id';
            return $pdo->prepare($sql)->execute($donnees);
        } catch (PDOException $e) {
            error_log('Evenement::enregistrer – ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime l'événement. Les inscriptions liées sont supprimées
     * automatiquement (ON DELETE CASCADE en base).
     */
    public function supprimer(): bool
    {
        $pdo = Database::getInstance()->getConnection();
        if ($this->id === null) {
            return false;
        }
        try {
            $stmt = $pdo->prepare('DELETE FROM evenement WHERE id = :id');
            return $stmt->execute([':id' => $this->id]);
        } catch (PDOException $e) {
            error_log('Evenement::supprimer – ' . $e->getMessage());
            return false;
        }
    }
}
