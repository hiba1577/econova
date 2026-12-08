<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/Don.php';
require_once __DIR__ . '/DonPhysiqueController.php';
require_once __DIR__ . '/../lib/DonReceiptPdfService.php';

class DonController
{
    public function signatureFacture($don, $horodatage = null)
    {
        return DonReceiptPdfService::signature($don, $horodatage === null ? time() : $horodatage);
    }

    public function urlVerificationFacture($don, $horodatage = null)
    {
        $horodatage = $horodatage === null ? time() : $horodatage;
        return DonReceiptPdfService::urlVerification($don, $horodatage);
    }

    public function numeroFacture($don)
    {
        return 'FAC-' . date('Y', strtotime($don['date_don'])) . '-' . str_pad((string) $don['id'], 5, '0', STR_PAD_LEFT);
    }

    const COLONNES_PHYSIQUE = 'dp.categorie, dp.groupe_sanguin, dp.type_equipement, dp.etat, dp.quantite,
                dp.nom_medicament, dp.domaine_service, dp.heures_par_mois, dp.description';

    // Niveaux de donateur : nombre de dons validés OU total des dons financiers validés
    const NIVEAUX_DONATEUR = [
        'bronze' => ['icone' => '🥉', 'nom' => 'Bronze', 'dons' => 1, 'montant' => null, 'description' => 'Premier don validé'],
        'argent' => ['icone' => '🥈', 'nom' => 'Argent', 'dons' => 5, 'montant' => 200, 'description' => '5 dons ou 200 DT'],
        'or' => ['icone' => '🥇', 'nom' => 'Or', 'dons' => 10, 'montant' => 500, 'description' => '10 dons ou 500 DT']
    ];

