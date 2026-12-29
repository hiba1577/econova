<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/DonController.php';
require_once __DIR__ . '/../../controllers/CampagneController.php';
require_once __DIR__ . '/../../controllers/JournalController.php';
require_once __DIR__ . '/../../lib/ExportPdfService.php';

exigerAdmin();
include __DIR__ . '/includes/filtres-dons.php';

$conditions = ' WHERE 1 = 1';
$params = [];
if ($statut !== '') {
    $conditions .= ' AND d.statut = :statut';
    $params['statut'] = $statut;
}
if ($partenaireId !== '') {
    $conditions .= ' AND d.partenaire_id = :partenaire_id';
    $params['partenaire_id'] = $partenaireId;
}
if ($type !== '') {
    $conditions .= ' AND d.type_don = :type_don';
    $params['type_don'] = $type;
}
if ($categorie !== '') {
    $conditions .= ' AND dp.categorie = :categorie';
    $params['categorie'] = $categorie;
}
if ($campagneId !== '') {
    $conditions .= ' AND d.campagne_id = :campagne_id';
    $params['campagne_id'] = $campagneId;
}

$db = config::getConnexion();
$sql = 'SELECT d.id, d.utilisateur_id, d.partenaire_id, d.campagne_id, d.type_don, d.montant, d.date_don,
               d.moyen_paiement, d.message, d.statut,
               u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom, u.email AS utilisateur_email,
               u.telephone AS utilisateur_telephone, p.nom AS partenaire_nom, ca.titre AS campagne_titre,
               dp.id AS don_physique_id, dp.don_id, dp.categorie, dp.groupe_sanguin, dp.date_disponibilite, dp.type_equipement, dp.etat, dp.quantite,
               dp.nom_medicament, dp.date_expiration, dp.emballage_ferme, dp.domaine_service, dp.disponibilites,
               dp.heures_par_mois, dp.mode_remise, dp.adresse_recuperation, dp.description, dp.autre_article
        FROM don d
        LEFT JOIN utilisateur u ON u.id = d.utilisateur_id
        INNER JOIN partenaire p ON p.id = d.partenaire_id
        LEFT JOIN campagne ca ON ca.id = d.campagne_id
        LEFT JOIN don_physique dp ON dp.don_id = d.id' . $conditions . '
        ORDER BY d.date_don DESC LIMIT 1001';
$query = $db->prepare($sql);
$query->execute($params);
$dons = $query->fetchAll();

$sqlTotaux = 'SELECT COUNT(*) AS nombre,
                     COALESCE(SUM(CASE WHEN d.type_don = :financier AND d.statut = :valide THEN d.montant ELSE 0 END), 0) AS total_valide,
                     COALESCE(SUM(CASE WHEN d.type_don = :physique THEN 1 ELSE 0 END), 0) AS nombre_physique
              FROM don d
              LEFT JOIN don_physique dp ON dp.don_id = d.id' . $conditions;
$requeteTotaux = $db->prepare($sqlTotaux);
$requeteTotaux->execute(array_merge($params, ['financier' => 'financier', 'valide' => 'valide', 'physique' => 'physique']));
$totauxDb = $requeteTotaux->fetch();

