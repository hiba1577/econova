<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Activite.php';

class ActiviteController
{
    const JOURS = [
        'lundi' => 'Lundi', 'mardi' => 'Mardi', 'mercredi' => 'Mercredi', 'jeudi' => 'Jeudi',
        'vendredi' => 'Vendredi', 'samedi' => 'Samedi', 'dimanche' => 'Dimanche'
    ];
    const NIVEAUX = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé'];
    // besoin => [colonne SQL, libellé, icône]
    const BESOINS = [
        'visuel' => ['adapte_visuel', 'Visuel', 'bi-eye'],
        'auditif' => ['adapte_auditif', 'Auditif', 'bi-ear'],
        'moteur' => ['adapte_moteur', 'Moteur', 'bi-person-wheelchair'],
        'cognitif' => ['adapte_cognitif', 'Cognitif', 'bi-lightbulb']
    ];
    // Règles métier sur les horaires
    const HEURE_MIN = '07:00';
    const HEURE_MAX = '21:00';
    const DUREE_MIN = 15;
    const DUREE_MAX = 240;

    // ---------- Lecture (avec jointure sur la catégorie) ----------

    /**
     * Liste des activités avec le nom et l'icône de leur catégorie.
     * Filtres : q, categorie, statut, niveau, besoins[] ; tri par liste blanche.
     */
    public function readActivites($filtres = [], $tri = 'jour')
    {
        $sql = 'SELECT a.*, c.nom AS categorie_nom, c.icone AS categorie_icone
                FROM activite a
                INNER JOIN categorie_activite c ON c.id = a.categorie_id';
        $conditions = [];
        $params = [];

        $q = trim($filtres['q'] ?? '');
        if ($q !== '') {
            // Deux paramètres distincts : PDO natif interdit de réutiliser le même nom
            $conditions[] = '(a.nom LIKE :q_nom OR a.description LIKE :q_description)';
            $params['q_nom'] = '%' . $q . '%';
            $params['q_description'] = '%' . $q . '%';
        }
        if (!empty($filtres['categorie'])) {
            $conditions[] = 'a.categorie_id = :categorie';
            $params['categorie'] = (int) $filtres['categorie'];
        }
        if (!empty($filtres['statut']) && in_array($filtres['statut'], ['active', 'inactive'], true)) {
            $conditions[] = 'a.statut = :statut';
            $params['statut'] = $filtres['statut'];
        }
        if (!empty($filtres['niveau']) && isset(self::NIVEAUX[$filtres['niveau']])) {
            $conditions[] = 'a.niveau = :niveau';
            $params['niveau'] = $filtres['niveau'];
        }
        // Le nom de colonne vient de la constante BESOINS, jamais de la saisie
        foreach ((array) ($filtres['besoins'] ?? []) as $besoin) {
            if (isset(self::BESOINS[$besoin])) {
                $conditions[] = 'a.' . self::BESOINS[$besoin][0] . ' = 1';
            }
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $ordreJour = "FIELD(a.jour, 'lundi','mardi','mercredi','jeudi','vendredi','samedi','dimanche')";
        $tris = [
            'jour' => $ordreJour . ', a.heure',
            'nom' => 'a.nom',
            'categorie' => 'c.nom, ' . $ordreJour . ', a.heure',
            'statut' => 'a.statut, a.nom',
            'recent' => 'a.id DESC'
        ];
        $sql .= ' ORDER BY ' . ($tris[$tri] ?? $tris['jour']);

        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function getActiviteById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT a.*, c.nom AS categorie_nom, c.icone AS categorie_icone
                                   FROM activite a
                                   INNER JOIN categorie_activite c ON c.id = a.categorie_id
                                   WHERE a.id = :id');
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // Activités actives de la même catégorie (suggestions sur la fiche)
    public function readSimilaires($categorieId, $exclureId, $limite = 3)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT a.*, c.nom AS categorie_nom, c.icone AS categorie_icone
                                   FROM activite a
                                   INNER JOIN categorie_activite c ON c.id = a.categorie_id
                                   WHERE a.categorie_id = :categorie AND a.id <> :id AND a.statut = :statut
                                   ORDER BY a.id LIMIT ' . (int) $limite);
            $query->execute(['categorie' => $categorieId, 'id' => $exclureId, 'statut' => 'active']);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // ---------- Écriture ----------

    public function Create(Activite $activite)
    {
        $sql = 'INSERT INTO activite (categorie_id, nom, description, jour, heure, duree_minutes, niveau,
                    adapte_visuel, adapte_auditif, adapte_moteur, adapte_cognitif, statut)
                VALUES (:categorie_id, :nom, :description, :jour, :heure, :duree_minutes, :niveau,
                    :adapte_visuel, :adapte_auditif, :adapte_moteur, :adapte_cognitif, :statut)';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($this->parametres($activite));
            return $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Update(Activite $activite, $id)
    {
        $sql = 'UPDATE activite SET categorie_id = :categorie_id, nom = :nom, description = :description,
                    jour = :jour, heure = :heure, duree_minutes = :duree_minutes, niveau = :niveau,
                    adapte_visuel = :adapte_visuel, adapte_auditif = :adapte_auditif,
                    adapte_moteur = :adapte_moteur, adapte_cognitif = :adapte_cognitif, statut = :statut
                WHERE id = :id';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($this->parametres($activite) + ['id' => $id]);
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
            $query = $db->prepare('DELETE FROM activite WHERE id = :id');
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function changerStatut($id, $statut)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE activite SET statut = :statut WHERE id = :id');
            $query->execute(['statut' => $statut, 'id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    private function parametres(Activite $activite)
    {
        return [
            'categorie_id' => $activite->getCategorieId(),
            'nom' => $activite->getNom(),
            'description' => $activite->getDescription(),
            'jour' => $activite->getJour(),
            'heure' => $activite->getHeure() . ':00',
            'duree_minutes' => $activite->getDureeMinutes(),
            'niveau' => $activite->getNiveau(),
            'adapte_visuel' => $activite->getAdapteVisuel(),
            'adapte_auditif' => $activite->getAdapteAuditif(),
            'adapte_moteur' => $activite->getAdapteMoteur(),
            'adapte_cognitif' => $activite->getAdapteCognitif(),
            'statut' => $activite->getStatut()
        ];
    }

    // ---------- Statistiques ----------

    public function compterActivites($statut = '')
    {
        $db = config::getConnexion();
        try {
            if ($statut !== '') {
                $query = $db->prepare('SELECT COUNT(*) FROM activite WHERE statut = :statut');
                $query->execute(['statut' => $statut]);
                return $query->fetchColumn();
            }
            return $db->query('SELECT COUNT(*) FROM activite')->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    // Nombre d'activités actives adaptées à chaque besoin
    public function compterParBesoin()
    {
        $db = config::getConnexion();
        $resultat = [];
        try {
            foreach (self::BESOINS as $cle => $infos) {
                $resultat[$cle] = $db->query('SELECT COUNT(*) FROM activite WHERE statut = \'active\' AND ' . $infos[0] . ' = 1')->fetchColumn();
            }
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
        return $resultat;
    }

    // Jointure + regroupement : une ligne par catégorie
    public function statistiquesParCategorie()
    {
        $db = config::getConnexion();
        try {
            $liste = $db->query('SELECT c.id, c.nom, c.icone,
                                        COUNT(a.id) AS nb_activites,
                                        COALESCE(SUM(a.statut = \'active\'), 0) AS nb_actives,
                                        COALESCE(SUM(a.duree_minutes), 0) AS minutes_total
                                 FROM categorie_activite c
                                 LEFT JOIN activite a ON a.categorie_id = c.id
                                 GROUP BY c.id, c.nom, c.icone
                                 ORDER BY nb_activites DESC, c.nom');
            return $liste->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // ---------- Règle métier avancée : recommandations selon le profil d'accessibilité ----------

    // Lit les besoins du profil de l'utilisateur connecté (table du Module 1, en lecture seule)
    public function getBesoinsUtilisateur($utilisateurId)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT besoin_visuel, besoin_auditif, besoin_moteur FROM profil_accessibilite WHERE user_id = :id');
            $query->execute(['id' => $utilisateurId]);
            $profil = $query->fetch();
        } catch (Exception $e) {
            return [];
        }
        $besoins = [];
        if ($profil) {
            foreach (['visuel', 'auditif', 'moteur'] as $besoin) {
                if ($profil['besoin_' . $besoin]) {
                    $besoins[] = $besoin;
                }
            }
        }
        return $besoins;
    }

    // Une activité est recommandée si elle est adaptée à TOUS les besoins du profil
    public function estRecommandee($activite, $besoinsProfil)
    {
        if (empty($besoinsProfil)) {
            return false;
        }
        foreach ($besoinsProfil as $besoin) {
            if (empty($activite[self::BESOINS[$besoin][0]])) {
                return false;
            }
        }
        return true;
    }

    // Liste des besoins couverts par une activité
    public function besoinsCouverts($activite)
    {
        $liste = [];
        foreach (self::BESOINS as $cle => $infos) {
            if (!empty($activite[$infos[0]])) {
                $liste[$cle] = $infos;
            }
        }
        return $liste;
    }

    // ---------- Validation et règles métier ----------

    public function valider($donnees, $idIgnore = 0)
    {
        $erreurs = [];

        $nom = trim($donnees['nom'] ?? '');
        if (mb_strlen($nom) < 3 || mb_strlen($nom) > 100) {
            $erreurs['nom'] = 'Le nom doit contenir de 3 à 100 caractères.';
        }

        $categorieId = (int) ($donnees['categorie_id'] ?? 0);
        $db = config::getConnexion();
        $query = $db->prepare('SELECT COUNT(*) FROM categorie_activite WHERE id = :id');
        $query->execute(['id' => $categorieId]);
        if (!$query->fetchColumn()) {
            $erreurs['categorie_id'] = 'Veuillez choisir une catégorie valide.';
        }

        $description = trim($donnees['description'] ?? '');
        if (mb_strlen($description) < 10 || mb_strlen($description) > 500) {
            $erreurs['description'] = 'La description doit contenir de 10 à 500 caractères.';
        }

        $jour = $donnees['jour'] ?? '';
        if (!isset(self::JOURS[$jour])) {
            $erreurs['jour'] = 'Veuillez choisir un jour valide.';
        }

        // Règle métier 1 : les activités ont lieu entre 07:00 et 21:00
        $heure = $donnees['heure'] ?? '';
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $heure)) {
            $erreurs['heure'] = 'Heure invalide (format HH:MM).';
        } elseif ($heure < self::HEURE_MIN || $heure > self::HEURE_MAX) {
            $erreurs['heure'] = 'Une activité commence entre ' . self::HEURE_MIN . ' et ' . self::HEURE_MAX . '.';
        }

        $duree = $donnees['duree_minutes'] ?? '';
        if (!preg_match('/^\d+$/', (string) $duree) || $duree < self::DUREE_MIN || $duree > self::DUREE_MAX) {
            $erreurs['duree_minutes'] = 'La durée doit être comprise entre ' . self::DUREE_MIN . ' et ' . self::DUREE_MAX . ' minutes.';
        }

        if (!isset(self::NIVEAUX[$donnees['niveau'] ?? ''])) {
            $erreurs['niveau'] = 'Veuillez choisir un niveau valide.';
        }

        if (!in_array($donnees['statut'] ?? '', ['active', 'inactive'], true)) {
            $erreurs['statut'] = 'Statut invalide.';
        }

        // Règle métier 2 : une activité "adaptée" doit l'être à au moins un besoin
        $adapte = false;
        foreach (self::BESOINS as $infos) {
            if (!empty($donnees[$infos[0]])) {
                $adapte = true;
            }
        }
        if (!$adapte) {
            $erreurs['adaptations'] = 'Cochez au moins une adaptation : l\'activité doit être adaptée à un besoin.';
        }

        // Règle métier 3 : pas de chevauchement dans une même catégorie le même jour
        if (!isset($erreurs['heure']) && !isset($erreurs['duree_minutes']) && !isset($erreurs['jour']) && !isset($erreurs['categorie_id'])) {
            $conflit = $this->trouverChevauchement($categorieId, $jour, $heure, (int) $duree, (int) $idIgnore);
            if ($conflit) {
                $erreurs['heure'] = 'Chevauchement avec « ' . $conflit['nom'] . ' » (' . substr($conflit['heure'], 0, 5) . ', ' . $conflit['duree_minutes'] . ' min) dans la même catégorie.';
            }
        }

        return $erreurs;
    }

    private function enMinutes($heure)
    {
        $parties = explode(':', $heure);
        return (int) $parties[0] * 60 + (int) $parties[1];
    }

    // Deux activités d'une même catégorie, le même jour, ne doivent pas se chevaucher
    private function trouverChevauchement($categorieId, $jour, $heure, $duree, $idIgnore)
    {
        $db = config::getConnexion();
        $query = $db->prepare('SELECT nom, heure, duree_minutes FROM activite
                               WHERE categorie_id = :categorie AND jour = :jour AND id <> :id');
        $query->execute(['categorie' => $categorieId, 'jour' => $jour, 'id' => $idIgnore]);
        $debut = $this->enMinutes($heure);
        $fin = $debut + $duree;
        foreach ($query->fetchAll() as $autre) {
            $autreDebut = $this->enMinutes($autre['heure']);
            $autreFin = $autreDebut + (int) $autre['duree_minutes'];
            if ($debut < $autreFin && $autreDebut < $fin) {
                return $autre;
            }
        }
        return false;
    }
}
