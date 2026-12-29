<?php

class RendezVousDAO
{
    private PDO $db;
    public function __construct() { $this->db = Database::getConnection(); }

    private const SELECT_JOIN =
        'SELECT r.*, p.nom AS pro_nom, p.prenom AS pro_prenom, p.specialite, p.ville AS pro_ville,
                p.cabinet_accessible, u.nom AS user_nom, u.prenom AS user_prenom
         FROM rendez_vous r
         INNER JOIN professionnel p ON p.id = r.professionnel_id
         INNER JOIN utilisateur u   ON u.id = r.utilisateur_id';

    
    public function findAllJoin(array $f = []): array
    {
        $where = []; $params = [];
        if (!empty($f['statut']))          { $where[] = 'r.statut = :statut';                 $params['statut'] = $f['statut']; }
        if (!empty($f['professionnel_id'])){ $where[] = 'r.professionnel_id = :pid';          $params['pid'] = (int) $f['professionnel_id']; }
        if (!empty($f['utilisateur_id']))  { $where[] = 'r.utilisateur_id = :uid';            $params['uid'] = (int) $f['utilisateur_id']; }
        if (!empty($f['date']))            { $where[] = 'DATE(r.date_rdv) = :d';              $params['d'] = $f['date']; }
        $sql = self::SELECT_JOIN . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY r.date_rdv DESC';
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function findByUserJoin(int $userId): array
    {
        return $this->findAllJoin(['utilisateur_id' => $userId]);
    }

    public function findJoin(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT_JOIN . ' WHERE r.id = :id');
        $st->execute(['id' => $id]);
        return $st->fetch() ?: null;
    }

    public function find(int $id): ?RendezVous
    {
        $st = $this->db->prepare('SELECT * FROM rendez_vous WHERE id = :id');
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ? RendezVous::fromArray($row) : null;
    }

    public function create(RendezVous $r): int
    {
        $st = $this->db->prepare(
            'INSERT INTO rendez_vous (professionnel_id, utilisateur_id, date_rdv, motif, statut)
             VALUES (:pid, :uid, :dt, :motif, :statut)'
        );
        $st->execute([
            'pid' => $r->getProfessionnelId(), 'uid' => $r->getUtilisateurId(),
            'dt' => $r->getDateRdv(), 'motif' => $r->getMotif(), 'statut' => $r->getStatut(),
        ]);
        $id = (int) $this->db->lastInsertId();
        $r->setId($id);
        return $id;
    }

    public function update(RendezVous $r): bool
    {
        $st = $this->db->prepare(
            'UPDATE rendez_vous SET professionnel_id=:pid, utilisateur_id=:uid, date_rdv=:dt, motif=:motif, statut=:statut WHERE id=:id'
        );
        return $st->execute([
            'pid' => $r->getProfessionnelId(), 'uid' => $r->getUtilisateurId(),
            'dt' => $r->getDateRdv(), 'motif' => $r->getMotif(), 'statut' => $r->getStatut(), 'id' => $r->getId(),
        ]);
    }

    public function updateStatut(int $id, string $statut): bool
    {
        $st = $this->db->prepare('UPDATE rendez_vous SET statut = :s WHERE id = :id');
        return $st->execute(['s' => $statut, 'id' => $id]);
    }

    public function delete(int $id): bool
    {
        $st = $this->db->prepare('DELETE FROM rendez_vous WHERE id = :id');
        return $st->execute(['id' => $id]);
    }

    

    
    public function creneauPris(int $proId, string $dateTime, ?int $excludeId = null): bool
    {
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM rendez_vous
             WHERE professionnel_id = :p AND date_rdv = :d AND statut IN ('en_attente','confirme') AND id <> :id"
        );
        $st->execute(['p' => $proId, 'd' => $dateTime, 'id' => $excludeId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }

    
    public function patientOccupe(int $userId, string $dateTime, ?int $excludeId = null): bool
    {
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM rendez_vous
             WHERE utilisateur_id = :u AND date_rdv = :d AND statut IN ('en_attente','confirme') AND id <> :id"
        );
        $st->execute(['u' => $userId, 'd' => $dateTime, 'id' => $excludeId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }

    public function countEnAttentePatientPro(int $userId, int $proId, ?int $excludeId = null): int
    {
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM rendez_vous
             WHERE utilisateur_id = :u AND professionnel_id = :p AND statut = 'en_attente' AND id <> :id"
        );
        $st->execute(['u' => $userId, 'p' => $proId, 'id' => $excludeId ?? 0]);
        return (int) $st->fetchColumn();
    }

    
    public function creneauxOccupes(int $proId, string $debut, string $fin, ?int $excludeId = null): array
    {
        $st = $this->db->prepare(
            "SELECT DATE_FORMAT(date_rdv, '%Y-%m-%d %H:%i') FROM rendez_vous
             WHERE professionnel_id = :p AND statut IN ('en_attente','confirme')
               AND date_rdv BETWEEN :a AND :b AND id <> :id"
        );
        $st->execute(['p' => $proId, 'a' => $debut, 'b' => $fin, 'id' => $excludeId ?? 0]);
        return $st->fetchAll(PDO::FETCH_COLUMN);
    }

    
    public function expirerEnAttentePassees(): int
    {
        return $this->db->exec("UPDATE rendez_vous SET statut = 'expire' WHERE statut = 'en_attente' AND date_rdv < NOW()");
    }

    

    public function countParStatut(): array
    {
        return $this->db->query('SELECT statut, COUNT(*) AS n FROM rendez_vous GROUP BY statut')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function countParSpecialite(): array
    {
        return $this->db->query(
            "SELECT p.specialite, COUNT(r.id) AS n FROM professionnel p
             INNER JOIN rendez_vous r ON r.professionnel_id = p.id
             WHERE r.statut IN ('en_attente','confirme')
             GROUP BY p.specialite ORDER BY n DESC LIMIT 6"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function countSemaine(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM rendez_vous WHERE statut IN ('en_attente','confirme')
             AND date_rdv BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)"
        )->fetchColumn();
    }
}