$categories = DonPhysiqueController::CATEGORIES;
$equipements = DonPhysiqueController::EQUIPEMENTS;
$etats = DonPhysiqueController::ETATS;
$domaines = DonPhysiqueController::DOMAINES;
$modesRemise = DonPhysiqueController::MODES_REMISE;
$statutsLibelles = ['en_attente' => 'En attente', 'valide' => 'Validé', 'refuse' => 'Refusé', 'recu' => 'Reçu'];
$paiements = ['carte' => 'Carte', 'virement' => 'Virement', 'especes' => 'Espèces'];
$lignes = [];
foreach ($dons as $don) {
    $nomDonateur = trim(($don['utilisateur_prenom'] ?? '') . ' ' . ($don['utilisateur_nom'] ?? ''));
    if ($nomDonateur === '') {
        $nomDonateur = 'Compte supprimé';
    }
    if (!empty($don['utilisateur_email'])) {
        $nomDonateur .= "\n" . $don['utilisateur_email'];
    }
    if (!empty($don['utilisateur_telephone'])) {
        $nomDonateur .= "\n" . $don['utilisateur_telephone'];
    }
    $details = [];
    if ($don['type_don'] === 'financier') {
        $details[] = 'Montant : ' . number_format((float) $don['montant'], 2, ',', ' ') . ' DT';
        $details[] = 'Paiement : ' . ($paiements[$don['moyen_paiement']] ?? '-');
        $details[] = 'Référence de paiement : non disponible dans le schéma';
        if ($don['message'] !== null && $don['message'] !== '') {
            $details[] = 'Message : ' . $don['message'];
        }
    } else {
        $details[] = 'Identifiant détail physique : ' . $don['don_physique_id'];
        $details[] = 'Identifiant du don lié : ' . $don['don_id'];
        $details[] = 'Catégorie : ' . ($categories[$don['categorie']] ?? $don['categorie']);
        if ($don['type_equipement'] !== null) {
            $details[] = 'Équipement : ' . ($equipements[$don['type_equipement']] ?? $don['type_equipement']);
        }
        if ($don['nom_medicament'] !== null) {
            $details[] = 'Médicament : ' . $don['nom_medicament'];
        }
        if ($don['quantite'] !== null) {
            $details[] = 'Quantité : ' . $don['quantite'];
        }
        if ($don['groupe_sanguin'] !== null) {
            $details[] = 'Groupe sanguin : ' . $don['groupe_sanguin'];
        }
        if ($don['etat'] !== null) {
            $details[] = 'État : ' . ($etats[$don['etat']] ?? $don['etat']);
        }
        if ($don['date_expiration'] !== null) {
            $details[] = 'Date de péremption : ' . date('d/m/Y', strtotime($don['date_expiration']));
        }
        if ($don['date_disponibilite'] !== null) {
            $details[] = 'Date de disponibilité : ' . date('d/m/Y', strtotime($don['date_disponibilite']));
        }
        if ($don['emballage_ferme'] !== null) {
            $details[] = 'Emballage fermé : ' . ($don['emballage_ferme'] ? 'Oui' : 'Non');
        }
        if ($don['domaine_service'] !== null) {
            $details[] = 'Domaine de service : ' . ($domaines[$don['domaine_service']] ?? $don['domaine_service']);
        }
        if ($don['disponibilites'] !== null) {
            $details[] = 'Disponibilités : ' . $don['disponibilites'];
        }
        if ($don['heures_par_mois'] !== null) {
            $details[] = 'Heures par mois : ' . $don['heures_par_mois'];
        }
        if ($don['mode_remise'] !== null) {
            $details[] = 'Mode de remise : ' . ($modesRemise[$don['mode_remise']] ?? $don['mode_remise']);
        }
        if ($don['adresse_recuperation'] !== null) {
            $details[] = 'Adresse de récupération : ' . $don['adresse_recuperation'];
        }
        if ($don['description'] !== null && $don['description'] !== '') {
            $details[] = 'Description : ' . $don['description'];
        }
        if ($don['autre_article'] !== null && $don['autre_article'] !== '') {
            $details[] = 'Autre article : ' . $don['autre_article'];
        }
    }
    if ($don['type_don'] === 'physique' && $don['message'] !== null && $don['message'] !== '') {
        $details[] = 'Message : ' . $don['message'];
    }
    $details[] = 'Date de validation/réception : non disponible dans le schéma';
    if ($don['statut'] === 'refuse') {
        $details[] = 'Motif de refus : non disponible dans le schéma';
    }
    $lignes[] = [
        'numero' => $donController->numeroRecu($don),
        'date' => date('d/m/Y H:i', strtotime($don['date_don'])),
        'donateur' => $nomDonateur,
        'partenaire' => $don['partenaire_nom'],
        'campagne' => $don['campagne_titre'] ?? '',
        'type' => $don['type_don'] === 'physique' ? 'Physique' : 'Financier',
        'montant' => $don['montant'] === null ? 'Valeur non monétaire' : number_format((float) $don['montant'], 2, ',', ' '),
        'paiement' => $paiements[$don['moyen_paiement']] ?? '-',
        'statut' => $statutsLibelles[$don['statut']] ?? $don['statut'],
        'details' => implode("\n", $details)
    ];
}

$filtresLibelles = [
    'Type' => $type !== '' ? ($types[$type] ?? $type) : 'tous',
    'Catégorie' => $categorie !== '' ? ($categories[$categorie] ?? $categorie) : 'toutes',
    'Statut' => $statut !== '' ? ($statuts[$statut][0] ?? $statut) : 'tous',
    'Partenaire' => $partenaireId !== '' ? ($partenaires[array_search($partenaireId, array_column($partenaires, 'id'))]['nom'] ?? $partenaireId) : 'tous',
    'Campagne' => $campagneId !== '' ? ($campagnes[array_search($campagneId, array_column($campagnes, 'id'))]['titre'] ?? $campagneId) : 'toutes'
];
$texteFiltres = implode(' ; ', array_map(function ($libelle, $valeur) {
    return $libelle . ' : ' . $valeur;
}, array_keys($filtresLibelles), $filtresLibelles));
$totaux = [
    'Nombre de dons' => (int) $totauxDb['nombre'],
    'Total financier validé' => number_format((float) $totauxDb['total_valide'], 2, ',', ' ') . ' DT',
    'Nombre de dons physiques' => (int) $totauxDb['nombre_physique']
];

(new JournalController())->ajouter('export', null, 'Export PDF des dons (' . count($lignes) . ' ligne(s))');
$document = ExportPdfService::liste('Dons', [
    'numero' => 'N°',
    'date' => 'Date',
    'donateur' => 'Donateur',
    'partenaire' => 'Partenaire',
    'campagne' => 'Campagne',
    'type' => 'Type',
    'montant' => 'Montant (DT)',
    'paiement' => 'Paiement',
    'statut' => 'Statut',
    'details' => 'Détails'
], $lignes, $texteFiltres, 'dons', $totaux);
$document->stream('dons-vivora-' . date('Y-m-d') . '.pdf', ['Attachment' => true]);
exit;
