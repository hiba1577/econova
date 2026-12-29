<?php
$titre = $title;
$menu = 'rdv-' . $active;
$cssPage = [asset('css/vivora.css'), 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css'];
$jsPage = [asset('js/validation.js'), asset('js/creneaux.js')];
$dossier = ROOT . '/../views/BackOffice/includes';
require $dossier . '/header.php';
?>
<div class="container-fluid py-3">
  <?php foreach (flashes() as $f): ?>
    <div class="alert alert-<?= e($f['type']) ?> alert-dismissible" role="alert"><?= e($f['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button></div>
  <?php endforeach; ?>
  <?= $content ?>
</div>
<?php require $dossier . '/footer.php'; ?>
