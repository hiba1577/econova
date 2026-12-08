<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Commentaire.php';

class CommentaireController
{
    const MOTS_INTERDITS = ['arnaque', 'spam'];

    public function readCommentairesByArticle($articleId)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare(
                'SELECT c.*, u.prenom, u.nom
                 FROM commentaire c
                 LEFT JOIN utilisateur u ON u.id = c.utilisateur_id
                 WHERE c.article_id = :article_id AND c.statut = :statut
                 ORDER BY c.date_commentaire DESC'
            );
            $requete->execute(['article_id' => (int) $articleId, 'statut' => 'visible']);
            return $requete->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function getCommentaireById($id)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare('SELECT * FROM commentaire WHERE id = :id');
            $requete->execute(['id' => (int) $id]);
            return $requete->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Create(Commentaire $c)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare(
                'INSERT INTO commentaire (article_id, utilisateur_id, contenu, signale, statut)
                 VALUES (:article_id, :utilisateur_id, :contenu, :signale, :statut)'
            );
            $requete->execute([
                'article_id' => $c->getArticleId(),
                'utilisateur_id' => $c->getUtilisateurId(),
                'contenu' => $c->getContenu(),
                'signale' => $c->getSignale(),
                'statut' => $c->getStatut()
            ]);
            return (int) $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function derniereDateCommentaire($utilisateurId)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare(
                'SELECT date_commentaire FROM commentaire
                 WHERE utilisateur_id = :utilisateur_id
                 ORDER BY date_commentaire DESC, id DESC
                 LIMIT 1'
            );
            $requete->execute(['utilisateur_id' => (int) $utilisateurId]);
            $date = $requete->fetchColumn();
            return $date === false ? null : $date;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return null;
        }
    }

    public function signaler($id, $utilisateurId)
    {
        $commentaire = $this->getCommentaireById($id);
        if (!$commentaire || (int) $commentaire['utilisateur_id'] === (int) $utilisateurId) {
            return false;
        }

        $db = config::getConnexion();
        try {
            $requete = $db->prepare('UPDATE commentaire SET signale = 1 WHERE id = :id');
            return $requete->execute(['id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function masquer($id)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare('UPDATE commentaire SET statut = :statut WHERE id = :id');
            return $requete->execute(['statut' => 'masque', 'id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function rendreVisible($id)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare(
                'UPDATE commentaire SET statut = :statut, signale = 0 WHERE id = :id'
            );
            return $requete->execute(['statut' => 'visible', 'id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function ignorerSignalement($id)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare('UPDATE commentaire SET signale = 0 WHERE id = :id');
            return $requete->execute(['id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Delete($id)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare('DELETE FROM commentaire WHERE id = :id');
            return $requete->execute(['id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function readCommentairesAdmin($filtre = 'tous')
    {
        $filtres = [
            'tous' => '',
            'signales' => ' AND c.signale = 1',
            'masques' => ' AND c.statut = "masque"'
        ];
        if (!isset($filtres[$filtre])) {
            $filtre = 'tous';
        }

        $sql = 'SELECT c.*, u.prenom, u.nom, a.titre AS article_titre
                FROM commentaire c
                LEFT JOIN utilisateur u ON u.id = c.utilisateur_id
                LEFT JOIN article a ON a.id = c.article_id
                WHERE 1 = 1' . $filtres[$filtre] . '
                ORDER BY c.signale DESC, c.date_commentaire DESC';

        $db = config::getConnexion();
        try {
            $requete = $db->prepare($sql);
            $requete->execute();
            return $requete->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function compterSignales()
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare('SELECT COUNT(*) FROM commentaire WHERE signale = :signale');
            $requete->execute(['signale' => 1]);
            return (int) $requete->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function compterTousCommentaires()
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare('SELECT COUNT(*) FROM commentaire');
            $requete->execute();
            return (int) $requete->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function valider($donnees)
    {
        $erreurs = [];
        $contenu = trim($donnees['contenu'] ?? '');
        if ($contenu === '') {
            $erreurs['contenu'] = 'Le commentaire est obligatoire.';
        } elseif (mb_strlen($contenu) < 3 || mb_strlen($contenu) > 1000) {
            $erreurs['contenu'] = 'Le commentaire doit contenir de 3 à 1 000 caractères.';
        }
        return $erreurs;
    }

    public function spamBloque($utilisateurId)
    {
        $date = $this->derniereDateCommentaire($utilisateurId);
        return $date !== null && strtotime($date) > time() - 10;
    }

    public function peutCommenterRapidement($utilisateurId)
    {
        return !$this->spamBloque($utilisateurId);
    }

    public function contientMotInterdit($contenu)
    {
        $contenu = mb_strtolower($contenu);
        foreach (self::MOTS_INTERDITS as $mot) {
            if (mb_stripos($contenu, $mot) !== false) {
                return true;
            }
        }
        return false;
    }
}
