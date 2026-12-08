<?php
/**
 * VIVORA – AvisRepository
 * Accès à la base de données pour la table `avis`.
 * PDO + requêtes préparées. Aucune logique de présentation ici.
 */

require_once __DIR__ . '/../config/database.php';

class AvisRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    // ── READ ────────────────────────────────────────────────

    /**
     * Avis visibles d'un événement, avec le prénom/nom de l'auteur.
     * Utilisé sur la page détail événement (front).
     * @return array[]
     */
    public function findVisiblesByEvenement(int $evenementId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.id, a.note, a.commentaire, a.created_at, a.updated_at,
                    u.prenom, u.nom, u.id AS utilisateur_id
               FROM avis a
               INNER JOIN utilisateur u ON u.id = a.utilisateur_id
              WHERE a.evenement_id = :ev AND a.statut = \'visible\'
              ORDER BY a.created_at DESC'
        );
        $stmt->execute([':ev' => $evenementId]);
        return $stmt->fetchAll();
    }

    /**
     * Tous les avis d'un événement (admin : visibles + masqués).
     * @return array[]
     */
    public function findAllByEvenement(int $evenementId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, u.prenom, u.nom
               FROM avis a
               INNER JOIN utilisateur u ON u.id = a.utilisateur_id
              WHERE a.evenement_id = :ev
              ORDER BY a.created_at DESC'
        );
        $stmt->execute([':ev' => $evenementId]);
        return $stmt->fetchAll();
    }

    /**
     * Tous les avis de l'utilisateur connecté (page "Mes avis").
     * @return array[]
     */
    public function findByUtilisateur(int $utilisateurId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.id, a.note, a.commentaire, a.statut,
                    a.created_at, a.updated_at,
                    e.id AS evenement_id, e.titre AS evenement_titre,
                    e.date_evenement
               FROM avis a
               INNER JOIN evenement e ON e.id = a.evenement_id
              WHERE a.utilisateur_id = :uid
              ORDER BY a.created_at DESC'
        );
        $stmt->execute([':uid' => $utilisateurId]);
        return $stmt->fetchAll();
    }

    /**
     * Avis d'un utilisateur pour un événement précis (unicité).
     */
    public function findByUtilisateurEtEvenement(int $utilisateurId, int $evenementId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM avis
              WHERE utilisateur_id = :uid AND evenement_id = :ev
              LIMIT 1'
        );
        $stmt->execute([':uid' => $utilisateurId, ':ev' => $evenementId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Un avis par son id (vérification de propriété possible côté contrôleur).
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM avis WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Note moyenne (arrondie à 1 décimale) et nombre d'avis visibles d'un événement.
     * @return array ['moyenne' => float, 'total' => int]
     */
    public function statistiquesEvenement(int $evenementId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ROUND(AVG(note), 1) AS moyenne, COUNT(*) AS total
               FROM avis
              WHERE evenement_id = :ev AND statut = \'visible\''
        );
        $stmt->execute([':ev' => $evenementId]);
        $row = $stmt->fetch();
        return [
            'moyenne' => (float) ($row['moyenne'] ?? 0),
            'total'   => (int)   ($row['total']   ?? 0),
        ];
    }

    // ── ADMIN : liste filtrée ───────────────────────────────

    /**
     * Tous les avis avec filtres (admin).
     * @param array $filtres  ['evenement_id', 'note', 'statut']
     * @return array[]
     */
    public function findAllAdmin(array $filtres = []): array
    {
        $where  = '1 = 1';
        $params = [];

        if (!empty($filtres['evenement_id'])) {
            $where .= ' AND a.evenement_id = :ev';
            $params[':ev'] = (int) $filtres['evenement_id'];
        }
        if (!empty($filtres['note'])) {
            $where .= ' AND a.note = :note';
            $params[':note'] = (int) $filtres['note'];
        }
        if (isset($filtres['statut']) && $filtres['statut'] !== '') {
            $where .= ' AND a.statut = :statut';
            $params[':statut'] = $filtres['statut'];
        }

        $stmt = $this->pdo->prepare(
            'SELECT a.id, a.note, a.commentaire, a.statut,
                    a.created_at, a.updated_at,
                    u.prenom, u.nom, u.email,
                    e.id AS evenement_id, e.titre AS evenement_titre,
                    e.date_evenement
               FROM avis a
               INNER JOIN utilisateur u ON u.id = a.utilisateur_id
               INNER JOIN evenement   e ON e.id = a.evenement_id
              WHERE ' . $where . '
              ORDER BY a.created_at DESC'
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ── CREATE ──────────────────────────────────────────────

    /**
     * Insère un nouvel avis. Retourne l'id inséré.
     */
    public function create(int $evenementId, int $utilisateurId, int $note, string $commentaire): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO avis (evenement_id, utilisateur_id, note, commentaire, statut)
             VALUES (:ev, :uid, :note, :comment, \'visible\')'
        );
        $stmt->execute([
            ':ev'      => $evenementId,
            ':uid'     => $utilisateurId,
            ':note'    => $note,
            ':comment' => $commentaire,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    // ── UPDATE ──────────────────────────────────────────────

    /**
     * Modifie note et commentaire d'un avis existant (utilisateur).
     */
    public function update(int $id, int $note, string $commentaire): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE avis SET note = :note, commentaire = :comment
              WHERE id = :id'
        );
        return $stmt->execute([
            ':note'    => $note,
            ':comment' => $commentaire,
            ':id'      => $id,
        ]);
    }

    /**
     * Bascule le statut visible ↔ masqué (admin).
     */
    public function toggleStatut(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            "UPDATE avis
                SET statut = IF(statut = 'visible', 'masque', 'visible')
              WHERE id = :id"
        );
        return $stmt->execute([':id' => $id]);
    }

    // ── DELETE ──────────────────────────────────────────────

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM avis WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }
}
