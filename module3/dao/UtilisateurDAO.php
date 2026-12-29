<?php
class UtilisateurDAO
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, nom, prenom, email, role, statut FROM utilisateur WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        return $statement->fetch() ?: null;
    }

    public function all(): array
    {
        return $this->db->query("SELECT id, nom, prenom, email, role, statut FROM utilisateur WHERE statut = 'actif' ORDER BY nom, prenom")->fetchAll();
    }
}
