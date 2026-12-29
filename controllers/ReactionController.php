<?php
require_once __DIR__ . '/../config.php';

class ReactionController
{
    const ARTICLE_TYPES = ['jaime', 'jadore', 'interessant', 'soutien'];
    const COMMENT_TYPES = ['jaime', 'jadore', 'bravo', 'utile'];

    private function tableExiste($table)
    {
        $tables = ['reaction_article', 'reaction_commentaire'];
        if (!in_array($table, $tables, true)) return false;
        $stmt = config::getConnexion()->prepare(
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :table'
        );
        $stmt->execute(['table' => $table]);
        return (int) $stmt->fetchColumn() === 1;
    }

    public function toggleArticle($articleId, $utilisateurId, $type)
    {
        if (!$this->tableExiste('reaction_article') ||
            !in_array($type, self::ARTICLE_TYPES, true)) return false;
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $query = $db->prepare('SELECT type_reaction FROM reaction_article WHERE article_id = :article_id AND utilisateur_id = :utilisateur_id');
            $query->execute(['article_id' => (int) $articleId, 'utilisateur_id' => (int) $utilisateurId]);
            $actuelle = $query->fetchColumn();

            if ($actuelle === $type) {
                $query = $db->prepare('DELETE FROM reaction_article WHERE article_id = :article_id AND utilisateur_id = :utilisateur_id');
                $query->execute(['article_id' => (int) $articleId, 'utilisateur_id' => (int) $utilisateurId]);
            } else {
                $query = $db->prepare(
                    'INSERT INTO reaction_article (article_id, utilisateur_id, type_reaction)
                     VALUES (:article_id, :utilisateur_id, :type_reaction)
                     ON DUPLICATE KEY UPDATE type_reaction = VALUES(type_reaction), date_reaction = NOW()'
                );
                $query->execute(['article_id' => (int) $articleId, 'utilisateur_id' => (int) $utilisateurId, 'type_reaction' => $type]);
            }
            $db->commit();
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Réaction article : ' . $e->getMessage());
            return false;
        }
    }

    public function toggleCommentaire($commentaireId, $utilisateurId, $type)
    {
        if (!$this->tableExiste('reaction_commentaire') ||
            !in_array($type, self::COMMENT_TYPES, true)) return false;
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $query = $db->prepare('SELECT type_reaction FROM reaction_commentaire WHERE commentaire_id = :commentaire_id AND utilisateur_id = :utilisateur_id');
            $query->execute(['commentaire_id' => (int) $commentaireId, 'utilisateur_id' => (int) $utilisateurId]);
            $actuelle = $query->fetchColumn();

            if ($actuelle === $type) {
                $query = $db->prepare('DELETE FROM reaction_commentaire WHERE commentaire_id = :commentaire_id AND utilisateur_id = :utilisateur_id');
                $query->execute(['commentaire_id' => (int) $commentaireId, 'utilisateur_id' => (int) $utilisateurId]);
            } else {
                $query = $db->prepare(
                    'INSERT INTO reaction_commentaire (commentaire_id, utilisateur_id, type_reaction)
                     VALUES (:commentaire_id, :utilisateur_id, :type_reaction)
                     ON DUPLICATE KEY UPDATE type_reaction = VALUES(type_reaction), date_reaction = NOW()'
                );
                $query->execute(['commentaire_id' => (int) $commentaireId, 'utilisateur_id' => (int) $utilisateurId, 'type_reaction' => $type]);
            }
            $db->commit();
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Réaction commentaire : ' . $e->getMessage());
            return false;
        }
    }

    public function compteArticle($articleId)
    {
        if (!$this->tableExiste('reaction_article')) return ['total' => 0, 'par_type' => [], 'personnelle' => null];
        $db = config::getConnexion();
        $query = $db->prepare('SELECT type_reaction, COUNT(*) AS total FROM reaction_article WHERE article_id = :id GROUP BY type_reaction');
        $query->execute(['id' => (int) $articleId]);
        $parType = [];
        foreach ($query->fetchAll() as $ligne) $parType[$ligne['type_reaction']] = (int) $ligne['total'];
        return ['total' => array_sum($parType), 'par_type' => $parType, 'personnelle' => null];
    }

    public function compteCommentaire($commentaireId)
    {
        if (!$this->tableExiste('reaction_commentaire')) return ['total' => 0, 'par_type' => [], 'personnelle' => null];
        $db = config::getConnexion();
        $query = $db->prepare('SELECT type_reaction, COUNT(*) AS total FROM reaction_commentaire WHERE commentaire_id = :id GROUP BY type_reaction');
        $query->execute(['id' => (int) $commentaireId]);
        $parType = [];
        foreach ($query->fetchAll() as $ligne) $parType[$ligne['type_reaction']] = (int) $ligne['total'];
        return ['total' => array_sum($parType), 'par_type' => $parType, 'personnelle' => null];
    }

    public function personnelleArticle($articleId, $utilisateurId)
    {
        if (!$utilisateurId || !$this->tableExiste('reaction_article')) return null;
        $query = config::getConnexion()->prepare('SELECT type_reaction FROM reaction_article WHERE article_id = :article_id AND utilisateur_id = :utilisateur_id');
        $query->execute(['article_id' => (int) $articleId, 'utilisateur_id' => (int) $utilisateurId]);
        $type = $query->fetchColumn();
        return $type === false ? null : $type;
    }

    public function personnelleCommentaire($commentaireId, $utilisateurId)
    {
        if (!$utilisateurId || !$this->tableExiste('reaction_commentaire')) return null;
        $query = config::getConnexion()->prepare('SELECT type_reaction FROM reaction_commentaire WHERE commentaire_id = :commentaire_id AND utilisateur_id = :utilisateur_id');
        $query->execute(['commentaire_id' => (int) $commentaireId, 'utilisateur_id' => (int) $utilisateurId]);
        $type = $query->fetchColumn();
        return $type === false ? null : $type;
    }

    public function compterToutesReactions()
    {
        $total = 0;
        foreach (['reaction_article', 'reaction_commentaire'] as $table) {
            if ($this->tableExiste($table)) {
                $total += (int) config::getConnexion()->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
            }
        }
        return $total;
    }
}
