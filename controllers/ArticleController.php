<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Article.php';

class ArticleController
{
    const PAR_PAGE = 6;
    // mettre ['professionnel','admin'] quand l'équipe valide le rôle
    const ROLES_PUBLICATION = null;

    public function readArticles($recherche = '', $page = 1)
    {
        $sql = 'SELECT a.*, u.prenom, u.nom, COUNT(c.id) AS nb_commentaires
                FROM article a
                LEFT JOIN utilisateur u ON u.id = a.auteur_id
                LEFT JOIN commentaire c ON c.article_id = a.id AND c.statut = :statut';
        $parametres = ['statut' => 'visible'];
        if (trim($recherche) !== '') {
            $sql .= ' WHERE a.titre LIKE :q1 OR a.contenu LIKE :q2';
            $recherche = '%' . trim($recherche) . '%';
            $parametres['q1'] = $recherche;
            $parametres['q2'] = $recherche;
        }
        $sql .= ' GROUP BY a.id ORDER BY a.date_publication DESC LIMIT :limite OFFSET :offset';

        $page = max(1, (int) $page);
        $limite = self::PAR_PAGE;
        $offset = ($page - 1) * $limite;
        $db = config::getConnexion();
        try {
            $requete = $db->prepare($sql);
            foreach ($parametres as $cle => $valeur) {
                $requete->bindValue($cle, $valeur);
            }
            $requete->bindValue('limite', $limite, PDO::PARAM_INT);
            $requete->bindValue('offset', $offset, PDO::PARAM_INT);
            $requete->execute();
            return $requete->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function compterArticles($recherche = '')
    {
        $sql = 'SELECT COUNT(*) FROM article';
        $parametres = [];
        if (trim($recherche) !== '') {
            $sql .= ' WHERE titre LIKE :q1 OR contenu LIKE :q2';
            $recherche = '%' . trim($recherche) . '%';
            $parametres = ['q1' => $recherche, 'q2' => $recherche];
        }

        $db = config::getConnexion();
        try {
            $requete = $db->prepare($sql);
            $requete->execute($parametres);
            return (int) $requete->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function getArticleById($id)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare(
                'SELECT a.*, u.prenom, u.nom
                 FROM article a LEFT JOIN utilisateur u ON u.id = a.auteur_id
                 WHERE a.id = :id'
            );
            $requete->execute(['id' => (int) $id]);
            return $requete->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function readArticlesByAuteur($auteurId)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare(
                'SELECT a.*, COUNT(c.id) AS nb_commentaires
                 FROM article a
                 LEFT JOIN commentaire c ON c.article_id = a.id AND c.statut = :statut
                 WHERE a.auteur_id = :auteur_id
                 GROUP BY a.id
                 ORDER BY a.date_publication DESC'
            );
            $requete->execute(['statut' => 'visible', 'auteur_id' => (int) $auteurId]);
            return $requete->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function Create(Article $a)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare(
                'INSERT INTO article (auteur_id, titre, contenu)
                 VALUES (:auteur_id, :titre, :contenu)'
            );
            $requete->execute([
                'auteur_id' => $a->getAuteurId(),
                'titre' => $a->getTitre(),
                'contenu' => $a->getContenu()
            ]);
            return (int) $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Update(Article $a, $id)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare(
                'UPDATE article SET titre = :titre, contenu = :contenu,
                 date_modification = NOW() WHERE id = :id'
            );
            return $requete->execute([
                'titre' => $a->getTitre(),
                'contenu' => $a->getContenu(),
                'id' => (int) $id
            ]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Delete($id)
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare('DELETE FROM article WHERE id = :id');
            return $requete->execute(['id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function valider($donnees)
    {
        $erreurs = [];
        $titre = trim($donnees['titre'] ?? '');
        $contenu = trim($donnees['contenu'] ?? '');
        if ($titre === '') {
            $erreurs['titre'] = 'Le titre est obligatoire.';
        } elseif (mb_strlen($titre) < 5 || mb_strlen($titre) > 150) {
            $erreurs['titre'] = 'Le titre doit contenir de 5 à 150 caractères.';
        }
        if ($contenu === '') {
            $erreurs['contenu'] = 'Le contenu est obligatoire.';
        } elseif (mb_strlen($contenu) < 30 || mb_strlen($contenu) > 10000) {
            $erreurs['contenu'] = 'Le contenu doit contenir de 30 à 10 000 caractères.';
        }
        return $erreurs;
    }

    public function peutModifier($article, $utilisateur)
    {
        if (!$article || !$utilisateur) {
            return false;
        }
        return (int) $utilisateur['id'] === (int) $article['auteur_id']
            || $utilisateur['role'] === 'admin';
    }

    public function peutPublier($utilisateur)
    {
        if (!$utilisateur) {
            return false;
        }
        if (self::ROLES_PUBLICATION === null) {
            return true;
        }
        return in_array($utilisateur['role'] ?? '', self::ROLES_PUBLICATION, true);
    }

    public function extrait($contenu, $longueur = 160)
    {
        $texte = trim(preg_replace('/\s+/', ' ', strip_tags($contenu)));
        $longueur = max(0, (int) $longueur);
        if ($longueur === 0) {
            return '';
        }
        if (mb_strlen($texte) <= $longueur) {
            return $texte;
        }
        return rtrim(mb_substr($texte, 0, $longueur - 1)) . '…';
    }

    public function compterCommentairesSignales()
    {
        $db = config::getConnexion();
        try {
            $requete = $db->prepare(
                'SELECT COUNT(*) FROM commentaire WHERE signale = :signale AND statut = :statut'
            );
            $requete->execute(['signale' => 1, 'statut' => 'visible']);
            return (int) $requete->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function compterCommentaires()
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

    public function compterArticlesAdmin()
    {
        return $this->compterArticles();
    }
}
