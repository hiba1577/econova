<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Categorie.php';

class CategorieController
{
    // Icônes autorisées pour une catégorie (liste blanche)
    const ICONES = [
        'bi-person-arms-up' => 'Corps et mouvement',
        'bi-heart-pulse' => 'Santé et cœur',
        'bi-bicycle' => 'Sport',
        'bi-palette' => 'Art et créativité',
        'bi-music-note-beamed' => 'Musique',
        'bi-tree' => 'Nature et plein air',
        'bi-activity' => 'Activité générale'
    ];

    // Catégories avec le nombre d'activités de chacune (jointure externe)
    public function readCategorie()
    {
        $db = config::getConnexion();
        try {
            $liste = $db->query('SELECT c.*, COUNT(a.id) AS nb_activites
                                 FROM categorie_activite c
                                 LEFT JOIN activite a ON a.categorie_id = c.id
                                 GROUP BY c.id
                                 ORDER BY c.nom');
            return $liste->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function getCategorieById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT c.*, (SELECT COUNT(*) FROM activite a WHERE a.categorie_id = c.id) AS nb_activites
                                   FROM categorie_activite c WHERE c.id = :id');
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Create(Categorie $categorie)
    {
        $sql = 'INSERT INTO categorie_activite (nom, description, icone) VALUES (:nom, :description, :icone)';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'nom' => $categorie->getNom(),
                'description' => $categorie->getDescription(),
                'icone' => $categorie->getIcone()
            ]);
            return $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Update(Categorie $categorie, $id)
    {
        $sql = 'UPDATE categorie_activite SET nom = :nom, description = :description, icone = :icone WHERE id = :id';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $id,
                'nom' => $categorie->getNom(),
                'description' => $categorie->getDescription(),
                'icone' => $categorie->getIcone()
            ]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // Règle métier : une catégorie qui contient encore des activités ne peut pas être supprimée
    public function peutSupprimer($id)
    {
        $categorie = $this->getCategorieById($id);
        return $categorie && (int) $categorie['nb_activites'] === 0;
    }

    public function Delete($id)
    {
        if (!$this->peutSupprimer($id)) {
            return false;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare('DELETE FROM categorie_activite WHERE id = :id');
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function compterCategories()
    {
        $db = config::getConnexion();
        try {
            return $db->query('SELECT COUNT(*) FROM categorie_activite')->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function valider($donnees, $idIgnore = 0)
    {
        $erreurs = [];
        $nom = trim($donnees['nom'] ?? '');
        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 60) {
            $erreurs['nom'] = 'Le nom doit contenir de 3 à 60 caractères.';
        } else {
            // Règle métier : le nom d'une catégorie est unique
            $db = config::getConnexion();
            $query = $db->prepare('SELECT id FROM categorie_activite WHERE LOWER(nom) = LOWER(:nom) AND id <> :id');
            $query->execute(['nom' => $nom, 'id' => (int) $idIgnore]);
            if ($query->fetch()) {
                $erreurs['nom'] = 'Une catégorie porte déjà ce nom.';
            }
        }
        $description = trim($donnees['description'] ?? '');
        if (mb_strlen($description) < 10 || mb_strlen($description) > 300) {
            $erreurs['description'] = 'La description doit contenir de 10 à 300 caractères.';
        }
        if (!isset(self::ICONES[$donnees['icone'] ?? ''])) {
            $erreurs['icone'] = 'Veuillez choisir une icône valide.';
        }
        return $erreurs;
    }
}