    public function readDon($statut = '', $partenaireId = '', $type = '', $categorie = '', $campagneId = '')
    {
        $sql = 'SELECT d.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom, u.email AS utilisateur_email,
                p.nom AS partenaire_nom, ca.titre AS campagne_titre, ' . self::COLONNES_PHYSIQUE . '
                FROM don d
                LEFT JOIN utilisateur u ON u.id = d.utilisateur_id
                INNER JOIN partenaire p ON p.id = d.partenaire_id
                LEFT JOIN don_physique dp ON dp.don_id = d.id
                LEFT JOIN campagne ca ON ca.id = d.campagne_id
                WHERE 1 = 1';
        $params = [];
        if ($statut !== '') {
            $sql .= ' AND d.statut = :statut';
            $params['statut'] = $statut;
        }
        if ($partenaireId !== '') {
            $sql .= ' AND d.partenaire_id = :partenaire_id';
            $params['partenaire_id'] = $partenaireId;
        }
        if ($type !== '') {
            $sql .= ' AND d.type_don = :type_don';
            $params['type_don'] = $type;
        }
        if ($categorie !== '') {
            $sql .= ' AND dp.categorie = :categorie';
            $params['categorie'] = $categorie;
        }
        if ($campagneId !== '') {
            $sql .= ' AND d.campagne_id = :campagne_id';
            $params['campagne_id'] = $campagneId;
        }
        $sql .= ' ORDER BY d.date_don DESC';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function getDonById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM don WHERE id = :id');
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function getDonDetail($id)
    {
        $sql = 'SELECT d.*, dp.id AS don_physique_id, dp.categorie, dp.groupe_sanguin, dp.date_disponibilite,
                dp.type_equipement, dp.etat, dp.quantite, dp.nom_medicament, dp.date_expiration, dp.emballage_ferme,
                dp.domaine_service, dp.disponibilites, dp.heures_par_mois, dp.mode_remise, dp.adresse_recuperation,
                dp.description, dp.autre_article,
                u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom, u.email AS utilisateur_email,
                u.telephone AS utilisateur_telephone,
                p.nom AS partenaire_nom, p.type AS partenaire_type, p.adresse AS partenaire_adresse,
                p.telephone AS partenaire_telephone, p.email AS partenaire_email,
                ca.titre AS campagne_titre, ca.description AS campagne_description
                FROM don d
                LEFT JOIN don_physique dp ON dp.don_id = d.id
                LEFT JOIN utilisateur u ON u.id = d.utilisateur_id
                INNER JOIN partenaire p ON p.id = d.partenaire_id
                LEFT JOIN campagne ca ON ca.id = d.campagne_id
                WHERE d.id = :id';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function readDonsByUtilisateur($utilisateurId, $filtres = [])
    {
        $sql = 'SELECT d.*, p.nom AS partenaire_nom, p.type AS partenaire_type, ' . self::COLONNES_PHYSIQUE . '
                FROM don d
                INNER JOIN partenaire p ON p.id = d.partenaire_id
                LEFT JOIN don_physique dp ON dp.don_id = d.id
                WHERE d.utilisateur_id = :utilisateur_id';
        $params = ['utilisateur_id' => $utilisateurId];
        $q = trim((string) ($filtres['q'] ?? ''));
        if ($q !== '') {
            $sql .= ' AND (p.nom LIKE :q1 OR d.message LIKE :q2 OR dp.nom_medicament LIKE :q3 OR dp.description LIKE :q4)';
            $terme = '%' . $q . '%';
            $params['q1'] = $terme;
            $params['q2'] = $terme;
            $params['q3'] = $terme;
            $params['q4'] = $terme;
        }
        $type = (string) ($filtres['type'] ?? '');
        if (in_array($type, ['financier', 'physique'], true)) {
            $sql .= ' AND d.type_don = :type';
            $params['type'] = $type;
        }
        $statut = (string) ($filtres['statut'] ?? '');
        if (in_array($statut, ['en_attente', 'valide', 'refuse', 'recu'], true)) {
            $sql .= ' AND d.statut = :statut';
            $params['statut'] = $statut;
        }
        $categorie = (string) ($filtres['categorie'] ?? '');
        if (isset(DonPhysiqueController::CATEGORIES[$categorie])) {
            $sql .= ' AND dp.categorie = :categorie';
            $params['categorie'] = $categorie;
        }
        foreach (['du', 'au'] as $champ) {
            $date = (string) ($filtres[$champ] ?? '');
            if ($date !== '') {
                $validee = DateTime::createFromFormat('!Y-m-d', $date);
                if ($validee && $validee->format('Y-m-d') === $date) {
                    $sql .= $champ === 'du' ? ' AND DATE(d.date_don) >= :du' : ' AND DATE(d.date_don) <= :au';
                    $params[$champ] = $date;
                }
            }
        }
        $sql .= ' ORDER BY d.date_don DESC';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function Create(Don $don)
    {
        $sql = 'INSERT INTO don (utilisateur_id, partenaire_id, type_don, montant, moyen_paiement, message, statut, campagne_id)
                VALUES (:utilisateur_id, :partenaire_id, :type_don, :montant, :moyen_paiement, :message, :statut, :campagne_id)';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'utilisateur_id' => $don->getUtilisateurId(),
                'partenaire_id' => $don->getPartenaireId(),
                'type_don' => $don->getTypeDon(),
                'montant' => $don->getMontant(),
                'moyen_paiement' => $don->getMoyenPaiement(),
                'message' => $don->getMessage(),
                'statut' => $don->getStatut(),
                'campagne_id' => $don->getCampagneId()
            ]);
            return $db->lastInsertId();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function CreatePhysique(Don $don, DonPhysique $donPhysique)
    {
        $db = config::getConnexion();
        $donPhysiqueController = new DonPhysiqueController();
        $don->setTypeDon('physique');
        $don->setMontant(null);
        $don->setMoyenPaiement(null);
        try {
            $db->beginTransaction();
            $donId = $this->Create($don);
            if (!$donId) {
                throw new Exception('le don n\'a pas pu être enregistré.');
            }
            $donPhysique->setDonId($donId);
            if (!$donPhysiqueController->Create($donPhysique)) {
                throw new Exception('le détail du don physique n\'a pas pu être enregistré.');
            }
            $db->commit();
            return $donId;
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Update(Don $don, $id)
    {
        $sql = 'UPDATE don SET partenaire_id = :partenaire_id, type_don = :type_don, montant = :montant,
                moyen_paiement = :moyen_paiement, message = :message, statut = :statut WHERE id = :id';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $id,
                'partenaire_id' => $don->getPartenaireId(),
                'type_don' => $don->getTypeDon(),
                'montant' => $don->getMontant(),
                'moyen_paiement' => $don->getMoyenPaiement(),
                'message' => $don->getMessage(),
                'statut' => $don->getStatut()
            ]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function Delete($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('DELETE FROM don WHERE id = :id');
            $query->execute(['id' => $id]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function changerStatut($id, $statut)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE don SET statut = :statut WHERE id = :id');
            $query->execute(['id' => $id, 'statut' => $statut]);
            return true;
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return false;
        }
    }

    public function totalValide()
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COALESCE(SUM(montant), 0) FROM don WHERE statut = :statut AND type_don = :type_don');
            $query->execute(['statut' => 'valide', 'type_don' => 'financier']);
            return $query->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function compterEnAttente()
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM don WHERE statut = :statut');
            $query->execute(['statut' => 'en_attente']);
            return $query->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function compterPhysiques()
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT COUNT(*) FROM don WHERE type_don = :type_don');
            $query->execute(['type_don' => 'physique']);
            return $query->fetchColumn();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return 0;
        }
    }

    public function derniersDons($nombre)
    {
        $sql = 'SELECT d.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom, p.nom AS partenaire_nom, ' . self::COLONNES_PHYSIQUE . '
                FROM don d
                LEFT JOIN utilisateur u ON u.id = d.utilisateur_id
                INNER JOIN partenaire p ON p.id = d.partenaire_id
                LEFT JOIN don_physique dp ON dp.don_id = d.id
                ORDER BY d.date_don DESC LIMIT :nombre';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->bindValue('nombre', (int) $nombre, PDO::PARAM_INT);
            $query->execute();
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    public function donsParPartenaire()
    {
        $sql = 'SELECT p.id, p.nom, p.type, COUNT(d.id) AS nombre_dons,
                COALESCE(SUM(CASE WHEN d.statut = :valide1 AND d.type_don = :financier1 THEN d.montant ELSE 0 END), 0) AS total_valide,
                COALESCE(SUM(CASE WHEN d.statut = :attente AND d.type_don = :financier2 THEN d.montant ELSE 0 END), 0) AS total_attente,
                SUM(CASE WHEN d.statut = :valide2 THEN 1 ELSE 0 END) AS nombre_valides,
                SUM(CASE WHEN d.type_don = :physique THEN 1 ELSE 0 END) AS nombre_physiques
                FROM partenaire p
                LEFT JOIN don d ON d.partenaire_id = p.id
                GROUP BY p.id, p.nom, p.type
                ORDER BY total_valide DESC';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'valide1' => 'valide',
                'financier1' => 'financier',
                'attente' => 'en_attente',
                'financier2' => 'financier',
                'valide2' => 'valide',
                'physique' => 'physique'
            ]);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return [];
        }
    }

