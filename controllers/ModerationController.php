<?php
require_once __DIR__ . '/../config.php';

class ModerationController
{
    public function analyser($contenu)
    {
        $contenu = trim((string) $contenu);
        $score = 0;
        $motifs = [];
        $contenuLower = mb_strtolower($contenu);

        if (preg_match_all('/https?:\/\/|www\./i', $contenu, $links) && count($links[0]) > 2) {
            $score += 20; $motifs[] = 'plusieurs liens';
        }
        if (strlen(preg_replace('/[^\s]/u', '', $contenu)) > 0) {
            $specialChars = preg_match_all('/[^a-zA-Z0-9À-ÿ\s]/u', $contenu);
            if ($specialChars !== false && mb_strlen($contenu) > 20 && $specialChars / mb_strlen($contenu) > 0.35) {
                $score += 15; $motifs[] = 'trop de caractères spéciaux';
            }
        }

        $mots = preg_split('/\s+/u', $contenuLower, -1, PREG_SPLIT_NO_EMPTY);
        if (count($mots) >= 4) {
            $frequences = array_count_values($mots);
            if (max($frequences) >= 4) { $score += 20; $motifs[] = 'contenu répétitif'; }
        }

        $db = config::getConnexion();
        $query = $db->query('SELECT mot, points FROM mots_interdits WHERE actif = 1');
        foreach ($query->fetchAll() as $regle) {
            if ($regle['mot'] !== '' && mb_stripos($contenuLower, mb_strtolower($regle['mot'])) !== false) {
                $score += (int) $regle['points'];
                $motifs[] = 'mot interdit : ' . $regle['mot'];
            }
        }

        $score = min(100, $score);
        $motifs = array_values(array_unique($motifs));
        $statut = 'visible';
        if ($score >= 60) $statut = 'en_attente';
        elseif ($score >= 30) $statut = 'en_attente';
        return ['score' => $score, 'statut' => $statut, 'motif' => implode('; ', $motifs)];
    }

    public function verifierFrequence($utilisateurId, $table, $colonneUtilisateur)
    {
        $tables = ['article' => 'date_publication', 'commentaire' => 'date_commentaire'];
        if (!isset($tables[$table])) return ['score' => 0, 'motif' => ''];
        $db = config::getConnexion();
        $query = $db->prepare('SELECT COUNT(*) FROM `' . $table . '` WHERE `' . $colonneUtilisateur . '` = :id AND `' . $tables[$table] . '` > DATE_SUB(NOW(), INTERVAL 10 SECOND)');
        $query->execute(['id' => (int) $utilisateurId]);
        if ((int) $query->fetchColumn() > 0) return ['score' => 25, 'motif' => 'soumission trop rapide'];
        return ['score' => 0, 'motif' => ''];
    }

    public function identiqueRecent($utilisateurId, $contenu, $table)
    {
        $tables = ['article' => 'contenu', 'commentaire' => 'contenu'];
        if (!isset($tables[$table])) return false;
        $db = config::getConnexion();
        $userColumn = $table === 'article' ? 'auteur_id' : 'utilisateur_id';
        $query = $db->prepare('SELECT COUNT(*) FROM `' . $table . '` WHERE `' . $userColumn . '` = :id AND `' . $tables[$table] . '` = :contenu');
        $query->execute(['id' => (int) $utilisateurId, 'contenu' => trim($contenu)]);
        return (int) $query->fetchColumn() > 0;
    }

    public function mots($recherche = '')
    {
        $sql = 'SELECT * FROM mots_interdits';
        $params = [];
        if (trim($recherche) !== '') {
            $sql .= ' WHERE mot LIKE :q';
            $params['q'] = '%' . trim($recherche) . '%';
        }
        $sql .= ' ORDER BY mot';
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function ajouterMot($mot, $points)
    {
        $mot = mb_strtolower(trim($mot), 'UTF-8');
        $points = max(1, min(100, (int) $points));
        if ($mot === '' || mb_strlen($mot) > 100) return false;
        $query = config::getConnexion()->prepare(
            'INSERT INTO mots_interdits (mot, points) VALUES (:mot, :points)
             ON DUPLICATE KEY UPDATE points = VALUES(points), actif = 1'
        );
        return $query->execute(['mot' => $mot, 'points' => $points]);
    }

    public function modifierMot($id, $mot, $points)
    {
        $mot = mb_strtolower(trim($mot), 'UTF-8');
        if ($mot === '' || mb_strlen($mot) > 100) return false;
        $query = config::getConnexion()->prepare('UPDATE mots_interdits SET mot = :mot, points = :points WHERE id = :id');
        return $query->execute(['mot' => $mot, 'points' => max(1, min(100, (int) $points)), 'id' => (int) $id]);
    }

    public function supprimerMot($id)
    {
        $query = config::getConnexion()->prepare('DELETE FROM mots_interdits WHERE id = :id');
        return $query->execute(['id' => (int) $id]);
    }

    public function enregistrerHistorique($type, $id, $ancien, $nouveau, $adminId, $motif)
    {
        $query = config::getConnexion()->prepare(
            'INSERT INTO historique_moderation (cible_type, cible_id, ancien_statut, nouveau_statut, admin_id, motif)
             VALUES (:type, :id, :ancien, :nouveau, :admin_id, :motif)'
        );
        return $query->execute([
            'type' => $type,
            'id' => (int) $id,
            'ancien' => $ancien,
            'nouveau' => $nouveau,
            'admin_id' => $adminId ? (int) $adminId : null,
            'motif' => mb_substr((string) $motif, 0, 255)
        ]);
    }
}
