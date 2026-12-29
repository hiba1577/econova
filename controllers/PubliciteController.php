<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Publicite.php';

class PubliciteController
{
    // Tri autorisé => clause ORDER BY (liste blanche)
    const TRIS = [
        'date' => 'pu.date_debut DESC',
        'taux' => 'taux_clic DESC, pu.clics DESC',
        'clics' => 'pu.clics DESC',
        'vues' => 'pu.vues DESC'
    ];

    public function readPublicite($partenaireId = '', $statut = '', $tri = 'date')
    {
        $sql = 'SELECT pu.*, pa.nom AS partenaire_nom,
                COALESCE(ROUND(pu.clics * 100 / NULLIF(pu.vues, 0), 1), 0) AS taux_clic
                FROM publicite pu
                INNER JOIN partenaire pa ON pa.id = pu.partenaire_id
                WHERE 1 = 1';
        $params = [];
        if ($partenaireId !== '') {
            $sql .= ' AND pu.partenaire_id = :partenaire_id';
            $params['partenaire_id'] = $partenaireId;
        }
        if ($statut === 'expiree') {
            $sql .= ' AND pu.date_fin < CURDATE()';
        } elseif ($statut !== '') {
            $sql .= ' AND pu.statut = :statut';
            $params['statut'] = $statut;
        }
        $sql .= ' ORDER BY ' . (self::TRIS[$tri] ?? self::TRIS['date']);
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

    public function readPublicitesActives($partenaireId = null)
    {
        $sql = 'SELECT pu.*, pa.nom AS partenaire_nom, pa.type AS partenaire_type, pa.niveau_sponsor
                FROM publicite pu
                INNER JOIN partenaire pa ON pa.id = pu.partenaire_id
                WHERE pu.statut = :statut AND pa.statut = :statut_partenaire
                AND CURDATE() BETWEEN pu.date_debut AND pu.date_fin';
        $params = ['statut' => 'active', 'statut_partenaire' => 'actif'];
        if ($partenaireId !== null) {
            $sql .= ' AND pu.partenaire_id = :partenaire_id';
            $params['partenaire_id'] = $partenaireId;
        }
        $sql .= " ORDER BY FIELD(pa.niveau_sponsor, 'or', 'argent', 'bronze', 'aucun'), pu.date_fin";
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

    public function getPubliciteById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM publicite WHERE id = :id');
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // Une publicité qu'on a le droit d'afficher : active, partenaire actif, dans ses dates
    public function getPubliciteAffichable($id)
    {
        $sql = 'SELECT pu.* FROM publicite pu
                INNER JOIN partenaire pa ON pa.id = pu.partenaire_id
                WHERE pu.id = :id AND pu.statut = :statut AND pa.statut = :statut_partenaire
                AND CURDATE() BETWEEN pu.date_debut AND pu.date_fin';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id, 'statut' => 'active', 'statut_partenaire' => 'actif']);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function ajouterVues($ids)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE publicite SET vues = vues + 1 WHERE id = :id');
            foreach ($ids as $id) {
                $query->execute(['id' => $id]);
            }
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function ajouterClic($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE publicite SET clics = clics + 1 WHERE id = :id');
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function lienValide($lien)
    {
        return filter_var($lien, FILTER_VALIDATE_URL) !== false && preg_match('#^https?://#i', $lien) === 1;
    }

    public function Create(Publicite $publicite)
    {
        $sql = 'INSERT INTO publicite (partenaire_id, titre, description, image, lien, date_debut, date_fin, statut)
                VALUES (:partenaire_id, :titre, :description, :image, :lien, :date_debut, :date_fin, :statut)';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'partenaire_id' => $publicite->getPartenaireId(),
                'titre' => $publicite->getTitre(),
                'description' => $publicite->getDescription(),
                'image' => $publicite->getImage(),
                'lien' => $publicite->getLien(),
                'date_debut' => $publicite->getDateDebut(),
                'date_fin' => $publicite->getDateFin(),
                'statut' => $publicite->getStatut()
            ]);
            return $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Update(Publicite $publicite, $id)
    {
        $sql = 'UPDATE publicite SET partenaire_id = :partenaire_id, titre = :titre, description = :description,
                image = :image, lien = :lien, date_debut = :date_debut, date_fin = :date_fin, statut = :statut
                WHERE id = :id';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $id,
                'partenaire_id' => $publicite->getPartenaireId(),
                'titre' => $publicite->getTitre(),
                'description' => $publicite->getDescription(),
                'image' => $publicite->getImage(),
                'lien' => $publicite->getLien(),
                'date_debut' => $publicite->getDateDebut(),
                'date_fin' => $publicite->getDateFin(),
                'statut' => $publicite->getStatut()
            ]);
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
            $query = $db->prepare('DELETE FROM publicite WHERE id = :id');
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
            $query = $db->prepare('UPDATE publicite SET statut = :statut WHERE id = :id');
            $query->execute(['id' => $id, 'statut' => $statut]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function compterActives()
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM publicite WHERE statut = :statut AND CURDATE() BETWEEN date_debut AND date_fin');
            $query->execute(['statut' => 'active']);
            return $query->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    // Publicités actives qui expirent dans moins de $jours jours
    public function bientotExpirees($jours)
    {
        $sql = 'SELECT pu.*, pa.nom AS partenaire_nom, DATEDIFF(pu.date_fin, CURDATE()) AS jours_restants
                FROM publicite pu
                INNER JOIN partenaire pa ON pa.id = pu.partenaire_id
                WHERE pu.statut = :statut AND pu.date_fin >= CURDATE()
                AND pu.date_fin < DATE_ADD(CURDATE(), INTERVAL :jours DAY)
                ORDER BY pu.date_fin';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->bindValue('statut', 'active');
            $query->bindValue('jours', (int) $jours, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function estExpiree($publicite)
    {
        return $publicite['date_fin'] < date('Y-m-d');
    }

    public function uploadImage($fichier)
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
        $nom = 'pub_' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
        if (!move_uploaded_file($fichier['tmp_name'], __DIR__ . '/../uploads/' . $nom)) {
            return ['nom' => null, 'erreur' => 'Impossible d\'enregistrer l\'image.'];
        }
        return ['nom' => $nom, 'erreur' => null];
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
        $lien = trim($donnees['lien'] ?? '');
        if (!$this->lienValide($lien)) {
            $erreurs['lien'] = 'Veuillez saisir une URL valide (http:// ou https://).';
        }
        $debut = DateTime::createFromFormat('Y-m-d', $donnees['date_debut'] ?? '');
        $fin = DateTime::createFromFormat('Y-m-d', $donnees['date_fin'] ?? '');
        if (!$debut || $debut->format('Y-m-d') !== $donnees['date_debut']) {
            $erreurs['date_debut'] = 'Date de début invalide.';
        }
        if (!$fin || $fin->format('Y-m-d') !== $donnees['date_fin']) {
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
