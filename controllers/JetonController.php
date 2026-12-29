<?php
require_once __DIR__ . '/../config.php';

// Jetons à usage unique envoyés par e-mail (réinitialisation du mot de passe, vérification de l'e-mail).
// On n'enregistre que le hash SHA-256 du jeton : une fuite de la base ne donne aucun lien utilisable.
class JetonController
{
    const TABLES = ['reinitialisation_mdp', 'verification_email'];

    private function table($table)
    {
        if (!in_array($table, self::TABLES, true)) {
            throw new Exception('Table de jetons inconnue.');
        }
        return $table;
    }

    // Crée un jeton valable $minutes minutes et renvoie le jeton en clair (à mettre dans le lien)
    public function creer($table, $utilisateurId, $minutes)
    {
        $table = $this->table($table);
        $jeton = bin2hex(random_bytes(32));
        $db = config::getConnexion();
        try {
            // Un seul lien valable à la fois : les anciens ne servent plus
            $query = $db->prepare('UPDATE ' . $table . ' SET utilise = 1 WHERE utilisateur_id = :utilisateur_id AND utilise = 0');
            $query->execute(['utilisateur_id' => $utilisateurId]);
            $query = $db->prepare('INSERT INTO ' . $table . ' (utilisateur_id, token_hash, expire_le, utilise)
                                   VALUES (:utilisateur_id, :token_hash, DATE_ADD(NOW(), INTERVAL :minutes MINUTE), 0)');
            $query->bindValue('utilisateur_id', $utilisateurId, PDO::PARAM_INT);
            $query->bindValue('token_hash', hash('sha256', $jeton));
            $query->bindValue('minutes', (int) $minutes, PDO::PARAM_INT);
            $query->execute();
            return $jeton;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // Renvoie la ligne du jeton s'il existe, n'est pas expiré et n'a pas déjà servi, sinon false
    public function trouverValide($table, $jeton)
    {
        $table = $this->table($table);
        if (!is_string($jeton) || !preg_match('/^[a-f0-9]{64}$/', $jeton)) {
            return false;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM ' . $table . ' WHERE token_hash = :token_hash AND utilise = 0 AND expire_le > NOW()');
            $query->execute(['token_hash' => hash('sha256', $jeton)]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function marquerUtilise($table, $id)
    {
        $table = $this->table($table);
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE ' . $table . ' SET utilise = 1 WHERE id = :id');
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }
}
