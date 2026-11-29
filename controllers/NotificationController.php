<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Notification.php';

class NotificationController
{
    public function readNotificationsByUtilisateur($utilisateurId)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM notification WHERE utilisateur_id = :utilisateur_id ORDER BY date_creation DESC, id DESC');
            $query->execute(['utilisateur_id' => $utilisateurId]);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function compterNonLues($utilisateurId)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM notification WHERE utilisateur_id = :utilisateur_id AND lu = 0');
            $query->execute(['utilisateur_id' => $utilisateurId]);
            return (int) $query->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function Create(Notification $notification)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('INSERT INTO notification (utilisateur_id, message, lu) VALUES (:utilisateur_id, :message, :lu)');
            $query->execute([
                'utilisateur_id' => $notification->getUtilisateurId(),
                'message' => $notification->getMessage(),
                'lu' => $notification->getLu()
            ]);
            return $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function marquerToutLu($utilisateurId)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE notification SET lu = 1 WHERE utilisateur_id = :utilisateur_id AND lu = 0');
            $query->execute(['utilisateur_id' => $utilisateurId]);
            return $query->rowCount();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Delete($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('DELETE FROM notification WHERE id = :id');
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // Message envoyé au donateur quand l'admin change le statut de son don
    public function messageStatutDon($don, $detail, $statut)
    {
        $actions = ['valide' => 'a été validé', 'refuse' => 'a été refusé', 'recu' => 'a été reçu par le partenaire'];
        if (!isset($actions[$statut])) {
            return null;
        }
        $message = 'Votre don « ' . $detail . ' » du ' . date('d/m/Y', strtotime($don['date_don'])) . ' à ' . $don['partenaire_nom'] . ' ' . $actions[$statut] . '.';
        if ($statut === 'valide' || $statut === 'recu') {
            $message .= ' Merci pour votre générosité !';
        }
        return $message;
    }
}
