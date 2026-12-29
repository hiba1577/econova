<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Article.php';

class ArticleController
{
    const PAR_PAGE = 6;
    // mettre ['professionnel','admin'] quand l'équipe valide le rôle
    const ROLES_PUBLICATION = null;

    public function readArticles($recherche = '', $page = 1, $tri = 'recent')
    {
        $sql = 'SELECT a.*, u.prenom, u.nom, COUNT(c.id) AS nb_commentaires
                FROM article a
                LEFT JOIN utilisateur u ON u.id = a.auteur_id
                LEFT JOIN commentaire c ON c.article_id = a.id AND c.statut = :statut
                WHERE a.statut = "visible"';
        $parametres = ['statut' => 'visible'];
        if (trim($recherche) !== '') {
            $sql .= ' AND (a.titre LIKE :q1 OR a.contenu LIKE :q2)';
            $recherche = '%' . trim($recherche) . '%';
            $parametres['q1'] = $recherche;
            $parametres['q2'] = $recherche;
        }
        $sql .= ' GROUP BY a.id';
        if ($tri === 'titre') {
            $sql .= ' ORDER BY a.titre ASC';
        } elseif ($tri === 'commentaires') {
            $sql .= ' ORDER BY nb_commentaires DESC, a.date_publication DESC';
        } else {
            $sql .= ' ORDER BY a.date_publication DESC';
        }
        $sql .= ' LIMIT :limite OFFSET :offset';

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
        $sql = 'SELECT COUNT(*) FROM article WHERE statut = "visible"';
        $parametres = [];
        if (trim($recherche) !== '') {
            $sql .= ' AND (titre LIKE :q1 OR contenu LIKE :q2)';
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

    public function compterReactions()
    {
        require_once __DIR__ . '/ReactionController.php';
        return (new ReactionController())->compterToutesReactions();
    }

    public function articlesPopulaires($limite = 5)
    {
        $db = config::getConnexion();
        $sql = 'SELECT a.*, u.prenom, u.nom,
                       COUNT(DISTINCT c.id) AS nb_commentaires
                FROM article a
                LEFT JOIN utilisateur u ON u.id = a.auteur_id
                LEFT JOIN commentaire c ON c.article_id = a.id AND c.statut = "visible"
                GROUP BY a.id
                ORDER BY nb_commentaires DESC, a.date_publication DESC
                LIMIT :limite';
        $query = $db->prepare($sql);
        $query->bindValue('limite', (int) $limite, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }

    public function signaler($articleId, $utilisateurId, $motif)
    {
        $motif = trim($motif);
        if ($motif === '' || mb_strlen($motif) > 255) return false;
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                'INSERT INTO signalement_article (article_id, utilisateur_id, motif)
                 VALUES (:article_id, :utilisateur_id, :motif)
                 ON DUPLICATE KEY UPDATE motif = VALUES(motif), date_signalement = NOW(), statut = "nouveau"'
            );
            return $query->execute([
                'article_id' => (int) $articleId,
                'utilisateur_id' => (int) $utilisateurId,
                'motif' => $motif
            ]);
        } catch (Exception $e) {
            error_log('Signalement article : ' . $e->getMessage());
            return false;
        }
    }

    public function enregistrerPublicationAvancee($auteurId, $titre, $contenu, $categorie, $statut = 'visible', $dateProgrammee = null)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                'INSERT INTO article (auteur_id, titre, contenu, categorie, statut, date_programmee, score_spam, motif_detection)
                 VALUES (:auteur_id, :titre, :contenu, :categorie, :statut, :date_programmee, :score_spam, :motif_detection)'
            );
            require_once __DIR__ . '/ModerationController.php';
            $analyse = (new ModerationController())->analyser($titre . ' ' . $contenu);
            $frequence = (new ModerationController())->verifierFrequence($auteurId, 'article', 'auteur_id');
            $score = min(100, $analyse['score'] + $frequence['score']);
            $motif = trim($analyse['motif'] . ($analyse['motif'] && $frequence['motif'] ? '; ' : '') . $frequence['motif']);
            if ($statut === 'visible' && $score >= 30) $statut = 'en_attente';
            $query->execute([
                'auteur_id' => (int) $auteurId,
                'titre' => $titre,
                'contenu' => $contenu,
                'categorie' => mb_substr($categorie, 0, 50),
                'statut' => $statut,
                'date_programmee' => $dateProgrammee,
                'score_spam' => $score,
                'motif_detection' => $motif !== '' ? mb_substr($motif, 0, 255) : null
            ]);
            return (int) $db->lastInsertId();
        } catch (Exception $e) {
            error_log('Création article avancée : ' . $e->getMessage());
            return false;
        }
    }

    public function mettreAJourPublicationAvancee($id, $titre, $contenu, $categorie, $statut, $dateProgrammee = null)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare(
                'UPDATE article SET titre = :titre, contenu = :contenu, categorie = :categorie,
                 statut = :statut, date_programmee = :date_programmee, date_modification = NOW()
                 WHERE id = :id'
            );
            return $query->execute([
                'titre' => $titre,
                'contenu' => $contenu,
                'categorie' => mb_substr($categorie, 0, 50),
                'statut' => $statut,
                'date_programmee' => $dateProgrammee,
                'id' => (int) $id
            ]);
        } catch (Exception $e) {
            error_log('Modification article avancée : ' . $e->getMessage());
            return false;
        }
    }

    public function lireBrouillons($utilisateurId)
    {
        $query = config::getConnexion()->prepare(
            'SELECT * FROM article WHERE auteur_id = :id AND statut = "brouillon"
             ORDER BY date_modification DESC, date_publication DESC'
        );
        $query->execute(['id' => (int) $utilisateurId]);
        return $query->fetchAll();
    }

    public function rechercherAvancee($criteres, $page = 1, $parPage = 6)
    {
        $sql = 'SELECT DISTINCT a.*, u.prenom, u.nom,
                       COUNT(DISTINCT c.id) AS nb_commentaires
                FROM article a
                LEFT JOIN utilisateur u ON u.id = a.auteur_id
                LEFT JOIN commentaire c ON c.article_id = a.id AND c.statut = "visible"
                LEFT JOIN article_hashtag ah ON ah.article_id = a.id
                LEFT JOIN hashtag h ON h.id = ah.hashtag_id
                WHERE a.statut = "visible"';
        $params = [];
        $q = trim($criteres['q'] ?? '');
        if ($q !== '') {
            $mot = '%' . $q . '%';
            $sql .= ' AND (a.titre LIKE :q_titre OR a.contenu LIKE :q_contenu OR u.nom LIKE :q_nom OR u.prenom LIKE :q_prenom)';
            $params['q_titre'] = $mot;
            $params['q_contenu'] = $mot;
            $params['q_nom'] = $mot;
            $params['q_prenom'] = $mot;
        }
        $hashtag = trim($criteres['hashtag'] ?? '');
        if ($hashtag !== '') {
            $sql .= ' AND h.nom_normalise = :hashtag';
            $params['hashtag'] = ltrim($this->normaliserRecherche($hashtag), '#');
        }
        $categorie = trim($criteres['categorie'] ?? '');
        if ($categorie !== '') {
            $sql .= ' AND a.categorie = :categorie';
            $params['categorie'] = $categorie;
        }
        $du = trim($criteres['du'] ?? '');
        $au = trim($criteres['au'] ?? '');
        if ($du !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $du)) {
            $sql .= ' AND a.date_publication >= :du';
            $params['du'] = $du . ' 00:00:00';
        }
        if ($au !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $au)) {
            $sql .= ' AND a.date_publication <= :au';
            $params['au'] = $au . ' 23:59:59';
        }
        $sql .= ' GROUP BY a.id';
        $tri = $criteres['tri'] ?? 'recent';
        if ($tri === 'commentaires') $sql .= ' ORDER BY nb_commentaires DESC, a.date_publication DESC';
        elseif ($tri === 'titre') $sql .= ' ORDER BY a.titre ASC';
        else $sql .= ' ORDER BY a.date_publication DESC';
        $page = max(1, (int) $page);
        $parPage = max(1, (int) $parPage);
        $sql .= ' LIMIT :limite OFFSET :offset';
        $params['limite'] = $parPage;
        $params['offset'] = ($page - 1) * $parPage;

        $db = config::getConnexion();
        $query = $db->prepare($sql);
        foreach ($params as $cle => $valeur) {
            $query->bindValue($cle, $valeur, is_int($valeur) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $query->execute();
        return $query->fetchAll();
    }

    public function compterRechercheAvancee($criteres)
    {
        $sql = 'SELECT COUNT(DISTINCT a.id)
                FROM article a
                LEFT JOIN utilisateur u ON u.id = a.auteur_id
                LEFT JOIN article_hashtag ah ON ah.article_id = a.id
                LEFT JOIN hashtag h ON h.id = ah.hashtag_id
                WHERE a.statut = "visible"';
        $params = [];
        $q = trim($criteres['q'] ?? '');
        if ($q !== '') {
            $mot = '%' . $q . '%';
            $sql .= ' AND (a.titre LIKE :q_titre OR a.contenu LIKE :q_contenu OR u.nom LIKE :q_nom OR u.prenom LIKE :q_prenom)';
            $params['q_titre'] = $mot;
            $params['q_contenu'] = $mot;
            $params['q_nom'] = $mot;
            $params['q_prenom'] = $mot;
        }
        $hashtag = trim($criteres['hashtag'] ?? '');
        if ($hashtag !== '') {
            $sql .= ' AND h.nom_normalise = :hashtag';
            $params['hashtag'] = ltrim($this->normaliserRecherche($hashtag), '#');
        }
        $categorie = trim($criteres['categorie'] ?? '');
        if ($categorie !== '') { $sql .= ' AND a.categorie = :categorie'; $params['categorie'] = $categorie; }
        $du = trim($criteres['du'] ?? '');
        $au = trim($criteres['au'] ?? '');
        if ($du !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $du)) { $sql .= ' AND a.date_publication >= :du'; $params['du'] = $du . ' 00:00:00'; }
        if ($au !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $au)) { $sql .= ' AND a.date_publication <= :au'; $params['au'] = $au . ' 23:59:59'; }
        $query = config::getConnexion()->prepare($sql);
        $query->execute($params);
        return (int) $query->fetchColumn();
    }

    private function normaliserRecherche($valeur)
    {
        $valeur = mb_strtolower(trim($valeur), 'UTF-8');
        $valeur = preg_replace('/^#+/u', '', $valeur);
        $valeur = preg_replace('/[^a-z0-9À-ÿ_-]+/u', '-', $valeur);
        return trim($valeur, '-');
    }

    public function publierProgressees()
    {
        $db = config::getConnexion();
        $query = $db->prepare(
            'UPDATE article SET statut = "visible", date_publication = date_programmee, date_programmee = NULL
             WHERE statut = "programme" AND date_programmee IS NOT NULL AND date_programmee <= NOW()'
        );
        return $query->execute();
    }

    public function populaires($limite = 10)
    {
        $db = config::getConnexion();
        $sql = 'SELECT a.*, u.prenom, u.nom,
                       COUNT(DISTINCT c.id) AS nb_commentaires,
                       (SELECT COUNT(*) FROM reaction_article ra WHERE ra.article_id = a.id) AS nb_reactions,
                       (COUNT(DISTINCT c.id) * 3 +
                        (SELECT COUNT(*) FROM reaction_article ra WHERE ra.article_id = a.id) +
                        GREATEST(0, 30 - TIMESTAMPDIFF(DAY, a.date_publication, NOW()))) AS score
                FROM article a
                LEFT JOIN utilisateur u ON u.id = a.auteur_id
                LEFT JOIN commentaire c ON c.article_id = a.id AND c.statut = "visible"
                WHERE a.statut = "visible"
                GROUP BY a.id
                ORDER BY score DESC, a.date_publication DESC
                LIMIT :limite';
        $query = $db->prepare($sql);
        $query->bindValue('limite', (int) $limite, PDO::PARAM_INT);
        $query->execute();
        return $query->fetchAll();
    }
}
