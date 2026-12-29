<?php
/**
 * VIVORA – LieuRepository
 * Accès à la base de données pour l'entité Lieu (PDO + requêtes préparées).
 * Toutes les requêtes SQL concernant la table `lieu` sont ici (architecture MVC).
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Lieu.php';

class LieuRepository
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    // ── READ ────────────────────────────────────────────────

    /**
     * Retourne les lieux, éventuellement filtrés.
     * Filtres acceptés : ville, rampe_acces, ascenseur, toilettes_adaptees, parking_pmr
     * (règle métier : filtrer les lieux par critères d'accessibilité).
     *
     * @return Lieu[]
     */
    public function findAll(array $filtres = []): array
    {
        $sql    = 'SELECT * FROM lieu WHERE 1 = 1';
        $params = [];

        if (!empty($filtres['ville'])) {
            $sql .= ' AND ville = :ville';
            $params[':ville'] = $filtres['ville'];
        }
        // Les noms de colonnes viennent d'une liste blanche (jamais de l'utilisateur)
        foreach (['rampe_acces', 'ascenseur', 'toilettes_adaptees', 'parking_pmr'] as $critere) {
            if (!empty($filtres[$critere])) {
                $sql .= " AND $critere = 1";
            }
        }
        $sql .= ' ORDER BY nom ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(function (array $row) { return new Lieu($row); }, $stmt->fetchAll());
    }

    public function findById(int $id): ?Lieu
    {
        $stmt = $this->pdo->prepare('SELECT * FROM lieu WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? new Lieu($row) : null;
    }

    /** Liste des villes qui ont au moins un lieu (pour le filtre front). */
    public function findVilles(): array
    {
        return $this->pdo->query('SELECT DISTINCT ville FROM lieu ORDER BY ville')
                         ->fetchAll(PDO::FETCH_COLUMN);
    }

    // ── CREATE ──────────────────────────────────────────────

    /** Insère un lieu et retourne son id. */
    public function create(Lieu $lieu): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO lieu (nom, ville, adresse, description, rampe_acces, ascenseur,
                               toilettes_adaptees, parking_pmr, image)
             VALUES (:nom, :ville, :adresse, :description, :rampe, :ascenseur,
                     :toilettes, :parking, :image)'
        );
        $stmt->execute($this->params($lieu));

        return (int) $this->pdo->lastInsertId();
    }

    // ── UPDATE ──────────────────────────────────────────────

    public function update(Lieu $lieu): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE lieu
                SET nom = :nom, ville = :ville, adresse = :adresse, description = :description,
                    rampe_acces = :rampe, ascenseur = :ascenseur,
                    toilettes_adaptees = :toilettes, parking_pmr = :parking, image = :image
              WHERE id = :id'
        );
        $params       = $this->params($lieu);
        $params[':id'] = $lieu->getId();

        return $stmt->execute($params);
    }

    // ── DELETE ──────────────────────────────────────────────

    /** Supprime un lieu (ses événements et inscriptions partent en cascade, cf. SQL). */
    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM lieu WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    // ── Règles métiers / statistiques ───────────────────────

    /**
     * Règle métier : un lieu ne peut pas être supprimé s'il a des événements
     * À VENIR avec des inscriptions (on ne supprime pas les participants à leur insu).
     */
    public function aInscriptionsAVenir(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*)
               FROM inscription_evenement i
               INNER JOIN evenement e ON e.id = i.evenement_id
              WHERE e.lieu_id = :id AND e.date_evenement >= :today'
        );
        $stmt->execute([':id' => $id, ':today' => date('Y-m-d')]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM lieu')->fetchColumn();
    }

    /** Nombre de lieux ayant les 4 critères d'accessibilité. */
    public function countTotalementAccessibles(): int
    {
        return (int) $this->pdo->query(
            'SELECT COUNT(*) FROM lieu
              WHERE rampe_acces = 1 AND ascenseur = 1 AND toilettes_adaptees = 1 AND parking_pmr = 1'
        )->fetchColumn();
    }

    // ── Outil interne ───────────────────────────────────────
    private function params(Lieu $lieu): array
    {
        return [
            ':nom'         => $lieu->getNom(),
            ':ville'       => $lieu->getVille(),
            ':adresse'     => $lieu->getAdresse(),
            ':description' => $lieu->getDescription(),
            ':rampe'       => (int) $lieu->hasRampeAcces(),
            ':ascenseur'   => (int) $lieu->hasAscenseur(),
            ':toilettes'   => (int) $lieu->hasToilettesAdaptees(),
            ':parking'     => (int) $lieu->hasParkingPmr(),
            ':image'       => $lieu->getImage(),
        ];
    }
}
