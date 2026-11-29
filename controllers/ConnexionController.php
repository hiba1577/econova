<?php
require_once __DIR__ . '/../config.php';

// Sécurité de la connexion : tentatives (force brute) et « se souvenir de moi »
class ConnexionController
{
    const MAX_ECHECS = 5;
    const SEUIL_CAPTCHA = 3;
    const MINUTES_BLOCAGE = 15;
    const COOKIE = 'vivora_souvenir';
    const JOURS_SOUVENIR = 30;

    // Cookie « sélecteur:validateur ». La base garde le sélecteur (pour retrouver la ligne)
    // et seulement le hash du validateur (pour le vérifier)
    public function creerJetonSouvenir($utilisateurId)
    {
        $selecteur = bin2hex(random_bytes(12));
        $validateur = bin2hex(random_bytes(32));
        $db = config::getConnexion();
        try {
            $query = $db->prepare('INSERT INTO jeton_connexion (utilisateur_id, selecteur, validateur_hash, expire_le)
                                   VALUES (:utilisateur_id, :selecteur, :validateur_hash, DATE_ADD(NOW(), INTERVAL :jours DAY))');
            $query->bindValue('utilisateur_id', $utilisateurId, PDO::PARAM_INT);
            $query->bindValue('selecteur', $selecteur);
            $query->bindValue('validateur_hash', hash('sha256', $validateur));
            $query->bindValue('jours', self::JOURS_SOUVENIR, PDO::PARAM_INT);
            $query->execute();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
        $this->ecrireCookie($selecteur . ':' . $validateur, time() + self::JOURS_SOUVENIR * 86400);
        return true;
    }

    private function ecrireCookie($valeur, $expire)
    {
        setcookie(self::COOKIE, $valeur, [
            'expires' => $expire,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
        ]);
        if ($expire < time()) {
            unset($_COOKIE[self::COOKIE]);
        }
    }

    public function selecteurCourant()
    {
        $valeur = $_COOKIE[self::COOKIE] ?? '';
        return is_string($valeur) && preg_match('/^([a-f0-9]{24}):[a-f0-9]{64}$/', $valeur, $m) ? $m[1] : null;
    }

    // Renvoie l'utilisateur si le cookie est valable (et le remplace par un nouveau), sinon false
    public function connecterParCookie()
    {
        $valeur = $_COOKIE[self::COOKIE] ?? '';
        if (!is_string($valeur) || !preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/', $valeur, $m)) {
            $this->ecrireCookie('', time() - 3600);
            return false;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT j.id AS jeton_id, j.validateur_hash, u.*
                                   FROM jeton_connexion j
                                   INNER JOIN utilisateur u ON u.id = j.utilisateur_id
                                   WHERE j.selecteur = :selecteur AND j.expire_le > NOW()');
            $query->execute(['selecteur' => $m[1]]);
            $ligne = $query->fetch();
            if ($ligne) {
                // Un jeton ne sert qu'une fois : on le supprime, qu'il soit bon ou non
                $suppression = $db->prepare('DELETE FROM jeton_connexion WHERE id = :id');
                $suppression->execute(['id' => $ligne['jeton_id']]);
            }
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
        if (!$ligne || !hash_equals($ligne['validateur_hash'], hash('sha256', $m[2]))
            || $ligne['statut'] !== 'actif' || !$ligne['email_verifie']) {
            $this->ecrireCookie('', time() - 3600);
            return false;
        }
        $this->creerJetonSouvenir($ligne['id']);
        return $ligne;
    }

    public function compterJetons($utilisateurId)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM jeton_connexion WHERE utilisateur_id = :utilisateur_id AND expire_le > NOW()');
            $query->execute(['utilisateur_id' => $utilisateurId]);
            return (int) $query->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    // Historique : une ligne par connexion réussie (date, IP, navigateur simplifié)
    public function enregistrerConnexion($utilisateurId, $ip, $userAgent)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('INSERT INTO historique_connexion (utilisateur_id, ip, navigateur) VALUES (:utilisateur_id, :ip, :navigateur)');
            $query->execute(['utilisateur_id' => $utilisateurId, 'ip' => mb_substr($ip, 0, 45), 'navigateur' => $this->navigateurSimplifie($userAgent)]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function readHistorique($utilisateurId, $limite)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM historique_connexion WHERE utilisateur_id = :utilisateur_id ORDER BY date_connexion DESC, id DESC LIMIT :limite');
            $query->bindValue('utilisateur_id', $utilisateurId, PDO::PARAM_INT);
            $query->bindValue('limite', (int) $limite, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // « Mozilla/5.0 (Windows NT 10.0...) ... Edg/131 » devient « Edge sur Windows »
    public function navigateurSimplifie($userAgent)
    {
        $ua = (string) $userAgent;
        $navigateurs = ['Edg/' => 'Edge', 'OPR/' => 'Opera', 'Firefox/' => 'Firefox', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari'];
        $systemes = ['Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'Windows' => 'Windows', 'Mac OS X' => 'Mac', 'Linux' => 'Linux'];
        $navigateur = 'Navigateur inconnu';
        foreach ($navigateurs as $cle => $nom) {
            if (strpos($ua, $cle) !== false) {
                $navigateur = $nom;
                break;
            }
        }
        if ($navigateur === 'Navigateur inconnu' && stripos($ua, 'curl') !== false) {
            $navigateur = 'curl';
        }
        foreach ($systemes as $cle => $nom) {
            if (strpos($ua, $cle) !== false) {
                return $navigateur . ' sur ' . $nom;
            }
        }
        return $navigateur;
    }

    // Déconnexion : supprimer le jeton de cet appareil et le cookie
    public function oublierCetAppareil()
    {
        $selecteur = $this->selecteurCourant();
        if ($selecteur !== null) {
            $db = config::getConnexion();
            try {
                $query = $db->prepare('DELETE FROM jeton_connexion WHERE selecteur = :selecteur');
                $query->execute(['selecteur' => $selecteur]);
            } catch (Exception $e) {
                echo 'Error ' . $e->getMessage();
            }
        }
        if (isset($_COOKIE[self::COOKIE])) {
            $this->ecrireCookie('', time() - 3600);
        }
    }

    // Supprime les jetons de l'utilisateur (sauf, si on le donne, celui de cet appareil). Renvoie le nombre supprimé
    public function supprimerJetonsUtilisateur($utilisateurId, $saufSelecteur = null)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('DELETE FROM jeton_connexion WHERE utilisateur_id = :utilisateur_id AND selecteur <> :selecteur');
            $query->execute(['utilisateur_id' => $utilisateurId, 'selecteur' => $saufSelecteur ?? '']);
            return $query->rowCount();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function enregistrerTentative($email, $ip, $reussie)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('INSERT INTO tentative_connexion (email, ip, reussie) VALUES (:email, :ip, :reussie)');
            $query->execute(['email' => mb_substr($email, 0, 150), 'ip' => $ip, 'reussie' => $reussie ? 1 : 0]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // Échecs des 15 dernières minutes pour un e-mail ou une IP, depuis la dernière connexion réussie
    private function echecs($colonne, $valeur)
    {
        $colonne = $colonne === 'ip' ? 'ip' : 'email';
        $sql = 'SELECT date_tentative FROM tentative_connexion
                WHERE ' . $colonne . ' = :valeur1 AND reussie = 0
                AND date_tentative > DATE_SUB(NOW(), INTERVAL ' . self::MINUTES_BLOCAGE . ' MINUTE)
                AND date_tentative > COALESCE((SELECT MAX(date_tentative) FROM tentative_connexion
                    WHERE ' . $colonne . ' = :valeur2 AND reussie = 1), \'1970-01-01\')
                ORDER BY date_tentative DESC, id DESC';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['valeur1' => $valeur, 'valeur2' => $valeur]);
            return $query->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function nombreEchecs($email, $ip)
    {
        $parEmail = $email === '' ? 0 : count($this->echecs('email', $email));
        return max($parEmail, count($this->echecs('ip', $ip)));
    }

    // 0 si la connexion est permise, sinon le nombre de minutes à attendre
    public function minutesBlocage($email, $ip)
    {
        $attente = 0;
        foreach (['email' => $email, 'ip' => $ip] as $colonne => $valeur) {
            if ($valeur === '') {
                continue;
            }
            $dates = $this->echecs($colonne, $valeur);
            if (count($dates) >= self::MAX_ECHECS) {
                // Débloqué quand le 5e échec le plus récent a plus de 15 minutes
                $fin = strtotime($dates[self::MAX_ECHECS - 1]) + self::MINUTES_BLOCAGE * 60;
                $attente = max($attente, (int) ceil(($fin - time()) / 60));
            }
        }
        return $attente;
    }

    // Captcha simple : une addition aléatoire gardée en session
    public function nouveauCaptcha()
    {
        $_SESSION['captcha'] = [random_int(1, 9), random_int(1, 9)];
        return $_SESSION['captcha'];
    }

    public function verifierCaptcha($reponse)
    {
        $captcha = $_SESSION['captcha'] ?? null;
        unset($_SESSION['captcha']);
        return $captcha !== null && preg_match('/^[0-9]{1,2}$/', trim((string) $reponse)) && (int) $reponse === $captcha[0] + $captcha[1];
    }
}
