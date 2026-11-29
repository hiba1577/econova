<?php
require_once __DIR__ . '/../config.php';

// Sécurité de la connexion : tentatives (force brute)
class ConnexionController
{
    const MAX_ECHECS = 5;
    const SEUIL_CAPTCHA = 3;
    const MINUTES_BLOCAGE = 15;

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
