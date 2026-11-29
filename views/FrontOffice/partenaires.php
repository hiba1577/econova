<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/ProfilAccessibiliteController.php';

$types = ['association' => 'Associations', 'clinique' => 'Cliniques', 'pharmacie' => 'Pharmacies', 'sponsor' => 'Sponsors'];
$type = $_GET['type'] ?? '';
if (!isset($types[$type])) {
    $type = '';
}

$partenaireController = new PartenaireController();
$fauteuil = ($_GET['fauteuil'] ?? '') === '1';
$partenaires = $partenaireController->readPartenairesActifs($type, $fauteuil);

// Mettre en avant les partenaires adaptés aux besoins de l'utilisateur connecté
$profil = false;
$adaptes = [];
if (estConnecte()) {
    $profilController = new ProfilAccessibiliteController();
    $profil = $profilController->getProfilByUserId($_SESSION['user']['id']);
    foreach ($partenaires as $p) {
        if ($partenaireController->correspondAuProfil($p, $profil)) {
            $adaptes[] = $p['id'];
        }
    }
    usort($partenaires, function ($a, $b) use ($adaptes) {
        return (int) in_array($b['id'], $adaptes) - (int) in_array($a['id'], $adaptes);
    });
}
$besoinsUtiles = $profil && ($profil['besoin_moteur'] || $profil['besoin_auditif']);

$titre = 'Nos partenaires';
$sousTitre = 'Associations, cliniques, pharmacies et sponsors engagés pour l\'inclusion';
$pageActive = 'partenaires';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">

        <div class="filtres-partenaires text-center mb-4">
          <a href="partenaires.php<?= $fauteuil ? '?fauteuil=1' : '' ?>" class="btn <?= $type === '' ? 'btn-vivora' : 'btn-outline-vivora' ?> btn-sm m-1" <?= $type === '' ? 'aria-current="true"' : '' ?>>Tous</a>
          <?php foreach ($types as $cle => $libelle): ?>
            <a href="partenaires.php?<?= htmlspecialchars(http_build_query(array_filter(['type' => $cle, 'fauteuil' => $fauteuil ? '1' : '']))) ?>" class="btn <?= $type === $cle ? 'btn-vivora' : 'btn-outline-vivora' ?> btn-sm m-1" <?= $type === $cle ? 'aria-current="true"' : '' ?>><?= htmlspecialchars($libelle) ?></a>
          <?php endforeach; ?>
          <div class="mt-2">
            <a href="partenaires.php?<?= htmlspecialchars(http_build_query(array_filter(['type' => $type, 'fauteuil' => $fauteuil ? '' : '1']))) ?>" class="btn <?= $fauteuil ? 'btn-vivora' : 'btn-outline-vivora' ?> btn-sm m-1" aria-pressed="<?= $fauteuil ? 'true' : 'false' ?>">
              <i class="bi bi-person-wheelchair" aria-hidden="true"></i> Partenaires accessibles en fauteuil
            </a>
          </div>
          <?php if ($fauteuil): ?>
            <p class="small mt-2 mb-0">Seuls les lieux avec une rampe d'accès et un ascenseur sont affichés.</p>
          <?php endif; ?>
        </div>

        <?php if (estConnecte()): ?>
          <div class="bandeau-besoins mb-4" role="status">
            <i class="bi bi-universal-access" aria-hidden="true"></i>
            <?php if (!$besoinsUtiles): ?>
              Indiquez un besoin moteur ou auditif dans <a href="mon-profil.php">Mon profil</a> pour voir les partenaires adaptés à vos besoins.
            <?php elseif (empty($adaptes)): ?>
              Aucun partenaire de cette liste ne correspond encore à vos besoins.
            <?php else: ?>
              <strong><?= count($adaptes) ?> partenaire(s) adapté(s) à vos besoins</strong>
              (<?= $profil['besoin_moteur'] ? 'rampe d\'accès et ascenseur' : '' ?><?= $profil['besoin_moteur'] && $profil['besoin_auditif'] ? ', ' : '' ?><?= $profil['besoin_auditif'] ? 'accueil en langue des signes' : '' ?>) : ils sont affichés en premier.
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="row gy-4">
          <?php if (empty($partenaires)): ?>
            <p class="text-center">Aucun partenaire ne correspond à ces critères.</p>
          <?php endif; ?>
          <?php foreach ($partenaires as $p): ?>
            <div class="col-lg-4 col-md-6">
              <div class="carte-partenaire h-100 <?= in_array($p['id'], $adaptes) ? 'adapte' : '' ?> <?= $p['niveau_sponsor'] === 'or' ? 'sponsor-or-carte' : '' ?>">
                <?php if (in_array($p['id'], $adaptes)): ?>
                  <span class="badge badge-adapte mb-2"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Adapté à vos besoins</span>
                <?php endif; ?>
                <div class="d-flex align-items-center mb-3">
                  <?php if (!empty($p['logo'])): ?>
                    <img src="../../uploads/<?= htmlspecialchars($p['logo']) ?>" alt="Logo <?= htmlspecialchars($p['nom']) ?>" class="logo-partenaire me-3">
                  <?php else: ?>
                    <span class="logo-partenaire logo-vide me-3"><i class="bi bi-building-heart" aria-hidden="true"></i></span>
                  <?php endif; ?>
                  <div>
                    <h3 class="h5 mb-1"><?= htmlspecialchars($p['nom']) ?></h3>
                    <span class="badge badge-vivora"><?= htmlspecialchars(ucfirst($p['type'])) ?></span>
                    <?php $niveau = $p['niveau_sponsor']; include __DIR__ . '/includes/badge-sponsor.php'; ?>
                  </div>
                </div>
                <?php $score = $partenaireController->scoreAccessibilite($p); ?>
                <p class="mb-2">
                  <span class="etoiles" role="img" aria-label="Score d'accessibilité : <?= $score ?> sur 5"><?= $partenaireController->etoiles($score) ?></span>
                  <span class="small"><?= $score ?>/5 accessibilité</span>
                </p>
                <p><?= htmlspecialchars(mb_strimwidth($p['description'] ?? '', 0, 140, '...')) ?></p>
                <p class="small mb-3"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars($p['adresse']) ?></p>
                <a href="partenaire-detail.php?id=<?= (int) $p['id'] ?>" class="btn btn-outline-vivora btn-sm">Voir la fiche</a>
                <a href="faire-don.php?partenaire=<?= (int) $p['id'] ?>" class="btn btn-vivora btn-sm">Faire un don</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
