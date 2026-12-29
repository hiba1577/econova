<?php
require_once __DIR__ . '/../lib/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

class EmailController
{
    private $config;
    private $derniereErreur = '';

    public function __construct()
    {
        $fichier = __DIR__ . '/../config-mail.php';
        $this->config = is_file($fichier) ? require $fichier : null;
    }

    // L'envoi n'est activé que si la configuration l'autorise explicitement.
    public function estConfigure()
    {
        return is_array($this->config) && !empty($this->config['actif']);
    }

    // Les liens sont construits avec l'adresse de la configuration, jamais avec l'en-tête Host de la requête
    public function urlSite()
    {
        return rtrim($this->config['url_site'] ?? 'http://localhost/vivora', '/');
    }

    public function envoyer($destinataire, $nom, $sujet, $html, $texte)
    {
        if (!$this->estConfigure()) {
            $this->journaliserLienDeveloppement($destinataire, $sujet, $texte);
            $this->derniereErreur = 'Envoi désactivé ou configuration absente.';
            return false;
        }
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = $this->config['hote'];
            $mail->Port = (int) $this->config['port'];
            $mail->SMTPAuth = true;
            $mail->SMTPSecure = $this->config['securite'] === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Username = $this->config['utilisateur'];
            $mail->Password = $this->config['mot_de_passe'];
            $mail->CharSet = 'UTF-8';
            $mail->setLanguage('fr', __DIR__ . '/../lib/PHPMailer/language/');
            $mail->setFrom($this->config['expediteur'], $this->config['nom_expediteur']);
            $mail->addAddress($destinataire, $nom);
            $mail->isHTML(true);
            $mail->Subject = $sujet;
            $mail->Body = $html;
            $mail->AltBody = $texte;
            $mail->send();
            return true;
        } catch (Exception $e) {
            $this->derniereErreur = $this->nettoyerErreur($mail->ErrorInfo ?: $e->getMessage());
            $this->journaliser('ECHEC | ' . $this->derniereErreur);
            return false;
        }
    }

    public function derniereErreur()
    {
        return $this->derniereErreur;
    }

    private function nettoyerErreur($erreur)
    {
        $motDePasse = (string) ($this->config['mot_de_passe'] ?? '');
        if ($motDePasse !== '') {
            $erreur = str_replace($motDePasse, '[masqué]', (string) $erreur);
        }
        $erreur = preg_replace('/([?&]token=)[^&\\s]+/i', '$1[masqué]', $erreur);
        return trim(preg_replace('/[\\r\\n]+/', ' ', $erreur));
    }

    private function journaliser($message)
    {
        $dossier = __DIR__ . '/../logs';
        if (!is_dir($dossier)) {
            @mkdir($dossier, 0775, true);
        }
        @file_put_contents($dossier . '/mail.log', date('c') . ' | ' . $message . "\n", FILE_APPEND | LOCK_EX);
    }

    private function journaliserLienDeveloppement($destinataire, $sujet, $texte)
    {
        preg_match('/https?:\\/\\/\\S+/', (string) $texte, $match);
        $this->journaliser('ENVOI DÉSACTIVÉ | ' . filter_var($destinataire, FILTER_SANITIZE_EMAIL) . ' | ' . $sujet . ' | ' . ($match[0] ?? 'Lien indisponible'));
    }

    // Envoie le lien; aucune URL ou jeton n'est conservé pour l'affichage.
    public function envoyerLien($destinataire, $nom, $sujet, $introduction, $texteBouton, $lien, $validite)
    {
        if (!$this->estConfigure()) {
            $this->journaliserLienDeveloppement($destinataire, $sujet, $lien);
            $this->derniereErreur = 'Envoi désactivé ou configuration absente.';
            return false;
        }
        $lienHtml = htmlspecialchars($lien);
        $html = '<div style="font-family:Arial,sans-serif;max-width:560px;color:#123B3A">'
            . '<h2 style="color:#1F7A72">Vivora</h2>'
            . '<p>Bonjour ' . htmlspecialchars($nom) . ',</p>'
            . '<p>' . htmlspecialchars($introduction) . '</p>'
            . '<p><a href="' . $lienHtml . '" style="display:inline-block;background:#1F7A72;color:#fff;padding:12px 20px;border-radius:6px;text-decoration:none">' . htmlspecialchars($texteBouton) . '</a></p>'
            . '<p style="font-size:13px">Ce lien est valable ' . htmlspecialchars($validite) . ' et ne sert qu\'une fois. Si vous n\'êtes pas à l\'origine de cette demande, ignorez cet e-mail.</p>'
            . '<p style="font-size:13px">Lien : ' . $lienHtml . '</p></div>';
        $texte = "Bonjour $nom,\n\n$introduction\n\n$lien\n\nCe lien est valable $validite et ne sert qu'une fois.";
        return $this->envoyer($destinataire, $nom, $sujet, $html, $texte);
    }
}
