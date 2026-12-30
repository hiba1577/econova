<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/PubliciteController.php';
require_once __DIR__ . '/../../controllers/AvisController.php';

$partenaireController = new PartenaireController();
$publiciteController = new PubliciteController();
$avisController = new AvisController();

$id = (int) ($_GET['id'] ?? 0);
$partenaire = $partenaireController->getPartenaireById($id);

if (!$partenaire || $partenaire['statut'] !== 'actif') {
    $_SESSION['erreur'] = 'Ce partenaire est introuvable.';
    header('Location: partenaires.php');
    exit;
}

$publicites = $publiciteController->readPublicitesActives($id);
$publiciteController->ajouterVues(array_column($publicites, 'id'));

$avisPartenaire = $avisController->readAvisByPartenaire($id);
$moyenneAvis = $avisController->moyennePartenaire($id);
$monAvis = estConnecte() ? $avisController->avisUtilisateur($id, $_SESSION['user']['id']) : false;

$titre = $partenaire['nom'];
$sousTitre = ucfirst($partenaire['type']) . ' partenaire de Vivora';
$pageActive = 'partenaires';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container" id="fiche-partenaire">
        <?php $zoneLecture = 'fiche-partenaire'; include __DIR__ . '/includes/lecture-vocale.php'; ?>
        <div class="row gy-4">
          <div class="col-lg-4">
            <div class="carte-partenaire text-center">
              <?php if (!empty($partenaire['logo'])): ?>
                <img src="../../uploads/<?= htmlspecialchars($partenaire['logo']) ?>" alt="Logo <?= htmlspecialchars($partenaire['nom']) ?>" class="logo-partenaire grand mb-3">
              <?php else: ?>
                <span class="logo-partenaire logo-vide grand mb-3"><i class="bi bi-building-heart" aria-hidden="true"></i></span>
              <?php endif; ?>
              <h2 class="h4"><?= htmlspecialchars($partenaire['nom']) ?></h2>
              <span class="badge badge-vivora mb-3"><?= htmlspecialchars(ucfirst($partenaire['type'])) ?></span>
              <?php $niveau = $partenaire['niveau_sponsor']; include __DIR__ . '/includes/badge-sponsor.php'; ?>
              <ul class="list-unstyled text-start mt-3">
                <li class="mb-2"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars($partenaire['adresse']) ?></li>
                <li class="mb-2"><i class="bi bi-envelope" aria-hidden="true"></i> <?= htmlspecialchars($partenaire['email']) ?></li>
                <li class="mb-2"><i class="bi bi-telephone" aria-hidden="true"></i> <?= htmlspecialchars($partenaire['telephone']) ?></li>
                <li class="mb-2"><i class="bi bi-calendar-check" aria-hidden="true"></i> Partenaire depuis le <?= htmlspecialchars(date('d/m/Y', strtotime($partenaire['date_debut']))) ?></li>
              </ul>
              <?php $score = $partenaireController->scoreAccessibilite($partenaire); ?>
              <div class="bloc-score text-start mb-3">
                <h3 class="h6 mb-1">Accessibilité du lieu</h3>
                <p class="mb-2">
                  <span class="etoiles grand" role="img" aria-label="Score d'accessibilité : <?= $score ?> sur 5"><?= $partenaireController->etoiles($score) ?></span>
                  <strong><?= $score ?>/5</strong>
                </p>
                <ul class="list-unstyled liste-criteres mb-0">
                  <?php foreach (PartenaireController::CRITERES as $cle => $libelle): ?>
                    <li class="<?= $partenaire[$cle] ? 'oui' : 'non' ?>">
                      <i class="bi <?= $partenaire[$cle] ? 'bi-check-circle-fill' : 'bi-x-circle' ?>" aria-hidden="true"></i>
                      <?= htmlspecialchars($libelle) ?> : <?= $partenaire[$cle] ? 'oui' : 'non' ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
              <a href="faire-don.php?partenaire=<?= (int) $partenaire['id'] ?>" class="btn btn-vivora btn-lg w-100"><i class="bi bi-heart" aria-hidden="true"></i> Faire un don</a>
            </div>
          </div>

          <div class="col-lg-8">
            <h3>À propos</h3>
            <p><?= nl2br(htmlspecialchars($partenaire['description'] ?? '')) ?></p>

            <h3 class="mt-4">Offres en cours</h3>
            <?php if (empty($publicites)): ?>
              <p>Ce partenaire n'a pas d'offre en cours.</p>
            <?php endif; ?>
            <div class="row gy-4">
              <?php foreach ($publicites as $pub): ?>
                <div class="col-md-6">
                  <div class="carte-publicite h-100">
                    <?php if (!empty($pub['image'])): ?>
                      <img src="../../uploads/<?= htmlspecialchars($pub['image']) ?>" alt="<?= htmlspecialchars($pub['titre']) ?>" class="img-fluid">
                    <?php endif; ?>
                    <div class="p-3">
                      <h4 class="h5"><?= htmlspecialchars($pub['titre']) ?></h4>
                      <p><?= htmlspecialchars($pub['description'] ?? '') ?></p>
                      <p class="small text-muted">Du <?= htmlspecialchars(date('d/m/Y', strtotime($pub['date_debut']))) ?> au <?= htmlspecialchars(date('d/m/Y', strtotime($pub['date_fin']))) ?></p>
                      <a href="pub-clic.php?id=<?= (int) $pub['id'] ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-vivora btn-sm">En savoir plus</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>

            <h3 id="avis" class="mt-4">Avis des utilisateurs</h3>
            <p class="mb-3">
              <span class="etoiles grand" role="img" aria-label="Note moyenne des avis : <?= $moyenneAvis['moyenne'] !== null ? $moyenneAvis['moyenne'] : '0' ?> sur 5"><?= $moyenneAvis['moyenne'] !== null ? $avisController->etoiles($moyenneAvis['moyenne']) : '☆☆☆☆☆' ?></span>
              <strong><?= $moyenneAvis['moyenne'] !== null ? htmlspecialchars(str_replace('.', ',', (string) $moyenneAvis['moyenne'])) : '—' ?>/5</strong>
              · <?= (int) $moyenneAvis['nombre'] ?> avis
              · <a href="avis.php?partenaire=<?= (int) $partenaire['id'] ?>">Voir tous les avis</a>
            </p>

            <?php if (empty($avisPartenaire)): ?>
              <p class="text-muted">Aucun avis pour le moment.</p>
            <?php else: ?>
              <div class="row gy-3 mb-4">
                <?php foreach ($avisPartenaire as $a): ?>
                  <div class="col-md-6">
                    <div class="carte-partenaire h-100">
                      <div class="d-flex justify-content-between align-items-start mb-2">
                        <p class="small text-muted mb-0">
                          <strong><?= htmlspecialchars(($a['prenom'] ?? '') . ' ' . ($a['nom'] ?? 'Utilisateur supprimé')) ?></strong><br>
                          le <?= htmlspecialchars(date('d/m/Y', strtotime($a['date_avis']))) ?>
                        </p>
                        <span class="etoiles" role="img" aria-label="Note : <?= (int) $a['note'] ?> sur 5"><?= $avisController->etoiles($a['note']) ?></span>
                      </div>
                      <?php if (trim((string) $a['commentaire']) !== ''): ?>
                        <p class="mb-2"><?= nl2br(htmlspecialchars($a['commentaire'])) ?></p>
                      <?php else: ?>
                        <p class="mb-2 text-muted"><em>Avis sans commentaire.</em></p>
                      <?php endif; ?>
                      <?php if (estConnecte() && ((int) $a['utilisateur_id'] === (int) $_SESSION['user']['id'] || estAdmin())): ?>
                        <form method="post" action="avis-supprimer.php" onsubmit="return confirm('Supprimer cet avis ?');">
                          <?= champJeton() ?>
                          <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                          <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash" aria-hidden="true"></i> Supprimer mon avis</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if (estConnecte()): ?>
              <div class="formulaire-vivora" id="formulaire-avis">
                <h3><?= $monAvis ? 'Modifier mon avis' : 'Donner mon avis' ?></h3>
                <form method="post" action="avis-enregistrer.php">
                  <?= champJeton() ?>
                  <input type="hidden" name="partenaire_id" value="<?= (int) $partenaire['id'] ?>">
                  <div class="mb-3">
                    <label class="form-label d-block" id="label-note" for="note">Votre note</label>
                    <select id="note" name="note" class="form-select w-auto" aria-labelledby="label-note" required>
                      <option value="5" <?= ($monAvis ? (int) $monAvis['note'] : 5) === 5 ? 'selected' : '' ?>>★★★★★ Excellent (5/5)</option>
                      <option value="4" <?= ($monAvis ? (int) $monAvis['note'] : 5) === 4 ? 'selected' : '' ?>>★★★★ Très bien (4/5)</option>
                      <option value="3" <?= ($monAvis ? (int) $monAvis['note'] : 5) === 3 ? 'selected' : '' ?>>★★★ Bien (3/5)</option>
                      <option value="2" <?= ($monAvis ? (int) $monAvis['note'] : 5) === 2 ? 'selected' : '' ?>>★★ Moyen (2/5)</option>
                      <option value="1" <?= ($monAvis ? (int) $monAvis['note'] : 5) === 1 ? 'selected' : '' ?>>★ Décevant (1/5)</option>
                    </select>
                  </div>
                  <div class="mb-3">
                    <label class="form-label" for="commentaire">Votre commentaire (facultatif)</label>
                    <textarea id="commentaire" name="commentaire" class="form-control" rows="3" maxlength="1000"><?= htmlspecialchars($monAvis['commentaire'] ?? '') ?></textarea>
                  </div>
                  <button type="submit" class="btn btn-vivora"><i class="bi bi-send" aria-hidden="true"></i> <?= $monAvis ? 'Mettre à jour mon avis' : 'Publier mon avis' ?></button>
                </form>
              </div>
            <?php else: ?>
              <p><a href="connexion.php">Connectez-vous</a> pour laisser un avis sur ce partenaire.</p>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
