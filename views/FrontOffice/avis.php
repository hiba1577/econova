<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/AvisController.php';

$partenaireController = new PartenaireController();
$avisController = new AvisController();

$partenaireId = (int) ($_GET['partenaire'] ?? 0);
$partenaire = $partenaireId > 0 ? $partenaireController->getPartenaireById($partenaireId) : false;
if ($partenaireId > 0 && (!$partenaire || $partenaire['statut'] !== 'actif')) {
    $_SESSION['erreur'] = 'Ce partenaire est introuvable.';
    header('Location: avis.php');
    exit;
}

$partenaires = $partenaireController->readPartenairesActifs();
$avis = $partenaire ? $avisController->readAvisByPartenaire($partenaireId) : $avisController->readDerniers(30);
$globale = $avisController->moyenneGlobale();

$titre = $partenaire ? ('Avis sur ' . $partenaire['nom']) : 'Avis des utilisateurs';
$sousTitre = $partenaire
    ? ucfirst($partenaire['type']) . ' partenaire de Vivora'
    : 'Les notes et commentaires laissés par la communauté sur nos partenaires';
$pageActive = 'avis';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">

        <div class="formulaire-vivora mb-4">
          <div class="row gy-3 align-items-end">
            <div class="col-md-8">
              <label for="partenaire" class="form-label"><i class="bi bi-building-heart" aria-hidden="true"></i> Filtrer les avis par partenaire</label>
              <select id="partenaire" name="partenaire" class="form-select" onchange="window.location.href='avis.php?partenaire=' + encodeURIComponent(this.value);">
                <option value="0">Tous les partenaires</option>
                <?php foreach ($partenaires as $p): ?>
                  <option value="<?= (int) $p['id'] ?>" <?= $partenaireId === (int) $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4">
              <div class="bloc-score text-center">
                <p class="mb-1"><strong>Note moyenne</strong></p>
                <?php if ($partenaire): ?>
                  <?php $moyenne = $avisController->moyennePartenaire($partenaireId); ?>
                  <p class="mb-1">
                    <span class="etoiles grand" role="img" aria-label="Note moyenne : <?= $moyenne['moyenne'] !== null ? $moyenne['moyenne'] : '0' ?> sur 5"><?= $moyenne['moyenne'] !== null ? $avisController->etoiles($moyenne['moyenne']) : '☆☆☆☆☆' ?></span>
                  </p>
                  <p class="mb-0"><strong><?= $moyenne['moyenne'] !== null ? htmlspecialchars(str_replace('.', ',', (string) $moyenne['moyenne'])) : '—' ?>/5</strong> · <?= (int) $moyenne['nombre'] ?> avis</p>
                <?php else: ?>
                  <p class="mb-1">
                    <span class="etoiles grand" role="img" aria-label="Note moyenne : <?= $globale['moyenne'] !== null ? $globale['moyenne'] : '0' ?> sur 5"><?= $globale['moyenne'] !== null ? $avisController->etoiles($globale['moyenne']) : '☆☆☆☆☆' ?></span>
                  </p>
                  <p class="mb-0"><strong><?= $globale['moyenne'] !== null ? htmlspecialchars(str_replace('.', ',', (string) $globale['moyenne'])) : '—' ?>/5</strong> · <?= (int) $globale['nombre'] ?> avis</p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <?php if ($partenaire): ?>
          <p class="mb-4">
            <a href="partenaire-detail.php?id=<?= (int) $partenaire['id'] ?>#avis" class="btn btn-vivora btn-sm"><i class="bi bi-pencil-square" aria-hidden="true"></i> Donner mon avis sur ce partenaire</a>
            <a href="partenaire-detail.php?id=<?= (int) $partenaire['id'] ?>" class="btn btn-outline-vivora btn-sm">Voir la fiche du partenaire</a>
          </p>
        <?php endif; ?>

        <h2 class="h4 mb-3">Derniers avis</h2>
        <?php if (empty($avis)): ?>
          <p class="text-center">Aucun avis pour le moment. Soyez le premier à partager votre expérience sur la fiche d'un partenaire.</p>
        <?php endif; ?>
        <div class="row gy-4">
          <?php foreach ($avis as $a): ?>
            <div class="col-lg-6">
              <div class="carte-partenaire h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                  <div>
                    <h3 class="h6 mb-1"><?= htmlspecialchars($a['partenaire_nom'] ?? ($partenaire['nom'] ?? 'Partenaire supprimé')) ?></h3>
                    <p class="small text-muted mb-0">
                      Par <?= htmlspecialchars(($a['prenom'] ?? '') . ' ' . ($a['nom'] ?? 'Utilisateur supprimé')) ?>
                      le <?= htmlspecialchars(date('d/m/Y', strtotime($a['date_avis']))) ?>
                    </p>
                  </div>
                  <span class="etoiles" role="img" aria-label="Note : <?= (int) $a['note'] ?> sur 5"><?= $avisController->etoiles($a['note']) ?></span>
                </div>
                <?php if (trim((string) $a['commentaire']) !== ''): ?>
                  <p class="mb-2"><?= nl2br(htmlspecialchars($a['commentaire'])) ?></p>
                <?php else: ?>
                  <p class="mb-2 text-muted"><em>Avis sans commentaire.</em></p>
                <?php endif; ?>
                <a href="partenaire-detail.php?id=<?= (int) $a['partenaire_id'] ?>#avis" class="btn btn-outline-vivora btn-sm">Voir le partenaire</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
