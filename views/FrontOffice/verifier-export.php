<?php
require_once __DIR__ . '/../../lib/ExportPdfService.php';

$types = ['dons' => 'dons', 'partenaires' => 'partenaires', 'utilisateurs' => 'utilisateurs'];
$type = (string) ($_GET['t'] ?? '');
$date = filter_var($_GET['d'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$nombre = filter_var($_GET['n'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
$signature = (string) ($_GET['sig'] ?? '');
$authentique = false;
if (isset($types[$type]) && $date !== false && $nombre !== false && preg_match('/^[a-f0-9]{16}$/', $signature)) {
    try {
        $authentique = hash_equals(ExportPdfService::signature($type, $date, $nombre), $signature);
    } catch (RuntimeException $e) {
        $authentique = false;
    }
}
?>
<!doctype html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Vérification d'export - Vivora</title></head>
<body>
<main>
<?php if ($authentique): ?>
    <h1>Document authentique</h1>
    <p>Document authentique : export des <?= htmlspecialchars($types[$type], ENT_QUOTES, 'UTF-8') ?>, généré le <?= htmlspecialchars(date('d/m/Y à H:i:s', $date), ENT_QUOTES, 'UTF-8') ?>, <?= (int) $nombre ?> lignes.</p>
<?php else: ?>
    <h1>Document invalide</h1>
<?php endif; ?>
</main>
</body>
</html>
