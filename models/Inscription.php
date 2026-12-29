<?php
/**
 * VIVORA – Modèle Inscription (entité + accès aux données)
 * Représente l'inscription d'une personne à un événement
 * (table inscription_evenement).
 *
 * Règles métier :
 *   • un même e-mail ne peut s'inscrire qu'une fois par événement
 *     (contrainte SQL UNIQUE(evenement_id, email))
 *   • le contrôleur vérifie les places restantes avant l'INSERT
 *
 * Usage : $participants = Inscription::trouverParEvenement(3);
 *         $nb = Inscription::compterParEvenement(3);
 */

require_once __DIR__ . '/Database.php';

class Inscription
{
    // ── Attributs privés ────────────────────────────────────
    private $id;
    private $evenementId;   // FK → evenement.id
    private $prenom;
    private $nom;
    private $email;
    private $telephone;
    private $besoinAccessibilite;
    private $dateInscription; // TIMESTAMP SQL

    // ── Constructeur (hydratation) ─────────────────────────
    public function __construct(array $donnees = [])
    {
        $this->id                  = isset($donnees['id']) ? (int) $donnees['id'] : null;
        $this->evenementId         = isset($donnees['evenement_id']) ? (int) $donnees['evenement_id'] : 0;
        $this->prenom              = $donnees['prenom'] ?? '';
        $this->nom                 = $donnees['nom'] ?? '';
        $this->email               = $donnees['email'] ?? '';
        $this->telephone           = $donnees['telephone'] ?? null;
        $this->besoinAccessibilite = $donnees['besoin_accessibilite'] ?? null;
        $this->dateInscription     = $donnees['date_inscription'] ?? ($donnees['created_at'] ?? null);
    }

    // ── Getters / Setters ───────────────────────────────────
    public function getId(): ?int                { return $this->id; }
    public function getEvenementId(): int        { return $this->evenementId; }
    public function getPrenom(): string          { return $this->prenom; }
    public function getNom(): string             { return $this->nom; }
    public function getEmail(): string          { return $this->email; }
    public function getTelephone(): ?string      { return $this->telephone; }
    public function getBesoinAccessibilite(): ?string { return $this->besoinAccessibilite; }
    public function getDateInscription(): ?string { return $this->dateInscription; }

    public function setId(?int $id): void                    { $this->id = $id; }
    public function setEvenementId(int $id): void            { $this->evenementId = $id; }
    public function setPrenom(string $prenom): void          { $this->prenom = htmlspecialchars(strip_tags($prenom)); }
    public function setNom(string $nom): void                { $this->nom = htmlspecialchars(strip_tags($nom)); }
    public function setEmail(string $email): void            { $this->email = filter_var($email, FILTER_SANITIZE_EMAIL); }
    public function setTelephone(?string $tel): void        { $this->telephone = $tel; }
    public function setBesoinAccessibilite(?string $b): void { $this->besoinAccessibilite = $b; }

    /** Nom complet "Prénom Nom". */
    public function getNomComplet(): string
    {
        return trim($this->prenom . ' ' . $this->nom);
    }

    /** Date d'inscription au format d/m/Y à H:i. */
    public function getDateFormatee(): string
    {
        if (empty($this->dateInscription)) {
            return '—';
        }
        return date('d/m/Y à H:i', strtotime($this->dateInscription));
    }

    /** L'inscription mentionne-t-elle un besoin d'accessibilité ? */
    public function aUnBesoinSpecifique(): bool
    {
        return !empty(trim((string) $this->besoinAccessibilite));
    }

    // ════════════════════════════════════════════════════════════
    // ACCÈS AUX DONNÉES (requêtes PDO préparées)
    // ════════════════════════════════════════════════════════════

