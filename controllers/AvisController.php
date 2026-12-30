<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Avis.php';

class AvisController
{
    // ── Lecture par ID ───────────────────────────────────────
    public function getAvisById($id)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare('SELECT * FROM avis WHERE id = :id');
            $r->execute(['id' => (int) $id]);
            return $r->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // ── Lecture par partenaire ────────────────────────────────
    public function readAvisByPartenaire($partenaireId)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare(
                'SELECT a.*, u.prenom, u.nom, u.photo
                 FROM avis a
                 LEFT JOIN utilisateur u ON u.id = a.utilisateur_id
                 WHERE a.partenaire_id = :pid AND a.statut = :s
                 ORDER BY a.date_avis DESC, a.id DESC'
            );
            $r->execute(['pid' => (int) $partenaireId, 's' => 'visible']);
            return $r->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // ── Lecture par événement ─────────────────────────────────
    public function readAvisByEvenement($evenementId)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare(
                'SELECT a.*, u.prenom, u.nom, u.photo
                 FROM avis a
                 LEFT JOIN utilisateur u ON u.id = a.utilisateur_id
                 WHERE a.evenement_id = :eid AND a.statut = :s
                 ORDER BY a.date_avis DESC, a.id DESC'
            );
            $r->execute(['eid' => (int) $evenementId, 's' => 'visible']);
            return $r->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // ── Avis d'un utilisateur sur un partenaire ───────────────
    public function avisUtilisateur($partenaireId, $utilisateurId)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare(
                'SELECT * FROM avis
                 WHERE partenaire_id = :pid AND utilisateur_id = :uid LIMIT 1'
            );
            $r->execute(['pid' => (int) $partenaireId, 'uid' => (int) $utilisateurId]);
            return $r->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // ── Avis d'un utilisateur sur un événement ────────────────
    public function avisUtilisateurEvenement($evenementId, $utilisateurId)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare(
                'SELECT * FROM avis
                 WHERE evenement_id = :eid AND utilisateur_id = :uid LIMIT 1'
            );
            $r->execute(['eid' => (int) $evenementId, 'uid' => (int) $utilisateurId]);
            return $r->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // ── Derniers avis (tous types) ────────────────────────────
    public function readDerniers($limite = 20)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare(
                'SELECT a.*, u.prenom, u.nom,
                        p.nom AS partenaire_nom,
                        e.titre AS evenement_titre
                 FROM avis a
                 LEFT JOIN utilisateur u ON u.id = a.utilisateur_id
                 LEFT JOIN partenaire p  ON p.id = a.partenaire_id
                 LEFT JOIN evenement  e  ON e.id = a.evenement_id
                 WHERE a.statut = :s
                 ORDER BY a.date_avis DESC, a.id DESC
                 LIMIT :lim'
            );
            $r->bindValue('s', 'visible');
            $r->bindValue('lim', max(1, (int) $limite), PDO::PARAM_INT);
            $r->execute();
            return $r->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // ── Création ──────────────────────────────────────────────
    public function Create(Avis $a)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare(
                'INSERT INTO avis (partenaire_id, evenement_id, utilisateur_id, note, commentaire, signale, statut)
                 VALUES (:pid, :eid, :uid, :note, :commentaire, :signale, :statut)'
            );
            $r->execute([
                'pid'         => $a->getPartenaireId() ? (int) $a->getPartenaireId() : null,
                'eid'         => $a->getEvenementId()  ? (int) $a->getEvenementId()  : null,
                'uid'         => (int) $a->getUtilisateurId(),
                'note'        => (int) $a->getNote(),
                'commentaire' => $a->getCommentaire(),
                'signale'     => (int) $a->getSignale(),
                'statut'      => $a->getStatut(),
            ]);
            return (int) $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // ── Mise à jour ───────────────────────────────────────────
    public function Update($id, $note, $commentaire)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare('UPDATE avis SET note = :note, commentaire = :commentaire WHERE id = :id');
            return $r->execute(['note' => (int) $note, 'commentaire' => trim((string) $commentaire), 'id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // ── Suppression ───────────────────────────────────────────
    public function Delete($id)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare('DELETE FROM avis WHERE id = :id');
            return $r->execute(['id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // ── Modération ────────────────────────────────────────────
    public function masquer($id)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare('UPDATE avis SET statut = :s WHERE id = :id');
            return $r->execute(['s' => 'masque', 'id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function rendreVisible($id)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare('UPDATE avis SET statut = :s, signale = 0 WHERE id = :id');
            return $r->execute(['s' => 'visible', 'id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function ignorerSignalement($id)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare('UPDATE avis SET signale = 0 WHERE id = :id');
            return $r->execute(['id' => (int) $id]);
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    // ── Lecture admin (tous types) ────────────────────────────
    public function readAvisAdmin($filtre = 'tous', $recherche = '')
    {
        $filtres = [
            'tous'    => '',
            'signales' => ' AND a.signale = 1',
            'masques'  => ' AND a.statut = "masque"',
            'partenaires' => ' AND a.partenaire_id IS NOT NULL',
            'evenements'  => ' AND a.evenement_id IS NOT NULL',
        ];
        if (!isset($filtres[$filtre])) $filtre = 'tous';

        $sql = 'SELECT a.*, u.prenom, u.nom,
                       p.nom AS partenaire_nom,
                       e.titre AS evenement_titre
                FROM avis a
                LEFT JOIN utilisateur u ON u.id = a.utilisateur_id
                LEFT JOIN partenaire  p ON p.id = a.partenaire_id
                LEFT JOIN evenement   e ON e.id = a.evenement_id
                WHERE 1 = 1' . $filtres[$filtre];
        $params = [];
        $recherche = trim($recherche);
        if ($recherche !== '') {
            $sql .= ' AND (a.commentaire LIKE :q1 OR u.prenom LIKE :q2 OR u.nom LIKE :q3
                          OR p.nom LIKE :q4 OR e.titre LIKE :q5)';
            $mot = '%' . $recherche . '%';
            $params = ['q1' => $mot, 'q2' => $mot, 'q3' => $mot, 'q4' => $mot, 'q5' => $mot];
        }
        $sql .= ' ORDER BY a.signale DESC, a.date_avis DESC, a.id DESC';

        $db = config::getConnexion();
        try {
            $r = $db->prepare($sql);
            $r->execute($params);
            return $r->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // ── Statistiques ──────────────────────────────────────────
    public function compterTous()
    {
        $db = config::getConnexion();
        try {
            return (int) $db->query('SELECT COUNT(*) FROM avis')->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    public function compterSignales()
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare('SELECT COUNT(*) FROM avis WHERE signale = 1');
            $r->execute();
            return (int) $r->fetchColumn();
        } catch (Exception $e) {
            return 0;
        }
    }

    public function moyenneGlobale()
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare('SELECT ROUND(AVG(note),1), COUNT(*) FROM avis WHERE statut = :s');
            $r->execute(['s' => 'visible']);
            $l = $r->fetch(PDO::FETCH_NUM);
            return ['moyenne' => $l[0] !== null ? (float) $l[0] : null, 'nombre' => (int) ($l[1] ?? 0)];
        } catch (Exception $e) {
            return ['moyenne' => null, 'nombre' => 0];
        }
    }

    public function moyennePartenaire($partenaireId)
    {
        $m = $this->moyennesPartenaires([(int) $partenaireId]);
        return $m[(int) $partenaireId] ?? ['moyenne' => null, 'nombre' => 0];
    }

    public function moyennesPartenaires(array $ids)
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (empty($ids)) return [];
        $db = config::getConnexion();
        try {
            $m = implode(',', array_fill(0, count($ids), '?'));
            $r = $db->prepare(
                'SELECT partenaire_id, ROUND(AVG(note),1) AS moyenne, COUNT(*) AS nombre
                 FROM avis WHERE statut = ? AND partenaire_id IN (' . $m . ')
                 GROUP BY partenaire_id'
            );
            $r->execute(array_merge(['visible'], $ids));
            $res = [];
            foreach ($r->fetchAll() as $l) {
                $res[(int) $l['partenaire_id']] = [
                    'moyenne' => $l['moyenne'] !== null ? (float) $l['moyenne'] : null,
                    'nombre'  => (int) $l['nombre'],
                ];
            }
            return $res;
        } catch (Exception $e) {
            return [];
        }
    }

    public function moyenneEvenement($evenementId)
    {
        $db = config::getConnexion();
        try {
            $r = $db->prepare(
                'SELECT ROUND(AVG(note),1) AS moyenne, COUNT(*) AS nombre
                 FROM avis WHERE statut = :s AND evenement_id = :eid'
            );
            $r->execute(['s' => 'visible', 'eid' => (int) $evenementId]);
            $l = $r->fetch();
            return [
                'moyenne' => $l['moyenne'] !== null ? (float) $l['moyenne'] : null,
                'nombre'  => (int) $l['nombre'],
            ];
        } catch (Exception $e) {
            return ['moyenne' => null, 'nombre' => 0];
        }
    }

    // ── Rendu étoiles ─────────────────────────────────────────
    public function etoiles($note)
    {
        $n = (int) round((float) $note);
        return str_repeat('★', max(0, min(5, $n))) . str_repeat('☆', max(0, 5 - min(5, $n)));
    }

    // ── Validation ────────────────────────────────────────────
    public function valider($donnees)
    {
        $erreurs = [];
        $note = (int) ($donnees['note'] ?? 0);
        if ($note < 1 || $note > 5) {
            $erreurs['note'] = 'La note doit être comprise entre 1 et 5.';
        }
        $commentaire = trim((string) ($donnees['commentaire'] ?? ''));
        if (mb_strlen($commentaire) > 1000) {
            $erreurs['commentaire'] = 'Le commentaire ne doit pas dépasser 1 000 caractères.';
        }
        return $erreurs;
    }
}
