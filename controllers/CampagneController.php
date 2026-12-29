<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Campagne.php';

class CampagneController
{
    // Montant collecté = somme des dons financiers validés rattachés à la campagne
    const SELECTION = 'SELECT c.*, p.nom AS partenaire_nom, p.type AS partenaire_type,
                COALESCE(SUM(CASE WHEN d.statut = :valide AND d.type_don = :financier THEN d.montant ELSE 0 END), 0) AS montant_collecte,
                COUNT(d.id) AS nombre_dons
                FROM campagne c
                INNER JOIN partenaire p ON p.id = c.partenaire_id
                LEFT JOIN don d ON d.campagne_id = c.id';

    public function readCampagne()
    {
        $sql = self::SELECTION . ' GROUP BY c.id ORDER BY c.date_fin DESC';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['valide' => 'valide', 'financier' => 'financier']);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // Campagnes visibles sur le site : actives, partenaire actif, dans leurs dates
    public function readCampagnesEnCours($urgentesSeulement = false)
    {
        $sql = self::SELECTION . ' WHERE c.statut = :statut AND p.statut = :statut_partenaire
                AND CURDATE() BETWEEN c.date_debut AND c.date_fin';
        if ($urgentesSeulement) {
            $sql .= ' AND c.urgence = 1';
        }
        $sql .= ' GROUP BY c.id ORDER BY c.urgence DESC, c.date_fin';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['valide' => 'valide', 'financier' => 'financier', 'statut' => 'active', 'statut_partenaire' => 'actif']);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function getCampagneById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM campagne WHERE id = :id');
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Create(Campagne $campagne)
    {
        $sql = 'INSERT INTO campagne (partenaire_id, titre, description, objectif_montant, date_debut, date_fin, statut, urgence)
                VALUES (:partenaire_id, :titre, :description, :objectif_montant, :date_debut, :date_fin, :statut, :urgence)';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($this->parametres($campagne));
            return $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Update(Campagne $campagne, $id)
    {
        $sql = 'UPDATE campagne SET partenaire_id = :partenaire_id, titre = :titre, description = :description,
                objectif_montant = :objectif_montant, date_debut = :date_debut, date_fin = :date_fin,
                statut = :statut, urgence = :urgence WHERE id = :id';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(array_merge(['id' => $id], $this->parametres($campagne)));
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Delete($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('DELETE FROM campagne WHERE id = :id');
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    private function parametres(Campagne $campagne)
    {
        return [
            'partenaire_id' => $campagne->getPartenaireId(),
            'titre' => $campagne->getTitre(),
            'description' => $campagne->getDescription(),
            'objectif_montant' => $campagne->getObjectifMontant(),
            'date_debut' => $campagne->getDateDebut(),
            'date_fin' => $campagne->getDateFin(),
            'statut' => $campagne->getStatut(),
            'urgence' => $campagne->getUrgence()
        ];
    }

    public function depuisFormulaire($donnees)
    {
        return new Campagne(
            null,
            (int) $donnees['partenaire_id'],
            trim($donnees['titre']),
            trim($donnees['description']),
            round((float) str_replace(',', '.', $donnees['objectif_montant']), 2),
            $donnees['date_debut'],
            $donnees['date_fin'],
            $donnees['statut'],
            isset($donnees['urgence']) ? 1 : 0
        );
    }

    // Pourcentage de l'objectif atteint (100 au maximum pour la barre)
    public function progression($c)
    {
        if ($c['objectif_montant'] <= 0) {
            return 0;
        }
        return (int) min(100, floor($c['montant_collecte'] * 100 / $c['objectif_montant']));
    }

    public function joursRestants($c)
    {
        $aujourdhui = new DateTime('today');
        $fin = new DateTime($c['date_fin']);
        if ($fin < $aujourdhui) {
            return -1;
        }
        return (int) $aujourdhui->diff($fin)->days;
    }

    private function dateValide($valeur)
    {
        $date = DateTime::createFromFormat('!Y-m-d', $valeur);
        return $date && $date->format('Y-m-d') === $valeur ? $date : false;
    }

    public function valider($donnees, $partenairesValides)
    {
        $erreurs = [];
        if (!in_array((string) ($donnees['partenaire_id'] ?? ''), $partenairesValides, true)) {
            $erreurs['partenaire_id'] = 'Veuillez choisir un partenaire.';
        }
        $titre = trim($donnees['titre'] ?? '');
        if (mb_strlen($titre) < 3 || mb_strlen($titre) > 150) {
            $erreurs['titre'] = 'Le titre doit contenir de 3 à 150 caractères.';
        }
        $description = trim($donnees['description'] ?? '');
        if (mb_strlen($description) < 10 || mb_strlen($description) > 1000) {
            $erreurs['description'] = 'La description doit contenir de 10 à 1000 caractères.';
        }
        $objectif = str_replace(',', '.', trim($donnees['objectif_montant'] ?? ''));
        if (!preg_match('/^[0-9]+(\.[0-9]{1,2})?$/', $objectif) || $objectif < 100 || $objectif > 1000000) {
            $erreurs['objectif_montant'] = 'L\'objectif doit être compris entre 100 et 1 000 000 DT.';
        }
        $debut = $this->dateValide($donnees['date_debut'] ?? '');
        $fin = $this->dateValide($donnees['date_fin'] ?? '');
        if (!$debut) {
            $erreurs['date_debut'] = 'Date de début invalide.';
        }
        if (!$fin) {
            $erreurs['date_fin'] = 'Date de fin invalide.';
        } elseif ($debut && $fin <= $debut) {
            $erreurs['date_fin'] = 'La date de fin doit être après la date de début.';
        }
        if (!in_array($donnees['statut'] ?? '', ['active', 'inactive'], true)) {
            $erreurs['statut'] = 'Statut invalide.';
        }
        return $erreurs;
    }
}
