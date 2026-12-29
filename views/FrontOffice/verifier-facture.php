<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../lib/DonReceiptPdfService.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$horodatage = filter_var($_GET['at'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$signature = (string) ($_GET['sig'] ?? '');
$don = false;
$authentique = false;

if ($id !== false && $horodatage !== false && preg_match('/^[a-f0-9]{64}$/', $signature)) {
    $requete = config::getConnexion()->prepare(
        'SELECT id, date_don, type_don, statut FROM don WHERE id = :id'
    );
    $requete->execute(['id' => $id]);
    $don = $requete->fetch();
    $statutAutorise = $don && ($don['type_don'] === 'financier'
        ? $don['statut'] === 'valide'
        : ($don['type_don'] === 'physique' && in_array($don['statut'], ['valide', 'recu'], true)));
    if ($statutAutorise) {
        try {
            $authentique = hash_equals(DonReceiptPdfService::signature($don, $horodatage), $signature);
        } catch (RuntimeException $e) {
            error_log('Vérification de reçu indisponible : ' . $e->getMessage());
        }
    }
}

$numero = $authentique
    ? 'VIV-' . date('Y', strtotime($don['date_don'])) . '-' . str_pad((string) $don['id'], 5, '0', STR_PAD_LEFT)
    : '';
$typeDon = $authentique ? ($don['type_don'] === 'physique' ? 'Don physique' : 'Don financier') : '';
$dateDon = $authentique ? date('d/m/Y à H:i', strtotime($don['date_don'])) : '';
$dateGeneration = $authentique ? date('d/m/Y à H:i:s', $horodatage) : '';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Vérification du reçu - Vivora</title>
  <style>
    body{margin:0;padding:40px 16px;background:#f3f7f6;color:#253746;font:16px/1.5 Arial,sans-serif}
    main{max-width:640px;margin:auto;padding:30px;background:#fff;border-top:5px solid #168a75;border-radius:8px;box-shadow:0 8px 26px #173a3518}
    h1{margin-top:0;color:<?= $authentique ? '#127a69' : '#a83232' ?>}
    dt{font-weight:bold;margin-top:12px}dd{margin:2px 0}
    .marque{color:#127a69;font-weight:bold;letter-spacing:2px}
  </style>
</head>
<body>
<main>
  <div class="marque">VIVORA</div>
  <?php if ($authentique): ?>
    <h1>REÇU AUTHENTIQUE</h1>
    <dl>
      <dt>Numéro du reçu</dt><dd><?= htmlspecialchars($numero, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
      <dt>Type de don</dt><dd><?= htmlspecialchars($typeDon, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
      <dt>Date du don</dt><dd><?= htmlspecialchars($dateDon, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
      <dt>Date de génération</dt><dd><?= htmlspecialchars($dateGeneration, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
      <dt>Statut de vérification</dt><dd>Signature vérifiée — document authentique</dd>
    </dl>
  <?php else: ?>
    <h1>REÇU INVALIDE</h1>
    <p>Les informations de vérification ne correspondent à aucun reçu authentique.</p>
  <?php endif; ?>
</main>
</body>
</html>
