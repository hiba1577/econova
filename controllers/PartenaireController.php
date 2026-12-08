<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Partenaire.php';

class PartenaireController
{
    public function readPartenaire()
    {
        $db = config::getConnexion();
        try {
            $liste = $db->query('SELECT * FROM partenaire ORDER BY nom');
            return $liste->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    const CRITERES = [
        'rampe_acces' => 'Rampe d\'accès',
        'ascenseur' => 'Ascenseur',
        'parking_handicap' => 'Parking handicapé',
        'toilettes_adaptees' => 'Toilettes adaptées',
        'langue_des_signes' => 'Accueil en langue des signes'
    ];

    const NIVEAUX = ['aucun' => 'Aucun', 'bronze' => 'Bronze', 'argent' => 'Argent', 'or' => 'Or'];

    const ICONES_NIVEAUX = ['bronze' => '🥉', 'argent' => '🥈', 'or' => '🥇'];

    // Les sponsors Or d'abord, puis Argent, puis Bronze
    const ORDRE_SPONSOR = " ORDER BY FIELD(niveau_sponsor, 'or', 'argent', 'bronze', 'aucun')";

    public function readSponsors()
    {
        $sql = 'SELECT * FROM partenaire WHERE statut = :statut AND niveau_sponsor <> :aucun' . self::ORDRE_SPONSOR . ', nom';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['statut' => 'actif', 'aucun' => 'aucun']);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function readPartenairesActifs($type = '', $fauteuil = false, $recherche = '', $niveau = '')
    {
        $sql = 'SELECT * FROM partenaire WHERE statut = :statut';
        $params = ['statut' => 'actif'];
        if ($type !== '') {
            $sql .= ' AND type = :type';
            $params['type'] = $type;
        }
        $q = trim((string) $recherche);
        if ($q !== '') {
            $sql .= ' AND (nom LIKE :q1 OR description LIKE :q2 OR adresse LIKE :q3)';
            $terme = '%' . $q . '%';
            $params['q1'] = $terme;
            $params['q2'] = $terme;
            $params['q3'] = $terme;
        }
        if (in_array($niveau, ['bronze', 'argent', 'or'], true)) {
            $sql .= ' AND niveau_sponsor = :niveau';
            $params['niveau'] = $niveau;
        }
        if ($fauteuil) {
            $sql .= ' AND rampe_acces = 1 AND ascenseur = 1';
        }
        $sql .= self::ORDRE_SPONSOR . ', nom';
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

    public function getPartenaireById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM partenaire WHERE id = :id');
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Create(Partenaire $partenaire)
    {
        $sql = 'INSERT INTO partenaire (nom, type, email, telephone, adresse, description, logo, statut, date_debut,
                rampe_acces, ascenseur, parking_handicap, toilettes_adaptees, langue_des_signes, niveau_sponsor)
                VALUES (:nom, :type, :email, :telephone, :adresse, :description, :logo, :statut, :date_debut,
                :rampe_acces, :ascenseur, :parking_handicap, :toilettes_adaptees, :langue_des_signes, :niveau_sponsor)';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($this->parametres($partenaire));
            return $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Update(Partenaire $partenaire, $id)
    {
        $sql = 'UPDATE partenaire SET nom = :nom, type = :type, email = :email, telephone = :telephone,
                adresse = :adresse, description = :description, logo = :logo, statut = :statut,
                date_debut = :date_debut, rampe_acces = :rampe_acces, ascenseur = :ascenseur,
                parking_handicap = :parking_handicap, toilettes_adaptees = :toilettes_adaptees,
                langue_des_signes = :langue_des_signes, niveau_sponsor = :niveau_sponsor WHERE id = :id';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(array_merge(['id' => $id], $this->parametres($partenaire)));
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    private function parametres(Partenaire $partenaire)
    {
        return [
            'nom' => $partenaire->getNom(),
            'type' => $partenaire->getType(),
            'email' => $partenaire->getEmail(),
            'telephone' => $partenaire->getTelephone(),
            'adresse' => $partenaire->getAdresse(),
            'description' => $partenaire->getDescription(),
            'logo' => $partenaire->getLogo(),
            'statut' => $partenaire->getStatut(),
            'date_debut' => $partenaire->getDateDebut(),
            'rampe_acces' => $partenaire->getRampeAcces(),
            'ascenseur' => $partenaire->getAscenseur(),
            'parking_handicap' => $partenaire->getParkingHandicap(),
            'toilettes_adaptees' => $partenaire->getToilettesAdaptees(),
            'langue_des_signes' => $partenaire->getLangueDesSignes(),
            'niveau_sponsor' => $partenaire->getNiveauSponsor()
        ];
    }

    // Score sur 5 : un point par critère d'accessibilité
    public function scoreAccessibilite($p)
    {
        $score = 0;
        foreach (array_keys(self::CRITERES) as $critere) {
            $score += (int) $p[$critere];
        }
        return $score;
    }

    public function etoiles($score)
    {
        return str_repeat('★', $score) . str_repeat('☆', 5 - $score);
    }

    public function criteresDepuisFormulaire(Partenaire $partenaire, $donnees)
    {
        $partenaire->setRampeAcces(isset($donnees['rampe_acces']) ? 1 : 0);
        $partenaire->setAscenseur(isset($donnees['ascenseur']) ? 1 : 0);
        $partenaire->setParkingHandicap(isset($donnees['parking_handicap']) ? 1 : 0);
        $partenaire->setToilettesAdaptees(isset($donnees['toilettes_adaptees']) ? 1 : 0);
        $partenaire->setLangueDesSignes(isset($donnees['langue_des_signes']) ? 1 : 0);
        $partenaire->setNiveauSponsor($donnees['niveau_sponsor']);
    }

    public function Delete($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('DELETE FROM partenaire WHERE id = :id');
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function compterPartenaires()
    {
        $db = config::getConnexion();
        try {
            return $db->query('SELECT COUNT(*) FROM partenaire')->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    // Besoin moteur : rampe et ascenseur ; besoin auditif : langue des signes
    public function correspondAuProfil($p, $profil)
    {
        if (!$profil || (!$profil['besoin_moteur'] && !$profil['besoin_auditif'])) {
            return false;
        }
        if ($profil['besoin_moteur'] && (!$p['rampe_acces'] || !$p['ascenseur'])) {
            return false;
        }
        if ($profil['besoin_auditif'] && !$p['langue_des_signes']) {
            return false;
        }
        return true;
    }

    public function uploadLogo($fichier)
    {
        if (!isset($fichier) || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
            return ['nom' => null, 'erreur' => null];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            return ['nom' => null, 'erreur' => 'Erreur lors de l\'envoi du fichier (2 Mo maximum).'];
        }
        if ($fichier['size'] > 2 * 1024 * 1024) {
            return ['nom' => null, 'erreur' => 'L\'image ne doit pas dépasser 2 Mo.'];
        }
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        if (!isset($types[$mime]) || !in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return ['nom' => null, 'erreur' => 'Seules les images jpg, png ou webp sont acceptées.'];
        }
        $nom = 'logo_' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
        if (!move_uploaded_file($fichier['tmp_name'], __DIR__ . '/../uploads/' . $nom)) {
            return ['nom' => null, 'erreur' => 'Impossible d\'enregistrer l\'image.'];
        }
        return ['nom' => $nom, 'erreur' => null];
    }

    public function valider($donnees)
    {
        $erreurs = [];
        $nom = trim($donnees['nom'] ?? '');
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
            $erreurs['nom'] = 'Le nom doit contenir de 2 à 100 caractères.';
        }
        if (!in_array($donnees['type'] ?? '', ['association', 'clinique', 'pharmacie', 'sponsor'], true)) {
            $erreurs['type'] = 'Veuillez choisir un type valide.';
        }
        if (!filter_var(trim($donnees['email'] ?? ''), FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Adresse e-mail invalide.';
        }
        if (!preg_match('/^[0-9]{8}$/', trim($donnees['telephone'] ?? ''))) {
            $erreurs['telephone'] = 'Le téléphone doit contenir 8 chiffres.';
        }
        if (mb_strlen(trim($donnees['adresse'] ?? '')) < 5) {
            $erreurs['adresse'] = 'L\'adresse doit contenir au moins 5 caractères.';
        }
        if (!in_array($donnees['statut'] ?? '', ['actif', 'inactif'], true)) {
            $erreurs['statut'] = 'Statut invalide.';
        }
        $date = DateTime::createFromFormat('Y-m-d', $donnees['date_debut'] ?? '');
        if (!$date || $date->format('Y-m-d') !== $donnees['date_debut']) {
            $erreurs['date_debut'] = 'Date de début invalide.';
        }
        if (!isset(self::NIVEAUX[$donnees['niveau_sponsor'] ?? ''])) {
            $erreurs['niveau_sponsor'] = 'Veuillez choisir un niveau de sponsor valide.';
        }
        return $erreurs;
    }
}
