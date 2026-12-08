<?php
/**
 * VIVORA – EvenementRepository
 * Accès à la base de données pour Evenement et ses inscriptions (PDO + requêtes préparées).
 * La jointure evenement ⟶ lieu (INNER JOIN sur lieu_id) donne le nom du lieu.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Evenement.php';

class EvenementRepository
{
    // Résultat des tentatives d'inscription
    public const INSCRIT        = 'ok';
    public const COMPLET        = 'complet';
    public const DEJA_INSCRIT   = 'doublon';
    public const EVENEMENT_PASSE = 'passe';
    public const INTROUVABLE    = 'introuvable';

    private PDO $pdo;

    // Requête de base : événement + nom du lieu (JOIN) + nombre d'inscrits
    private const SELECT_BASE =
        'SELECT e.*, l.nom AS nom_lieu,
                (SELECT COUNT(*) FROM inscription_evenement i WHERE i.evenement_id = e.id) AS nb_inscrits
           FROM evenement e
           INNER JOIN lieu l ON l.id = e.lieu_id';

    public function __construct()
    {
        $this->pdo = Database::getInstance()->getConnection();
    }

    // ── READ ────────────────────────────────────────────────

    /**
     * Tous les événements avec le nom du lieu (JOIN).
     * @param bool $aVenirSeulement true = uniquement date >= aujourd'hui
     * @return Evenement[]
     */
    public function findAll(bool $aVenirSeulement = false): array
    {
        $sql    = self::SELECT_BASE;
        $params = [];
        if ($aVenirSeulement) {
            $sql .= ' WHERE e.date_evenement >= :today';
            $params[':today'] = date('Y-m-d');
        }
        $sql .= ' ORDER BY e.date_evenement ASC, e.heure ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(fn(array $r) => new Evenement($r), $stmt->fetchAll());
    }

    /** Événements d'un lieu (fiche du lieu). @return Evenement[] */
    public function findByLieu(int $lieuId, bool $aVenirSeulement = true): array
    {
        $sql    = self::SELECT_BASE . ' WHERE e.lieu_id = :lieu';
        $params = [':lieu' => $lieuId];
        if ($aVenirSeulement) {
            $sql .= ' AND e.date_evenement >= :today';
            $params[':today'] = date('Y-m-d');
        }
        $sql .= ' ORDER BY e.date_evenement ASC, e.heure ASC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map(fn(array $r) => new Evenement($r), $stmt->fetchAll());
    }

    public function findById(int $id): ?Evenement
    {
        $stmt = $this->pdo->prepare(self::SELECT_BASE . ' WHERE e.id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? new Evenement($row) : null;
    }

    // ── CREATE / UPDATE / DELETE ────────────────────────────

    public function create(Evenement $ev): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO evenement (lieu_id, titre, description, date_evenement, heure, capacite_max, image)
             VALUES (:lieu, :titre, :description, :date, :heure, :capacite, :image)'
        );
        $stmt->execute($this->params($ev));

        return (int) $this->pdo->lastInsertId();
    }

    public function update(Evenement $ev): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE evenement
                SET lieu_id = :lieu, titre = :titre, description = :description,
                    date_evenement = :date, heure = :heure, capacite_max = :capacite, image = :image
              WHERE id = :id'
        );
        $params        = $this->params($ev);
        $params[':id'] = $ev->getId();

        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM evenement WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    // ── Règles métiers ──────────────────────────────────────

    /**
     * Règle : un lieu ne peut pas accueillir deux événements au même jour et à la même heure.
     * @param int $exclureId id de l'événement en cours de modification (0 si création)
     */
    public function existeConflit(int $lieuId, string $date, string $heure, int $exclureId = 0): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM evenement
              WHERE lieu_id = :lieu AND date_evenement = :date AND heure = :heure AND id <> :id'
        );
        $stmt->execute([':lieu' => $lieuId, ':date' => $date, ':heure' => $heure, ':id' => $exclureId]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function countInscrits(int $evenementId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM inscription_evenement WHERE evenement_id = :id');
        $stmt->execute([':id' => $evenementId]);

        return (int) $stmt->fetchColumn();
    }

    // ── Inscriptions ────────────────────────────────────────

    /**
     * Inscrit une personne à un événement en appliquant les règles métiers :
     *   1. l'événement doit exister et ne pas être passé,
     *   2. il doit rester des places (capacité max),
     *   3. un même email ne peut pas s'inscrire deux fois.
     * Transaction + verrou (FOR UPDATE) pour éviter de dépasser la capacité
     * si deux personnes s'inscrivent en même temps.
     *
     * @return string une des constantes de résultat (INSCRIT, COMPLET, ...)
     */
    public function inscrire(int $evenementId, array $d): string
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'SELECT date_evenement, capacite_max FROM evenement WHERE id = :id FOR UPDATE'
            );
            $stmt->execute([':id' => $evenementId]);
            $ev = $stmt->fetch();

            if (!$ev) {
                $this->pdo->rollBack();
                return self::INTROUVABLE;
            }
            if ($ev['date_evenement'] < date('Y-m-d')) {
                $this->pdo->rollBack();
                return self::EVENEMENT_PASSE;
            }
            if ($this->countInscrits($evenementId) >= (int) $ev['capacite_max']) {
                $this->pdo->rollBack();
                return self::COMPLET;
            }
            if ($this->emailDejaInscrit($evenementId, $d['email'])) {
                $this->pdo->rollBack();
                return self::DEJA_INSCRIT;
            }

            $ins = $this->pdo->prepare(
                'INSERT INTO inscription_evenement
                    (evenement_id, prenom, nom, email, telephone, besoin_accessibilite)
                 VALUES (:ev, :prenom, :nom, :email, :tel, :besoin)'
            );
            $ins->execute([
                ':ev'     => $evenementId,
                ':prenom' => $d['prenom'],
                ':nom'    => $d['nom'],
                ':email'  => $d['email'],
                ':tel'    => $d['telephone'] !== '' ? $d['telephone'] : null,
                ':besoin' => $d['besoin_accessibilite'] !== '' ? $d['besoin_accessibilite'] : null,
            ]);
            $this->pdo->commit();

            return self::INSCRIT;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            // 23000 = violation de la contrainte UNIQUE (evenement_id, email)
            if ($e->getCode() === '23000') {
                return self::DEJA_INSCRIT;
            }
            throw $e;
        }
    }

    public function emailDejaInscrit(int $evenementId, string $email): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM inscription_evenement WHERE evenement_id = :ev AND email = :email'
        );
        $stmt->execute([':ev' => $evenementId, ':email' => $email]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /** Participants d'un événement (Back Office). */
    public function getParticipants(int $evenementId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM inscription_evenement WHERE evenement_id = :id ORDER BY date_inscription ASC'
        );
        $stmt->execute([':id' => $evenementId]);

        return $stmt->fetchAll();
    }

    public function supprimerParticipant(int $inscriptionId, int $evenementId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM inscription_evenement WHERE id = :id AND evenement_id = :ev'
        );
        return $stmt->execute([':id' => $inscriptionId, ':ev' => $evenementId]);
    }

    // ── Statistiques (dashboard) ────────────────────────────

    public function count(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM evenement')->fetchColumn();
    }

    public function countAVenir(): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM evenement WHERE date_evenement >= :today');
        $stmt->execute([':today' => date('Y-m-d')]);

        return (int) $stmt->fetchColumn();
    }

    // ── Statistiques avancées (Task 4) ──────────────────────

    /**
     * Inscriptions par événement : titre, nb_inscrits, capacite_max, taux de remplissage.
     * @return array[]
     */
    public function statsInscriptionsParEvenement(): array
    {
        return $this->pdo->query(
            'SELECT e.titre,
                    e.capacite_max,
                    COUNT(i.id) AS nb_inscrits,
                    ROUND(COUNT(i.id) * 100.0 / NULLIF(e.capacite_max, 0), 1) AS taux
               FROM evenement e
               LEFT JOIN inscription_evenement i ON i.evenement_id = e.id
              GROUP BY e.id, e.titre, e.capacite_max
              ORDER BY nb_inscrits DESC'
        )->fetchAll();
    }

    /**
     * Inscriptions par mois sur les 12 derniers mois.
     * @return array[] [mois => 'YYYY-MM', nb_inscrits => int]
     */
    public function statsInscriptionsParMois(): array
    {
        return $this->pdo->query(
            'SELECT DATE_FORMAT(i.date_inscription, \'%Y-%m\') AS mois,
                    COUNT(*) AS nb_inscrits
               FROM inscription_evenement i
              WHERE i.date_inscription >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
              GROUP BY mois
              ORDER BY mois ASC'
        )->fetchAll();
    }

    /**
     * Top 5 événements les mieux notés (note moyenne, nb avis visibles).
     * @return array[]
     */
    public function statsTop5Notes(): array
    {
        return $this->pdo->query(
            'SELECT e.titre,
                    ROUND(AVG(a.note), 1) AS moyenne,
                    COUNT(a.id)           AS nb_avis
               FROM avis a
               INNER JOIN evenement e ON e.id = a.evenement_id
              WHERE a.statut = \'visible\'
              GROUP BY e.id, e.titre
              HAVING nb_avis > 0
              ORDER BY moyenne DESC, nb_avis DESC
              LIMIT 5'
        )->fetchAll();
    }

    /**
     * Taux de remplissage global (tous événements confondus).
     * @return array ['total_places' => int, 'total_inscrits' => int, 'taux' => float]
     */
    public function statsTauxRemplissageGlobal(): array
    {
        $row = $this->pdo->query(
            'SELECT SUM(e.capacite_max)  AS total_places,
                    COUNT(i.id)          AS total_inscrits
               FROM evenement e
               LEFT JOIN inscription_evenement i ON i.evenement_id = e.id'
        )->fetch();

        $places   = (int) ($row['total_places']   ?? 0);
        $inscrits = (int) ($row['total_inscrits']  ?? 0);

        return [
            'total_places'   => $places,
            'total_inscrits' => $inscrits,
            'taux'           => $places > 0 ? round($inscrits * 100.0 / $places, 1) : 0.0,
        ];
    }

    // ── Outil interne ───────────────────────────────────────
    private function params(Evenement $ev): array
    {
        return [
            ':lieu'        => $ev->getLieuId(),
            ':titre'       => $ev->getTitre(),
            ':description' => $ev->getDescription(),
            ':date'        => $ev->getDateEvenement(),
            ':heure'       => $ev->getHeure(),
            ':capacite'    => $ev->getNbPlaces(),
            ':image'       => $ev->getImage(),
        ];
    }
}
