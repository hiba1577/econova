<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/ProfilAccessibiliteController.php';
require_once __DIR__ . '/../../controllers/AvisController.php';

$types = ['association' => 'Associations', 'clinique' => 'Cliniques', 'pharmacie' => 'Pharmacies', 'sponsor' => 'Sponsors'];
$type = $_GET['type'] ?? '';
if (!isset($types[$type])) {
    $type = '';
}

$partenaireController = new PartenaireController();
$fauteuil = ($_GET['fauteuil'] ?? '') === '1';
$recherche = trim((string) ($_GET['q'] ?? ''));
$niveau = in_array($_GET['niveau'] ?? '', ['bronze', 'argent', 'or'], true) ? $_GET['niveau'] : '';
$partenaires = $partenaireController->readPartenairesActifs($type, $fauteuil, $recherche, $niveau);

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

// Notes moyennes laissées par les utilisateurs (avis)
$avisController = new AvisController();
$moyennesAvis = $avisController->moyennesPartenaires(array_column($partenaires, 'id'));

$titre = 'Nos partenaires';
$sousTitre = 'Associations, cliniques, pharmacies et sponsors engagés pour l\'inclusion';
$pageActive = 'partenaires';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">

        <div class="filtres-partenaires text-center mb-4">
          <?php $paramsBase = array_filter(['q' => $recherche, 'niveau' => $niveau, 'fauteuil' => $fauteuil ? '1' : '']); ?>
          <a href="partenaires.php<?= $paramsBase ? '?' . htmlspecialchars(http_build_query($paramsBase)) : '' ?>" class="btn <?= $type === '' ? 'btn-vivora' : 'btn-outline-vivora' ?> btn-sm m-1" <?= $type === '' ? 'aria-current="true"' : '' ?>>Tous</a>
          <?php foreach ($types as $cle => $libelle): ?>
            <a href="partenaires.php?<?= htmlspecialchars(http_build_query(array_filter(array_merge($paramsBase, ['type' => $cle])))) ?>" class="btn <?= $type === $cle ? 'btn-vivora' : 'btn-outline-vivora' ?> btn-sm m-1" <?= $type === $cle ? 'aria-current="true"' : '' ?>><?= htmlspecialchars($libelle) ?></a>
          <?php endforeach; ?>
          <div class="mt-2">
            <a href="partenaires.php?<?= htmlspecialchars(http_build_query(array_filter(array_merge($paramsBase, ['type' => $type, 'fauteuil' => $fauteuil ? '' : '1'])))) ?>" class="btn <?= $fauteuil ? 'btn-vivora' : 'btn-outline-vivora' ?> btn-sm m-1" aria-pressed="<?= $fauteuil ? 'true' : 'false' ?>">
              <i class="bi bi-person-wheelchair" aria-hidden="true"></i> Partenaires accessibles en fauteuil
            </a>
          </div>
          <?php if ($fauteuil): ?>
            <p class="small mt-2 mb-0">Seuls les lieux avec une rampe d'accès et un ascenseur sont affichés.</p>
          <?php endif; ?>
        </div>

        <form method="get" action="partenaires.php" class="formulaire-vivora mb-4" role="search">
          <?php if ($type !== ''): ?><input type="hidden" name="type" value="<?= htmlspecialchars($type) ?>"><?php endif; ?>
          <?php if ($fauteuil): ?><input type="hidden" name="fauteuil" value="1"><?php endif; ?>
          <div class="row g-3 align-items-end justify-content-center">
            <div class="col-md-5">
              <label for="q" class="form-label">Recherche</label>
              <input type="search" id="q" name="q" class="form-control" value="<?= htmlspecialchars($recherche) ?>">
            </div>
            <div class="col-md-3">
              <label for="niveau" class="form-label">Niveau sponsor</label>
              <select id="niveau" name="niveau" class="form-select">
                <option value="">Tous les niveaux</option>
                <?php foreach (['bronze' => 'Bronze', 'argent' => 'Argent', 'or' => 'Or'] as $cle => $libelle): ?>
                  <option value="<?= $cle ?>" <?= $niveau === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
              <button type="submit" class="btn btn-vivora">Filtrer</button>
              <a href="partenaires.php" class="btn btn-outline-vivora">Réinitialiser</a>
            </div>
          </div>
        </form>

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
            <p class="text-center">Aucun partenaire trouvé.</p>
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
                <?php $moy = $moyennesAvis[(int) $p['id']] ?? ['moyenne' => null, 'nombre' => 0]; ?>
                <p class="mb-2">
                  <?php if ($moy['nombre'] > 0): ?>
                    <span class="etoiles" role="img" aria-label="Note moyenne des avis : <?= $moy['moyenne'] ?> sur 5"><?= $avisController->etoiles($moy['moyenne']) ?></span>
                    <span class="small"><?= htmlspecialchars(str_replace('.', ',', (string) $moy['moyenne'])) ?>/5 · <?= (int) $moy['nombre'] ?> avis</span>
                  <?php else: ?>
                    <span class="small text-muted">Aucun avis pour le moment</span>
                  <?php endif; ?>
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
