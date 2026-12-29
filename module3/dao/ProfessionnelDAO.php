<?php

class ProfessionnelDAO
{
    private PDO $db;
    public function __construct() { $this->db = Database::getConnection(); }

    
    public function search(array $f = [], bool $onlyValid = false): array
    {
        $sql = 'SELECT p.*, COUNT(r.id) AS nb_rdv
                FROM professionnel p
                LEFT JOIN rendez_vous r ON r.professionnel_id = p.id';
        $where = []; $params = [];
        if ($onlyValid)                  { $where[] = "p.statut = 'valide'"; }
        if (!empty($f['statut']))        { $where[] = 'p.statut = :statut';         $params['statut'] = $f['statut']; }
        if (!empty($f['specialite']))    { $where[] = 'p.specialite = :specialite'; $params['specialite'] = $f['specialite']; }
        if (!empty($f['ville']))         { $where[] = 'p.ville = :ville';           $params['ville'] = $f['ville']; }
        if (!empty($f['accessible']))    { $where[] = 'p.cabinet_accessible = 1'; }
        if (!empty($f['q'])) {
            $where[] = '(p.nom LIKE :q1 OR p.prenom LIKE :q2 OR p.specialite LIKE :q3)';
            $like = '%' . $f['q'] . '%';
            $params['q1'] = $params['q2'] = $params['q3'] = $like;
        }
        if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
        $sql .= ' GROUP BY p.id ORDER BY p.nom, p.prenom';
        $st = $this->db->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    }

    public function find(int $id): ?Professionnel
    {
        $st = $this->db->prepare('SELECT * FROM professionnel WHERE id = :id');
        $st->execute(['id' => $id]);
        $row = $st->fetch();
        return $row ? Professionnel::fromArray($row) : null;
    }

    public function create(Professionnel $p): int
    {
        $st = $this->db->prepare(
            'INSERT INTO professionnel (nom, prenom, specialite, email, telephone, ville, adresse, tarif, cabinet_accessible, statut)
             VALUES (:nom, :prenom, :specialite, :email, :telephone, :ville, :adresse, :tarif, :cabinet_accessible, :statut)'
        );
        $d = $p->toArray(); unset($d['id']);
        $st->execute($d);
        $id = (int) $this->db->lastInsertId();
        $p->setId($id);
        return $id;
    }

    public function update(Professionnel $p): bool
    {
        $st = $this->db->prepare(
            'UPDATE professionnel SET nom=:nom, prenom=:prenom, specialite=:specialite, email=:email,
             telephone=:telephone, ville=:ville, adresse=:adresse, tarif=:tarif,
             cabinet_accessible=:cabinet_accessible, statut=:statut WHERE id=:id'
        );
        return $st->execute($p->toArray());
    }

    public function updateStatut(int $id, string $statut): bool
    {
        $st = $this->db->prepare('UPDATE professionnel SET statut = :s WHERE id = :id');
        return $st->execute(['s' => $statut, 'id' => $id]);
    }

    public function delete(int $id): bool
    {
        $st = $this->db->prepare('DELETE FROM professionnel WHERE id = :id');
        return $st->execute(['id' => $id]);
    }

    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM professionnel WHERE email = :e AND id <> :id');
        $st->execute(['e' => $email, 'id' => $excludeId ?? 0]);
        return (int) $st->fetchColumn() > 0;
    }

    
    public function countRdvActifsAVenir(int $id): int
    {
        $st = $this->db->prepare(
            "SELECT COUNT(*) FROM rendez_vous
             WHERE professionnel_id = :id AND statut IN ('en_attente','confirme') AND date_rdv >= NOW()"
        );
        $st->execute(['id' => $id]);
        return (int) $st->fetchColumn();
    }

    public function countRdvTotal(int $id): int
    {
        $st = $this->db->prepare('SELECT COUNT(*) FROM rendez_vous WHERE professionnel_id = :id');
        $st->execute(['id' => $id]);
        return (int) $st->fetchColumn();
    }

    public function villes(): array
    {
        return $this->db->query("SELECT DISTINCT ville FROM professionnel WHERE statut='valide' ORDER BY ville")->fetchAll(PDO::FETCH_COLUMN);
    }

    public function countParStatut(): array
    {
        return $this->db->query('SELECT statut, COUNT(*) AS n FROM professionnel GROUP BY statut')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}
