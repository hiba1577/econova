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
            $query = $db->prepare('INSERT INTO notification (utilisateur_id, message, lu, lien) VALUES (:utilisateur_id, :message, :lu, :lien)');
            $query->execute([
                'utilisateur_id' => $notification->getUtilisateurId(),
                'message' => $notification->getMessage(),
                'lu' => $notification->getLu(),
                'lien' => $notification->getLien()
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

    // ---- Ajouts du Module 5 (Communauté) ----

    // Dernières notifications d'un utilisateur
    public function lire($utilisateurId, $limite = 10)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM notification WHERE utilisateur_id = :id ORDER BY date_creation DESC, id DESC LIMIT :limite');
            $query->bindValue('id', (int) $utilisateurId, PDO::PARAM_INT);
            $query->bindValue('limite', (int) $limite, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function marquerLue($id, $utilisateurId)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE notification SET lu = 1 WHERE id = :id AND utilisateur_id = :utilisateur_id');
            return $query->execute(['id' => (int) $id, 'utilisateur_id' => (int) $utilisateurId]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function marquerToutesLues($utilisateurId)
    {
        return $this->marquerToutLu($utilisateurId) !== false;
    }
}
