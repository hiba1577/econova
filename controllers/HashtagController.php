<?php
require_once __DIR__ . '/../config.php';

class HashtagController
{
    public function normaliser($valeur)
    {
        $valeur = trim(mb_strtolower($valeur));
        $valeur = preg_replace('/^#+/u', '', $valeur);
        $valeur = preg_replace('/[^a-z0-9À-ÿ_-]+/u', '-', $valeur);
        $valeur = trim($valeur, '-');
        return mb_substr($valeur, 0, 80);
    }

    public function extraire($texte)
    {
        preg_match_all('/(?<![\p{L}\p{N}_])#([\p{L}\p{N}][\p{L}\p{N}_-]{1,79})/u', (string) $texte, $matches);
        $hashtags = [];
        foreach ($matches[1] as $match) {
            $normalise = $this->normaliser($match);
            if ($normalise !== '' && !isset($hashtags[$normalise])) $hashtags[$normalise] = $normalise;
        }
        return array_values($hashtags);
    }

    public function synchroniser($articleId, $texte, $hashtagsSupplementaires = [])
    {
        $hashtags = array_merge($this->extraire($texte), $hashtagsSupplementaires);
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $db->prepare('DELETE FROM article_hashtag WHERE article_id = :article_id')
               ->execute(['article_id' => (int) $articleId]);
            foreach ($hashtags as $valeur) {
                $normalise = $this->normaliser($valeur);
                if ($normalise === '') continue;
                $query = $db->prepare('INSERT IGNORE INTO hashtag (nom, nom_normalise) VALUES (:nom, :normalise)');
                $query->execute(['nom' => $normalise, 'normalise' => $normalise]);
                $query = $db->prepare('SELECT id FROM hashtag WHERE nom_normalise = :normalise');
                $query->execute(['normalise' => $normalise]);
                $hashtagId = (int) $query->fetchColumn();
                if ($hashtagId > 0) {
                    $query = $db->prepare('INSERT IGNORE INTO article_hashtag (article_id, hashtag_id) VALUES (:article_id, :hashtag_id)');
                    $query->execute(['article_id' => (int) $articleId, 'hashtag_id' => $hashtagId]);
                }
            }
            $db->commit();
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Synchronisation hashtags : ' . $e->getMessage());
            return false;
        }
    }

    public function lireArticle($articleId)
    {
        $query = config::getConnexion()->prepare(
            'SELECT h.* FROM hashtag h
             JOIN article_hashtag ah ON ah.hashtag_id = h.id
             WHERE ah.article_id = :article_id
             ORDER BY h.nom_normalise'
        );
        $query->execute(['article_id' => (int) $articleId]);
        return $query->fetchAll();
    }

    public function populaires($limite = 10)
    {
        $query = config::getConnexion()->prepare(
            'SELECT h.nom_normalise, COUNT(DISTINCT ah.article_id) AS total
             FROM hashtag h
             JOIN article_hashtag ah ON ah.hashtag_id = h.id
             JOIN article a ON a.id = ah.article_id
             WHERE a.statut = :statut
             GROUP BY h.id, h.nom_normalise
             ORDER BY total DESC, h.nom_normalise ASC
             LIMIT :limite'
        );
        $query->bindValue('statut', 'visible');
        $query->bindValue('limite', (int) $limite, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }
}
