<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Utilisateur.php';

class UtilisateurController
{
    public function readUtilisateur()
    {
        $db = config::getConnexion();
        try {
            $liste = $db->query('SELECT * FROM utilisateur ORDER BY id DESC');
            return $liste->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function getUtilisateurById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM utilisateur WHERE id = :id');
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function getUtilisateurByEmail($email)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM utilisateur WHERE email = :email');
            $query->execute(['email' => $email]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // Le mot de passe arrive déjà haché par la vue
    public function Create(Utilisateur $utilisateur)
    {
        $sql = 'INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, telephone, role, statut, email_verifie)
                VALUES (:nom, :prenom, :email, :mot_de_passe, :telephone, :role, :statut, :email_verifie)';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'nom' => $utilisateur->getNom(),
                'prenom' => $utilisateur->getPrenom(),
                'email' => $utilisateur->getEmail(),
                'mot_de_passe' => $utilisateur->getMotDePasse(),
                'telephone' => $utilisateur->getTelephone(),
                'role' => $utilisateur->getRole(),
                'statut' => $utilisateur->getStatut(),
                'email_verifie' => $utilisateur->getEmailVerifie()
            ]);
            return $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Update(Utilisateur $utilisateur, $id)
    {
        $sql = 'UPDATE utilisateur SET nom = :nom, prenom = :prenom, email = :email,
                telephone = :telephone, role = :role, statut = :statut';
        $params = [
            'id' => $id,
            'nom' => $utilisateur->getNom(),
            'prenom' => $utilisateur->getPrenom(),
            'email' => $utilisateur->getEmail(),
            'telephone' => $utilisateur->getTelephone(),
            'role' => $utilisateur->getRole(),
            'statut' => $utilisateur->getStatut()
        ];
        // Changer le mot de passe seulement s'il est rempli (déjà haché)
        if ($utilisateur->getMotDePasse() != '') {
            $sql .= ', mot_de_passe = :mot_de_passe';
            $params['mot_de_passe'] = $utilisateur->getMotDePasse();
        }
        $sql .= ' WHERE id = :id';

        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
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
            $query = $db->prepare('DELETE FROM utilisateur WHERE id = :id');
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function changerMotDePasse($id, $motDePasse)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE utilisateur SET mot_de_passe = :mot_de_passe WHERE id = :id');
            $query->execute([
                'id' => $id,
                'mot_de_passe' => password_hash($motDePasse, PASSWORD_DEFAULT)
            ]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    const DOSSIER_PHOTOS = __DIR__ . '/../uploads/profils/';

    // Contrôle complet d'une photo envoyée : erreur d'envoi, taille, type réel (finfo), vraie image
    public function uploadPhoto($fichier)
    {
        if (!isset($fichier['error']) || is_array($fichier['error']) || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
            return ['nom' => null, 'erreur' => 'Veuillez choisir une image.'];
        }
        if ($fichier['error'] === UPLOAD_ERR_INI_SIZE || $fichier['error'] === UPLOAD_ERR_FORM_SIZE || $fichier['size'] > 2 * 1024 * 1024) {
            return ['nom' => null, 'erreur' => 'L\'image ne doit pas dépasser 2 Mo.'];
        }
        if ($fichier['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($fichier['tmp_name'])) {
            return ['nom' => null, 'erreur' => 'Erreur lors de l\'envoi du fichier.'];
        }
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($fichier['tmp_name']);
        if (!isset($types[$mime]) || !in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true) || getimagesize($fichier['tmp_name']) === false) {
            return ['nom' => null, 'erreur' => 'Seules les images jpg, png ou webp sont acceptées.'];
        }
        // Nom généré : on ne garde jamais le nom choisi par l'utilisateur
        $nom = 'profil_' . bin2hex(random_bytes(8)) . '.' . $types[$mime];
        if (!move_uploaded_file($fichier['tmp_name'], self::DOSSIER_PHOTOS . $nom)) {
            return ['nom' => null, 'erreur' => 'Impossible d\'enregistrer l\'image.'];
        }
        return ['nom' => $nom, 'erreur' => null];
    }

    // Enregistre la nouvelle photo (ou null pour la retirer) et supprime l'ancien fichier
    public function changerPhoto($id, $nouvelle)
    {
        $utilisateur = $this->getUtilisateurById($id);
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE utilisateur SET photo = :photo WHERE id = :id');
            $query->execute(['id' => $id, 'photo' => $nouvelle]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
        $ancienne = $utilisateur ? $utilisateur['photo'] : null;
        if ($ancienne && basename($ancienne) === $ancienne && is_file(self::DOSSIER_PHOTOS . $ancienne)) {
            unlink(self::DOSSIER_PHOTOS . $ancienne);
        }
        return true;
    }

    // Après un lien « mot de passe oublié » : nouveau mot de passe, et l'adresse est prouvée
    public function reinitialiserMotDePasse($id, $motDePasse)
    {
        $this->marquerEmailVerifie($id);
        return $this->changerMotDePasse($id, $motDePasse);
    }

    public function marquerEmailVerifie($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE utilisateur SET email_verifie = 1 WHERE id = :id');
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
            $query = $db->prepare('UPDATE utilisateur SET statut = :statut WHERE id = :id');
            $query->execute(['id' => $id, 'statut' => $statut]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function changerRole($id, $role)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE utilisateur SET role = :role WHERE id = :id');
            $query->execute(['id' => $id, 'role' => $role]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // Nombre d'admins actifs : il doit toujours en rester au moins un
    public function compterAdmins()
    {
        $db = config::getConnexion();
        try {
            return $db->query("SELECT COUNT(*) FROM utilisateur WHERE role = 'admin' AND statut = 'actif'")->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    // Vrai si on retire le dernier admin actif (suppression, blocage ou changement de rôle)
    public function estDernierAdmin($utilisateur)
    {
        return $utilisateur['role'] === 'admin' && $utilisateur['statut'] === 'actif' && $this->compterAdmins() <= 1;
    }

    public function verifierConnexion($email, $motDePasse)
    {
        $utilisateur = $this->getUtilisateurByEmail($email);
        if ($utilisateur && password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            return $utilisateur;
        }
        return false;
    }

    public function emailExiste($email, $idExclu = null)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM utilisateur WHERE email = :email AND id <> :id');
            $query->execute(['email' => $email, 'id' => $idExclu === null ? 0 : $idExclu]);
            return $query->fetchColumn() > 0;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // Le WHERE commun à la recherche et au comptage
    private function filtresRecherche($recherche, $role, $statut)
    {
        $sql = ' WHERE 1 = 1';
        $params = [];
        if ($recherche !== '') {
            $sql .= ' AND (u.nom LIKE :r1 OR u.prenom LIKE :r2 OR u.email LIKE :r3)';
            $params['r1'] = '%' . $recherche . '%';
            $params['r2'] = '%' . $recherche . '%';
            $params['r3'] = '%' . $recherche . '%';
        }
        if ($role !== '') {
            $sql .= ' AND u.role = :role';
            $params['role'] = $role;
        }
        if ($statut === 'non_verifie') {
            $sql .= ' AND u.email_verifie = 0';
        } elseif ($statut !== '') {
            $sql .= ' AND u.statut = :statut';
            $params['statut'] = $statut;
        }
        return [$sql, $params];
    }

    // $page = 0 : tous les résultats ; sinon $parPage résultats de la page demandée
    public function rechercherUtilisateurs($recherche, $role, $statut, $tri, $page = 0, $parPage = 10)
    {
        $tris = [
            'recent' => 'u.date_inscription DESC',
            'ancien' => 'u.date_inscription ASC',
            'nom' => 'u.nom ASC, u.prenom ASC',
            'email' => 'u.email ASC'
        ];
        $ordre = isset($tris[$tri]) ? $tris[$tri] : $tris['recent'];
        [$where, $params] = $this->filtresRecherche($recherche, $role, $statut);

        $sql = 'SELECT u.*, p.besoin_visuel, p.besoin_moteur, p.besoin_auditif, p.taille_texte,
                (SELECT MAX(h.date_connexion) FROM historique_connexion h WHERE h.utilisateur_id = u.id) AS derniere_connexion
                FROM utilisateur u
                LEFT JOIN profil_accessibilite p ON p.user_id = u.id' . $where . ' ORDER BY ' . $ordre . ', u.id DESC';
        if ($page > 0) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
        }

        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            foreach ($params as $cle => $valeur) {
                $query->bindValue($cle, $valeur);
            }
            if ($page > 0) {
                $query->bindValue('limite', (int) $parPage, PDO::PARAM_INT);
                $query->bindValue('decalage', ((int) $page - 1) * (int) $parPage, PDO::PARAM_INT);
            }
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function readUtilisateursParBesoin($besoin)
    {
        $colonnes = [
            'visuel' => 'p.besoin_visuel = 1',
            'moteur' => 'p.besoin_moteur = 1',
            'auditif' => 'p.besoin_auditif = 1'
        ];
        $condition = isset($colonnes[$besoin]) ? $colonnes[$besoin] : '(p.besoin_visuel = 1 OR p.besoin_moteur = 1 OR p.besoin_auditif = 1)';

        $sql = 'SELECT u.id, u.nom, u.prenom, u.email, u.statut, p.besoin_visuel, p.besoin_moteur,
                p.besoin_auditif, p.taille_texte, p.contraste_fort, p.lecture_facile
                FROM utilisateur u
                INNER JOIN profil_accessibilite p ON p.user_id = u.id
                WHERE ' . $condition . ' ORDER BY u.nom';
        $db = config::getConnexion();
        try {
            $query = $db->query($sql);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function compterParBesoin()
    {
        $sql = 'SELECT SUM(p.besoin_visuel) AS visuel, SUM(p.besoin_moteur) AS moteur, SUM(p.besoin_auditif) AS auditif
                FROM utilisateur u INNER JOIN profil_accessibilite p ON p.user_id = u.id';
        $db = config::getConnexion();
        try {
            return $db->query($sql)->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return ['visuel' => 0, 'moteur' => 0, 'auditif' => 0];
        }
    }

    public function compterRecherche($recherche, $role, $statut)
    {
        [$where, $params] = $this->filtresRecherche($recherche, $role, $statut);
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM utilisateur u' . $where);
            $query->execute($params);
            return (int) $query->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function compterUtilisateurs()
    {
        $db = config::getConnexion();
        try {
            return $db->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    // Inscriptions de chacun des $nombre derniers mois (un mois sans inscription vaut 0)
    public function inscriptionsParMois($nombre)
    {
        $noms = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        $mois = [];
        for ($i = $nombre - 1; $i >= 0; $i--) {
            $date = new DateTime('first day of this month');
            $date->modify('-' . $i . ' month');
            $mois[$date->format('Y-m')] = ['libelle' => $noms[(int) $date->format('n')] . ' ' . $date->format('Y'), 'total' => 0];
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT DATE_FORMAT(date_inscription, \'%Y-%m\') AS mois, COUNT(*) AS total
                                   FROM utilisateur WHERE date_inscription >= :debut GROUP BY mois');
            $query->execute(['debut' => array_key_first($mois) . '-01']);
            foreach ($query->fetchAll() as $ligne) {
                if (isset($mois[$ligne['mois']])) {
                    $mois[$ligne['mois']]['total'] = (int) $ligne['total'];
                }
            }
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
        return array_values($mois);
    }

    // Trois groupes sans recouvrement : actifs vérifiés, bloqués, actifs non vérifiés
    public function repartitionComptes()
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT
                SUM(statut = :actif1 AND email_verifie = 1) AS actifs,
                SUM(statut = :bloque) AS bloques,
                SUM(statut = :actif2 AND email_verifie = 0) AS non_verifies
                FROM utilisateur');
            $query->execute(['actif1' => 'actif', 'bloque' => 'bloque', 'actif2' => 'actif']);
            $r = $query->fetch();
            return ['actifs' => (int) $r['actifs'], 'bloques' => (int) $r['bloques'], 'non_verifies' => (int) $r['non_verifies']];
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return ['actifs' => 0, 'bloques' => 0, 'non_verifies' => 0];
        }
    }

    const ENTETE_CSV =['ID', 'Nom', 'Prénom', 'E-mail', 'Téléphone', 'Rôle', 'Statut', 'E-mail vérifié', 'Inscription', 'Dernière connexion'];

    // Une ligne du fichier CSV (jamais le mot de passe, même haché)
    public function ligneCsv($u)
    {
        $ligne = [
            $u['id'],
            $u['nom'],
            $u['prenom'],
            $u['email'],
            $u['telephone'],
            $u['role'] === 'admin' ? 'Administrateur' : 'Utilisateur',
            $u['statut'] === 'actif' ? 'Actif' : 'Bloqué',
            $u['email_verifie'] ? 'Oui' : 'Non',
            date('d/m/Y H:i', strtotime($u['date_inscription'])),
            $u['derniere_connexion'] ? date('d/m/Y H:i', strtotime($u['derniere_connexion'])) : 'Jamais'
        ];
        return array_map([$this, 'protegerCsv'], $ligne);
    }

    // Empêche l'injection de formules dans Excel : une cellule qui commence par = + - @ devient du texte
    public function protegerCsv($valeur)
    {
        $valeur = (string) $valeur;
        if ($valeur !== '' && in_array($valeur[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $valeur;
        }
        return $valeur;
    }

    public function compterBloques()
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM utilisateur WHERE statut = :statut');
            $query->execute(['statut' => 'bloque']);
            return $query->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function validerMotDePasse($motDePasse, $confirmation)
    {
        $erreurs = [];
        if (strlen($motDePasse) < 8 || !preg_match('/[A-Z]/', $motDePasse) || !preg_match('/[0-9]/', $motDePasse)) {
            $erreurs['mot_de_passe'] = 'Au moins 8 caractères, une majuscule et un chiffre.';
        }
        if ($motDePasse !== $confirmation) {
            $erreurs['confirmation'] = 'La confirmation ne correspond pas au mot de passe.';
        }
        return $erreurs;
    }

    public function validerUtilisateur($donnees, $idExclu = null, $avecMotDePasse = true)
    {
        $erreurs = [];
        $nom = trim($donnees['nom'] ?? '');
        $prenom = trim($donnees['prenom'] ?? '');
        $email = trim($donnees['email'] ?? '');
        $telephone = trim($donnees['telephone'] ?? '');

        if (!preg_match('/^[\p{L}\' -]{2,50}$/u', $nom)) {
            $erreurs['nom'] = 'Le nom doit contenir de 2 à 50 lettres.';
        }
        if (!preg_match('/^[\p{L}\' -]{2,50}$/u', $prenom)) {
            $erreurs['prenom'] = 'Le prénom doit contenir de 2 à 50 lettres.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Adresse e-mail invalide.';
        } elseif ($this->emailExiste($email, $idExclu)) {
            $erreurs['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (!preg_match('/^[0-9]{8}$/', $telephone)) {
            $erreurs['telephone'] = 'Le téléphone doit contenir 8 chiffres.';
        }
        if (isset($donnees['role']) && !in_array($donnees['role'], ['utilisateur', 'admin'], true)) {
            $erreurs['role'] = 'Rôle invalide.';
        }
        if (isset($donnees['statut']) && !in_array($donnees['statut'], ['actif', 'bloque'], true)) {
            $erreurs['statut'] = 'Statut invalide.';
        }
        if ($avecMotDePasse) {
            $erreurs = array_merge($erreurs, $this->validerMotDePasse($donnees['mot_de_passe'] ?? '', $donnees['confirmation'] ?? ''));
        }
        return $erreurs;
    }
}
