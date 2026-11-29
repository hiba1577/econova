<?php
require_once __DIR__ . '/../lib/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../lib/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../lib/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

class EmailController
{
    private $config;

    public function __construct()
    {
        $fichier = __DIR__ . '/../config-mail.php';
        $this->config = is_file($fichier) ? require $fichier : null;
    }

    // Faux tant que config-mail.php n'existe pas ou que 'actif' vaut false : c'est le mode démo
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
            error_log('Vivora - envoi d\'e-mail impossible : ' . $mail->ErrorInfo);
            return false;
        }
    }

    // Envoie le lien par e-mail, ou le garde pour l'alerte « Mode démo » si l'envoi n'est pas configuré
    public function envoyerLien($destinataire, $nom, $sujet, $introduction, $texteBouton, $lien, $validite)
    {
        if (!$this->estConfigure()) {
            $_SESSION['lien_demo'] = ['texte' => $sujet, 'lien' => $lien];
            return true;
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
