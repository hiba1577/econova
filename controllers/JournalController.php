<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/JournalAdmin.php';

// Journal d'audit : chaque action d'un administrateur sur un compte
class JournalController
{
    const ACTIONS = [
        'ajout' => 'Ajout',
        'modification' => 'Modification',
        'suppression' => 'Suppression',
        'blocage' => 'Blocage',
        'deblocage' => 'Déblocage',
        'role' => 'Changement de rôle',
        'export' => 'Export CSV'
    ];

    public function Create(JournalAdmin $entree)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('INSERT INTO journal_admin (admin_id, action, cible_id, details) VALUES (:admin_id, :action, :cible_id, :details)');
            $query->execute([
                'admin_id' => $entree->getAdminId(),
                'action' => $entree->getAction(),
                'cible_id' => $entree->getCibleId(),
                'details' => mb_substr($entree->getDetails(), 0, 255)
            ]);
            return $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // Raccourci : l'admin est celui de la session
    public function ajouter($action, $cibleId, $details)
    {
        return $this->Create(new JournalAdmin(null, $_SESSION['user']['id'], $action, $cibleId, $details));
    }

    // Décrit un compte dans le journal (il reste lisible même si le compte est supprimé ensuite)
    public function decrire($utilisateur)
    {
        return $utilisateur['prenom'] . ' ' . $utilisateur['nom'] . ' (' . $utilisateur['email'] . ')';
    }

    public function readJournal($action = '', $du = '', $au = '', $limite = 200)
    {
        $sql = 'SELECT j.*, a.prenom AS admin_prenom, a.nom AS admin_nom
                FROM journal_admin j
                LEFT JOIN utilisateur a ON a.id = j.admin_id
                WHERE 1 = 1';
        $params = [];
        if ($action !== '') {
            $sql .= ' AND j.action = :action';
            $params['action'] = $action;
        }
        if ($du !== '') {
            $sql .= ' AND j.date_action >= :du';
            $params['du'] = $du . ' 00:00:00';
        }
        if ($au !== '') {
            $sql .= ' AND j.date_action <= :au';
            $params['au'] = $au . ' 23:59:59';
        }
        $sql .= ' ORDER BY j.date_action DESC, j.id DESC LIMIT :limite';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            foreach ($params as $cle => $valeur) {
                $query->bindValue($cle, $valeur);
            }
            $query->bindValue('limite', (int) $limite, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    private function dateValide($valeur)
    {
        $date = DateTime::createFromFormat('!Y-m-d', $valeur);
        return $date && $date->format('Y-m-d') === $valeur;
    }

    public function validerFiltres($action, $du, $au)
    {
        $erreurs = [];
        if ($action !== '' && !isset(self::ACTIONS[$action])) {
            $erreurs['action'] = 'Action inconnue.';
        }
        if ($du !== '' && !$this->dateValide($du)) {
            $erreurs['du'] = 'Date invalide.';
        }
        if ($au !== '' && !$this->dateValide($au)) {
            $erreurs['au'] = 'Date invalide.';
        } elseif ($du !== '' && $au !== '' && empty($erreurs['du']) && $au < $du) {
            $erreurs['au'] = 'La date de fin doit être après la date de début.';
        }
        return $erreurs;
    }
}
