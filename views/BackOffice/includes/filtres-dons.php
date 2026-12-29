<?php
// Filtres de la liste des dons, lus dans l'URL (GET) et vérifiés par liste blanche.
// Utilisé par dons-liste.php et dons-export.php pour avoir exactement les mêmes filtres.
$partenaireController = new PartenaireController();
$donController = new DonController();
$campagneController = new CampagneController();
$partenaires = $partenaireController->readPartenaire();
$campagnes = $campagneController->readCampagne();

$statuts = [
    'en_attente' => ['En attente', 'text-bg-warning'],
    'valide' => ['Validé', 'text-bg-success'],
    'refuse' => ['Refusé', 'text-bg-danger'],
    'recu' => ['Reçu', 'text-bg-info']
];
$types = ['financier' => 'Financier', 'physique' => 'Physique'];
$moyens = ['carte' => 'Carte', 'virement' => 'Virement', 'especes' => 'Espèces'];

$statut = $_GET['statut'] ?? '';
$partenaireId = $_GET['partenaire'] ?? '';
$type = $_GET['type'] ?? '';
$categorie = $_GET['categorie'] ?? '';
$campagneId = $_GET['campagne'] ?? '';
if (!in_array((string) $campagneId, array_map('strval', array_column($campagnes, 'id')), true)) {
    $campagneId = '';
}
if (!isset($statuts[$statut])) {
    $statut = '';
}
if (!in_array((string) $partenaireId, array_map('strval', array_column($partenaires, 'id')), true)) {
    $partenaireId = '';
}
if (!isset($types[$type])) {
    $type = '';
}
if (!isset(DonPhysiqueController::CATEGORIES[$categorie])) {
    $categorie = '';
}
if ($categorie !== '') {
    $type = 'physique';
}
$filtres = array_filter([
    'type' => $type,
    'categorie' => $categorie,
    'statut' => $statut,
    'partenaire' => $partenaireId,
    'campagne' => $campagneId
]);
$dons = $donController->readDon($statut, $partenaireId, $type, $categorie, $campagneId);