    // Un don compte s'il est accepté : financier « validé », physique « validé » ou « reçu »
    public function statistiquesDonateur($utilisateurId)
    {
        $sql = 'SELECT
                COALESCE(SUM(CASE WHEN d.statut = :valide1 OR (d.type_don = :physique1 AND d.statut = :recu1) THEN 1 ELSE 0 END), 0) AS nombre,
                COALESCE(SUM(CASE WHEN d.type_don = :financier AND d.statut = :valide2 THEN d.montant ELSE 0 END), 0) AS total,
                COALESCE(SUM(CASE WHEN dp.categorie = :sang AND d.statut IN (:valide3, :recu2) THEN 1 ELSE 0 END), 0) AS dons_sang,
                COALESCE(SUM(CASE WHEN dp.categorie = :service AND d.statut IN (:valide4, :recu3) THEN 1 ELSE 0 END), 0) AS dons_service
                FROM don d
                LEFT JOIN don_physique dp ON dp.don_id = d.id
                WHERE d.utilisateur_id = :utilisateur_id';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'valide1' => 'valide', 'valide2' => 'valide', 'valide3' => 'valide', 'valide4' => 'valide',
                'recu1' => 'recu', 'recu2' => 'recu', 'recu3' => 'recu',
                'physique1' => 'physique', 'financier' => 'financier',
                'sang' => 'sang', 'service' => 'service',
                'utilisateur_id' => $utilisateurId
            ]);
            $stats = $query->fetch();
            return [
                'nombre' => (int) $stats['nombre'],
                'total' => (float) $stats['total'],
                'dons_sang' => (int) $stats['dons_sang'],
                'dons_service' => (int) $stats['dons_service']
            ];
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return ['nombre' => 0, 'total' => 0, 'dons_sang' => 0, 'dons_service' => 0];
        }
    }

    // Date à partir de laquelle l'utilisateur peut redonner son sang : 3 mois après son dernier don validé
    public function prochainDonSang($utilisateurId)
    {
        $sql = 'SELECT MAX(COALESCE(dp.date_disponibilite, DATE(d.date_don)))
                FROM don d
                INNER JOIN don_physique dp ON dp.don_id = d.id
                WHERE d.utilisateur_id = :utilisateur_id AND dp.categorie = :sang AND d.statut IN (:valide, :recu)';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['utilisateur_id' => $utilisateurId, 'sang' => 'sang', 'valide' => 'valide', 'recu' => 'recu']);
            $dernier = $query->fetchColumn();
            if (!$dernier) {
                return null;
            }
            return (new DateTime($dernier))->modify('+3 months')->format('Y-m-d');
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
            return null;
        }
    }

    // Total des dons financiers validés pour chacun des $nombre derniers mois (mois sans don = 0)
    public function donsParMois($nombre)
    {
        $noms = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
        $mois = [];
        for ($i = $nombre - 1; $i >= 0; $i--) {
            $date = new DateTime('first day of this month');
            $date->modify('-' . $i . ' month');
            $mois[$date->format('Y-m')] = ['libelle' => $noms[(int) $date->format('n')] . ' ' . $date->format('Y'), 'total' => 0];
        }
        $sql = 'SELECT DATE_FORMAT(date_don, \'%Y-%m\') AS mois, SUM(montant) AS total
                FROM don
                WHERE type_don = :financier AND statut = :valide AND date_don >= :debut
                GROUP BY mois';
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute(['financier' => 'financier', 'valide' => 'valide', 'debut' => array_key_first($mois) . '-01']);
            foreach ($query->fetchAll() as $ligne) {
                if (isset($mois[$ligne['mois']])) {
                    $mois[$ligne['mois']]['total'] = (float) $ligne['total'];
                }
            }
        } catch (Exception $e) {
            echo 'Error ' . $e->getMessage();
        }
        return array_values($mois);
    }

    // Numéro de reçu : VIV-ANNÉE-ID (ex. VIV-2026-00018)
    public function numeroRecu($don)
    {
        return 'VIV-' . date('Y', strtotime($don['date_don'])) . '-' . str_pad($don['id'], 5, '0', STR_PAD_LEFT);
    }

    private function niveauAtteint($niveau, $stats)
    {
        return $stats['nombre'] >= $niveau['dons'] || ($niveau['montant'] !== null && $stats['total'] >= $niveau['montant']);
    }

    public function badges($stats)
    {
        $badges = [];
        foreach (self::NIVEAUX_DONATEUR as $cle => $niveau) {
            $badges[$cle] = [
                'icone' => $niveau['icone'],
                'nom' => $niveau['nom'],
                'description' => $niveau['description'],
                'obtenu' => $this->niveauAtteint($niveau, $stats)
            ];
        }
        $badges['sang'] = ['icone' => '🩸', 'nom' => 'Donneur de sang', 'description' => 'Un don de sang validé', 'obtenu' => $stats['dons_sang'] > 0];
        $badges['benevole'] = ['icone' => '🤝', 'nom' => 'Bénévole', 'description' => 'Un service bénévole validé', 'obtenu' => $stats['dons_service'] > 0];
        return $badges;
    }

    // Le prochain niveau (Bronze, Argent ou Or) et la progression en %, ou null si Or est atteint
    public function prochainBadge($stats)
    {
        foreach (self::NIVEAUX_DONATEUR as $niveau) {
            if ($this->niveauAtteint($niveau, $stats)) {
                continue;
            }
            $progression = $stats['nombre'] / $niveau['dons'];
            $manque = ($niveau['dons'] - $stats['nombre']) . ' don(s)';
            if ($niveau['montant'] !== null) {
                $progression = max($progression, $stats['total'] / $niveau['montant']);
                $manque .= ' ou ' . number_format($niveau['montant'] - $stats['total'], 2, ',', ' ') . ' DT';
            }
            return [
                'icone' => $niveau['icone'],
                'nom' => $niveau['nom'],
                'progression' => (int) min(99, floor($progression * 100)),
                'texte' => 'Encore ' . $manque . ' pour le badge ' . $niveau['nom'] . '.'
            ];
        }
        return null;
    }

    public function detail($d)
    {
        if ($d['type_don'] === 'physique' && $d['categorie'] !== null) {
            $donPhysiqueController = new DonPhysiqueController();
            return $donPhysiqueController->resume($d);
        }
        return number_format((float) $d['montant'], 2, ',', ' ') . ' DT';
    }

    public function valider($donnees, $partenairesValides, $partenairesSante = [])
    {
        $type = $donnees['type_don'] ?? '';
        if (!in_array($type, ['financier', 'physique'], true)) {
            return ['type_don' => 'Veuillez choisir un type de don.'];
        }
        if ($type === 'physique') {
            $donPhysiqueController = new DonPhysiqueController();
            return $donPhysiqueController->valider($donnees, $partenairesValides, $partenairesSante);
        }

        $erreurs = [];
        if (!in_array((string) ($donnees['partenaire_id'] ?? ''), $partenairesValides, true)) {
            $erreurs['partenaire_id'] = 'Veuillez choisir un partenaire actif.';
        }
        $montant = str_replace(',', '.', trim($donnees['montant'] ?? ''));
        if (!is_numeric($montant) || $montant < 1 || $montant > 10000) {
            $erreurs['montant'] = 'Le montant doit être compris entre 1 et 10000 DT.';
        }
        if (!in_array($donnees['moyen_paiement'] ?? '', ['carte', 'virement', 'especes'], true)) {
            $erreurs['moyen_paiement'] = 'Veuillez choisir un moyen de paiement valide.';
        }
        if (mb_strlen(trim($donnees['message'] ?? '')) > 500) {
            $erreurs['message'] = 'Le message ne doit pas dépasser 500 caractères.';
        }
        return $erreurs;
    }
}