    /**
     * Retourne les inscriptions d'un événement, ordonnées par date.
     * Recherche optionnelle (partie avancée) sur nom, prénom, e-mail
     * ou besoin d'accessibilité.
     *
     * @return array Tableaux associatifs (les vues attendent ce format)
     */
    public static function trouverParEvenement(int $evenementId, string $recherche = ''): array
    {
        $pdo  = Database::getInstance()->getConnection();
        $sql  = 'SELECT * FROM inscription_evenement WHERE evenement_id = :id';
        $params = [':id' => $evenementId];

        if ($recherche !== '') {
            $sql .= ' AND (prenom LIKE :q OR nom LIKE :q OR email LIKE :q '
                  . ' OR telephone LIKE :q OR besoin_accessibilite LIKE :q)';
            $params[':q'] = '%' . $recherche . '%';
        }

        $sql .= ' ORDER BY date_inscription ASC';

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log('Inscription::trouverParEvenement – ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Retourne une inscription par son identifiant (ou null).
     */
    public static function trouverParId(int $id): ?Inscription
    {
        $pdo = Database::getInstance()->getConnection();
        try {
            $stmt = $pdo->prepare('SELECT * FROM inscription_evenement WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $ligne = $stmt->fetch();
            return $ligne ? new Inscription($ligne) : null;
        } catch (PDOException $e) {
            error_log('Inscription::trouverParId – ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Nombre d'inscrits à un événement.
     */
    public static function compterParEvenement(int $evenementId): int
    {
        $pdo = Database::getInstance()->getConnection();
        try {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM inscription_evenement WHERE evenement_id = :id');
            $stmt->execute([':id' => $evenementId]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('Inscription::compterParEvenement – ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Nombre total d'inscriptions (tous événements confondus).
     */
    public static function compterToutes(): int
    {
        $pdo = Database::getInstance()->getConnection();
        try {
            return (int) $pdo->query('SELECT COUNT(*) FROM inscription_evenement')->fetchColumn();
        } catch (PDOException $e) {
            error_log('Inscription::compterToutes – ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Un e-mail est-il déjà inscrit à cet événement ?
     * (Pré-check applicatif, la contrainte SQL UNIQUE fait la sécurité.)
     */
    public static function emailDejaInscrit(int $evenementId, string $email): bool
    {
        $pdo = Database::getInstance()->getConnection();
        try {
            $stmt = $pdo->prepare(
                'SELECT COUNT(*) FROM inscription_evenement
                 WHERE evenement_id = :id AND email = :email'
            );
            $stmt->execute([':id' => $evenementId, ':email' => $email]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log('Inscription::emailDejaInscrit – ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Enregistre l'inscription (INSERT).
     * Retourne true, ou false si l'e-mail est déjà inscrit (doublon)
     * ou en cas d'erreur SQL.
     */
    public function enregistrer(): bool
    {
        $pdo = Database::getInstance()->getConnection();

        if (self::emailDejaInscrit($this->evenementId, $this->email)) {
            return false; // Doublon détecté côté applicatif
        }

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO inscription_evenement
                    (evenement_id, prenom, nom, email, telephone, besoin_accessibilite)
                 VALUES
                    (:evenement_id, :prenom, :nom, :email, :telephone, :besoin)'
            );
            $ok = $stmt->execute([
                ':evenement_id' => $this->evenementId,
                ':prenom'       => $this->prenom,
                ':nom'          => $this->nom,
                ':email'        => $this->email,
                ':telephone'    => $this->telephone,
                ':besoin'       => $this->besoinAccessibilite,
            ]);
            if ($ok) {
                $this->id = (int) $pdo->lastInsertId();
            }
            return $ok;
        } catch (PDOException $e) {
            // 23000 = violation de contrainte d'unicité (doublon concurrent)
            if ($e->getCode() === '23000') {
                return false;
            }
            error_log('Inscription::enregistrer – ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime une inscription par son identifiant (back office).
     */
    public static function supprimerParId(int $id): bool
    {
        $pdo = Database::getInstance()->getConnection();
        try {
            $stmt = $pdo->prepare('DELETE FROM inscription_evenement WHERE id = :id');
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log('Inscription::supprimerParId – ' . $e->getMessage());
            return false;
        }
    }

    /**
     * PARTIE AVANCÉE – Récapitulatif des inscriptions par événement.
     * Retourne pour chaque événement : titre, lieu, date, capacité,
     * nombre d'inscrits, places restantes et taux de remplissage.
     *
     * @return array Tableaux associatifs triés par date d'événement.
     */
    public static function recapitulatifParEvenement(): array
    {
        $pdo = Database::getInstance()->getConnection();
        $sql = 'SELECT e.id, e.titre, e.date_evenement, e.heure, e.capacite_max,
                       l.nom AS nom_lieu, l.ville,
                       COUNT(i.id) AS nb_inscrits
                FROM evenement e
                INNER JOIN lieu l ON l.id = e.lieu_id
                LEFT JOIN inscription_evenement i ON i.evenement_id = e.id
                GROUP BY e.id, e.titre, e.date_evenement, e.heure, e.capacite_max, l.nom, l.ville
                ORDER BY e.date_evenement DESC';

        try {
            $stmt = $pdo->query($sql);
            $lignes = $stmt->fetchAll();

            // Enrichissement : places restantes + taux de remplissage
            foreach ($lignes as &$ligne) {
                $ligne['nb_inscrits']     = (int) $ligne['nb_inscrits'];
                $ligne['capacite_max']    = (int) $ligne['capacite_max'];
                $ligne['places_restantes'] = max(0, $ligne['capacite_max'] - $ligne['nb_inscrits']);
                $ligne['taux_remplissage'] = $ligne['capacite_max'] > 0
                    ? round($ligne['nb_inscrits'] * 100 / $ligne['capacite_max'])
                    : 0;
                $ligne['complet'] = $ligne['places_restantes'] === 0;
            }
            return $lignes;
        } catch (PDOException $e) {
            error_log('Inscription::recapitulatifParEvenement – ' . $e->getMessage());
            return [];
        }
    }

    /**
     * PARTIE AVANCÉE – Dernières inscriptions (tous événements),
     * avec le titre de l'événement pour l'affichage.
     */
    public static function dernieres(int $limite = 5): array
    {
        $pdo = Database::getInstance()->getConnection();
        $sql = 'SELECT i.*, e.titre AS titre_evenement
                FROM inscription_evenement i
                INNER JOIN evenement e ON e.id = i.evenement_id
                ORDER BY i.date_inscription DESC
                LIMIT :limite';

        try {
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':limite', max(1, min(50, $limite)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log('Inscription::dernieres – ' . $e->getMessage());
            return [];
        }
    }
}
