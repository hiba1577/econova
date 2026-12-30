<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/PubliciteController.php';
require_once __DIR__ . '/../../controllers/DonController.php';
require_once __DIR__ . '/../../controllers/CampagneController.php';
// Module 5
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';
require_once __DIR__ . '/../../controllers/ActiviteController.php';
require_once __DIR__ . '/../../controllers/CategorieController.php';
require_once __DIR__ . '/../../controllers/EvenementController.php';
require_once __DIR__ . '/../../controllers/LieuController.php';
require_once __DIR__ . '/../../controllers/AvisController.php';
// End Module 5

exigerAdmin();

$utilisateurController = new UtilisateurController();
$partenaireController = new PartenaireController();
$publiciteController = new PubliciteController();
$donController = new DonController();

$nbUtilisateurs = $utilisateurController->compterUtilisateurs();
$nbBloques = $utilisateurController->compterBloques();
$nbPartenaires = $partenaireController->compterPartenaires();
$nbPublicites = $publiciteController->compterActives();
$totalDons = $donController->totalValide();
$nbEnAttente = $donController->compterEnAttente();
$derniersDons = $donController->derniersDons(5);
$besoins = $utilisateurController->compterParBesoin();
$donPhysiqueController = new DonPhysiqueController();
$nbPhysiques = $donController->compterPhysiques();
$statistiquesPhysiques = $donPhysiqueController->statistiquesParCategorie();
$publicitesBientotExpirees = $publiciteController->bientotExpirees(7);
$nbActifs = $nbUtilisateurs - $nbBloques;
$derniersInscrits = $utilisateurController->rechercherUtilisateurs('', '', '', 'recent', 1, 5);
// Module 5
$articleController = new ArticleController();
$commentaireController = new CommentaireController();
$nbArticles = $articleController->compterArticles();
$nbCommentaires = $commentaireController->compterTousCommentaires();
$nbCommentairesSignales = $commentaireController->compterSignales();
// Module 2 : activités adaptées
$nbActivites = (new ActiviteController())->compterActivites('active');
$nbCategoriesActivites = (new CategorieController())->compterCategories();
// Module 4 : lieux et événements
$nbLieux = count(Lieu::trouverTous());
$nbEvenements = count(Evenement::trouverTous());
// Avis
$avisController = new AvisController();
$nbAvis = $avisController->compterTous();
$nbAvisSignales = $avisController->compterSignales();
$statsAvis = $avisController->moyenneGlobale();
// End Module 5

// Données des graphiques (Chart.js) : un graphique = des libellés et des valeurs
$campagneController = new CampagneController();
$mois = $donController->donsParMois(6);
$top = array_slice(array_filter($donController->donsParPartenaire(), function ($p) {
    return $p['total_valide'] > 0;
}), 0, 5);
$campagnes = $campagneController->readCampagne();
$publicitesTaux = $publiciteController->readPublicite('', '', 'taux');
$inscriptions = $utilisateurController->inscriptionsParMois(6);
$repartition = $utilisateurController->repartitionComptes();

$graphiques = [
    'inscriptions' => [
        'titre' => 'Inscriptions par mois',
        'libelles' => array_column($inscriptions, 'libelle'),
        'valeurs' => array_column($inscriptions, 'total'),
        'unite' => 'inscription(s)', 'decimales' => 0, 'horizontal' => false, 'max' => null,
        'colonne' => 'col-lg-8', 'colonneLibelle' => 'Mois', 'colonneValeur' => 'Inscriptions'
    ],
    'repartition' => [
        'titre' => 'Répartition des comptes',
        'libelles' => ['Actifs (e-mail vérifié)', 'Bloqués', 'Non vérifiés'],
        'valeurs' => [$repartition['actifs'], $repartition['bloques'], $repartition['non_verifies']],
        'unite' => 'compte(s)', 'decimales' => 0, 'horizontal' => true, 'max' => null,
        'colonne' => 'col-lg-4', 'colonneLibelle' => 'Comptes', 'colonneValeur' => 'Nombre'
    ],
    'mois' => [
        'titre' => 'Dons financiers validés par mois',
        'libelles' => array_column($mois, 'libelle'),
        'valeurs' => array_column($mois, 'total'),
        'unite' => 'DT', 'decimales' => 2, 'horizontal' => false, 'max' => null,
        'colonne' => 'col-lg-8', 'colonneLibelle' => 'Mois', 'colonneValeur' => 'Total validé'
    ],
    'categories' => [
        'titre' => 'Dons physiques par catégorie',
        'libelles' => array_column($statistiquesPhysiques, 'libelle'),
        'valeurs' => array_column($statistiquesPhysiques, 'nombre'),
        'unite' => 'don(s)', 'decimales' => 0, 'horizontal' => true, 'max' => null,
        'colonne' => 'col-lg-4', 'colonneLibelle' => 'Catégorie', 'colonneValeur' => 'Nombre'
    ],
    'partenaires' => [
        'titre' => 'Top 5 des partenaires qui reçoivent le plus',
        'libelles' => array_column($top, 'nom'),
        'valeurs' => array_map('floatval', array_column($top, 'total_valide')),
        'unite' => 'DT', 'decimales' => 2, 'horizontal' => true, 'max' => null,
        'colonne' => 'col-lg-6', 'colonneLibelle' => 'Partenaire', 'colonneValeur' => 'Dons financiers validés'
    ],
    'campagnes' => [
        'titre' => 'Progression des campagnes',
        'libelles' => array_column($campagnes, 'titre'),
        'valeurs' => array_map([$campagneController, 'progression'], $campagnes),
        'unite' => '%', 'decimales' => 0, 'horizontal' => true, 'max' => 100,
        'colonne' => 'col-lg-6', 'colonneLibelle' => 'Campagne', 'colonneValeur' => 'Objectif atteint'
    ],
    'publicites' => [
        'titre' => 'Taux de clic des publicités',
        'libelles' => array_column($publicitesTaux, 'titre'),
        'valeurs' => array_map('floatval', array_column($publicitesTaux, 'taux_clic')),
        'unite' => '%', 'decimales' => 1, 'horizontal' => true, 'max' => null,
        'colonne' => 'col-12', 'colonneLibelle' => 'Publicité', 'colonneValeur' => 'Taux de clic'
    ]
];
// Une phrase de résumé pour les lecteurs d'écran : la plus grande valeur
foreach ($graphiques as $cle => $g) {
    $resume = 'aucune donnée';
    if (!empty($g['valeurs'])) {
        $index = array_search(max($g['valeurs']), $g['valeurs']);
        $resume = 'valeur la plus haute : ' . $g['libelles'][$index] . ' (' . number_format($g['valeurs'][$index], $g['decimales'], ',', ' ') . ' ' . $g['unite'] . '). Détail dans le tableau sous le graphique.';
    }
    $graphiques[$cle]['resume'] = $resume;
}

$statuts = [
    'en_attente' => ['En attente', 'text-bg-warning'],
    'valide' => ['Validé', 'text-bg-success'],
    'refuse' => ['Refusé', 'text-bg-danger'],
    'recu' => ['Reçu', 'text-bg-info']
];

$titre = 'Tableau de bord';
$menu = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

        <?php if (!empty($publicitesBientotExpirees)): ?>
          <div class="alert alert-warning" role="alert">
            <h2 class="h6 alert-heading"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> <?= count($publicitesBientotExpirees) ?> publicité(s) expirent dans moins de 7 jours</h2>
            <ul class="mb-0">
              <?php foreach ($publicitesBientotExpirees as $pub): ?>
                <li>
                  <a href="publicite-modifier.php?id=<?= (int) $pub['id'] ?>"><?= htmlspecialchars($pub['titre']) ?></a>
                  (<?= htmlspecialchars($pub['partenaire_nom']) ?>) :
                  <?php if ((int) $pub['jours_restants'] === 0): ?>
                    expire aujourd'hui
                  <?php else: ?>
                    encore <?= (int) $pub['jours_restants'] ?> jour(s), jusqu'au <?= htmlspecialchars(date('d/m/Y', strtotime($pub['date_fin']))) ?>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <div class="row">
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-vivora">
              <div class="inner">
                <h3><?= (int) $nbUtilisateurs ?></h3>
                <p>Utilisateurs inscrits</p>
              </div>
              <i class="small-box-icon bi bi-people-fill" aria-hidden="true"></i>
              <a href="utilisateurs-liste.php" class="small-box-footer link-light link-underline-opacity-0">Voir la liste <i class="bi bi-arrow-right-circle" aria-hidden="true"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-danger">
              <div class="inner">
                <h3><?= (int) $nbBloques ?></h3>
                <p>Comptes bloqués</p>
              </div>
              <i class="small-box-icon bi bi-person-lock" aria-hidden="true"></i>
              <a href="utilisateurs-liste.php?statut=bloque" class="small-box-footer link-light link-underline-opacity-0">Voir les comptes <i class="bi bi-arrow-right-circle" aria-hidden="true"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-info">
              <div class="inner">
                <h3><?= (int) $nbPartenaires ?></h3>
                <p>Partenaires</p>
              </div>
              <i class="small-box-icon bi bi-building" aria-hidden="true"></i>
              <a href="partenaires-liste.php" class="small-box-footer link-light link-underline-opacity-0">Voir les partenaires <i class="bi bi-arrow-right-circle" aria-hidden="true"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-primary">
              <div class="inner">
                <h3><?= (int) $nbPublicites ?></h3>
                <p>Publicités actives</p>
              </div>
              <i class="small-box-icon bi bi-megaphone" aria-hidden="true"></i>
              <a href="publicites-liste.php" class="small-box-footer link-light link-underline-opacity-0">Voir les publicités <i class="bi bi-arrow-right-circle" aria-hidden="true"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-success">
              <div class="inner">
                <h3><?= htmlspecialchars(number_format($totalDons, 2, ',', ' ')) ?> <sup class="fs-5">DT</sup></h3>
                <p>Total des dons financiers validés</p>
              </div>
              <i class="small-box-icon bi bi-cash-coin" aria-hidden="true"></i>
              <a href="dons-par-partenaire.php" class="small-box-footer link-light link-underline-opacity-0">Dons par partenaire <i class="bi bi-arrow-right-circle" aria-hidden="true"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-warning">
              <div class="inner">
                <h3><?= (int) $nbEnAttente ?></h3>
                <p>Dons en attente</p>
              </div>
              <i class="small-box-icon bi bi-hourglass-split" aria-hidden="true"></i>
              <a href="dons-liste.php?statut=en_attente" class="small-box-footer link-dark link-underline-opacity-0">Traiter les dons <i class="bi bi-arrow-right-circle" aria-hidden="true"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-vivora-corail">
              <div class="inner">
                <h3><?= (int) $nbPhysiques ?></h3>
                <p>Dons physiques</p>
              </div>
              <i class="small-box-icon bi bi-box2-heart" aria-hidden="true"></i>
              <a href="dons-liste.php?type=physique" class="small-box-footer link-light link-underline-opacity-0">Voir les dons physiques <i class="bi bi-arrow-right-circle" aria-hidden="true"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-warning">
              <div class="inner">
                <h3><?= (int) $repartition['non_verifies'] ?></h3>
                <p>E-mails non vérifiés</p>
              </div>
              <i class="small-box-icon bi bi-envelope-exclamation" aria-hidden="true"></i>
              <a href="utilisateurs-liste.php?statut=non_verifie" class="small-box-footer link-dark link-underline-opacity-0">Voir les comptes <i class="bi bi-arrow-right-circle" aria-hidden="true"></i></a>
            </div>
          </div>
          <!-- Module 2 : Activités adaptées -->
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-success">
              <div class="inner"><h3><?= (int) $nbActivites ?></h3><p>Activités adaptées (<?= (int) $nbCategoriesActivites ?> catégories)</p></div>
              <i class="small-box-icon bi bi-activity"></i>
              <a href="activites-liste.php" class="small-box-footer link-light link-underline-opacity-0">Gérer les activités <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <!-- Module 4 : Lieux et événements -->
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-warning">
              <div class="inner"><h3><?= (int) $nbLieux ?></h3><p>Lieux accessibles</p></div>
              <i class="small-box-icon bi bi-geo-alt"></i>
              <a href="lieux-liste.php" class="small-box-footer link-dark link-underline-opacity-0">Gérer les lieux <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-primary">
              <div class="inner"><h3><?= (int) $nbEvenements ?></h3><p>Événements</p></div>
              <i class="small-box-icon bi bi-calendar-event"></i>
              <a href="evenements-dashboard.php" class="small-box-footer link-light link-underline-opacity-0">Statistiques <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <!-- Module 5 -->
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-vivora">
              <div class="inner"><h3><?= (int) $nbArticles ?></h3><p>Articles publiés</p></div>
              <i class="small-box-icon bi bi-newspaper"></i>
              <a href="articles-liste.php" class="small-box-footer link-light link-underline-opacity-0">Voir les articles <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-info">
              <div class="inner"><h3><?= (int) $nbCommentaires ?></h3><p>Commentaires</p></div>
              <i class="small-box-icon bi bi-chat-left-text"></i>
              <a href="commentaires-liste.php" class="small-box-footer link-light link-underline-opacity-0">Voir les commentaires <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-danger">
              <div class="inner"><h3><?= (int) $nbCommentairesSignales ?></h3><p>Commentaires signalés</p></div>
              <i class="small-box-icon bi bi-flag-fill"></i>
              <a href="commentaires-liste.php?filtre=signales" class="small-box-footer link-light link-underline-opacity-0">Modérer <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <!-- Avis -->
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-vivora">
              <div class="inner"><h3><?= (int) $nbAvis ?></h3><p>Avis publiés</p></div>
              <i class="small-box-icon bi bi-star-half"></i>
              <a href="avis-liste.php" class="small-box-footer link-light link-underline-opacity-0">Voir les avis <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-info">
              <div class="inner"><h3><?= $statsAvis['moyenne'] !== null ? htmlspecialchars(str_replace('.', ',', (string) $statsAvis['moyenne'])) : '—' ?> <sup class="fs-5">/5</sup></h3><p>Note moyenne des partenaires</p></div>
              <i class="small-box-icon bi bi-star-fill"></i>
              <a href="../FrontOffice/avis.php" class="small-box-footer link-light link-underline-opacity-0">Voir la page publique <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-danger">
              <div class="inner"><h3><?= (int) $nbAvisSignales ?></h3><p>Avis signalés</p></div>
              <i class="small-box-icon bi bi-flag"></i>
              <a href="avis-liste.php?filtre=signales" class="small-box-footer link-light link-underline-opacity-0">Modérer <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <!-- /Avis -->
          <!-- /Module 5 -->
        </div>

        <div class="row">
          <div class="col-lg-8">
            <div class="card mb-4">
              <div class="card-header">
                <h3 class="card-title">Derniers dons</h3>
                <div class="card-tools"><a href="dons-liste.php" class="btn btn-sm btn-vivora">Tous les dons</a></div>
              </div>
              <div class="card-body p-0">
                <table class="table table-striped mb-0">
                  <thead>
                    <tr><th>Date</th><th>Donateur</th><th>Partenaire</th><th>Montant / détail</th><th>Statut</th></tr>
                  </thead>
                  <tbody>
                    <?php if (empty($derniersDons)): ?>
                      <tr><td colspan="5" class="text-center">Aucun don.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($derniersDons as $d): ?>
                      <tr>
                        <td><?= htmlspecialchars(date('d/m/Y', strtotime($d['date_don']))) ?></td>
                        <td><?= $d['utilisateur_nom'] !== null ? htmlspecialchars($d['utilisateur_prenom'] . ' ' . $d['utilisateur_nom']) : '<em>Compte supprimé</em>' ?></td>
                        <td><?= htmlspecialchars($d['partenaire_nom']) ?></td>
                        <td><a href="don-detail.php?id=<?= (int) $d['id'] ?>"><?= htmlspecialchars($donController->detail($d)) ?></a></td>
                        <td><span class="badge <?= $statuts[$d['statut']][1] ?>"><?= $statuts[$d['statut']][0] ?></span></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          <div class="col-lg-4">
            <div class="card mb-4">
              <div class="card-header"><h3 class="card-title">Besoins d'accessibilité</h3></div>
              <div class="card-body">
                <ul class="list-group list-group-flush">
                  <li class="list-group-item d-flex justify-content-between"><span><i class="bi bi-eye" aria-hidden="true"></i> Visuel</span><span class="badge text-bg-vivora"><?= (int) $besoins['visuel'] ?></span></li>
                  <li class="list-group-item d-flex justify-content-between"><span><i class="bi bi-person-wheelchair" aria-hidden="true"></i> Moteur</span><span class="badge text-bg-vivora"><?= (int) $besoins['moteur'] ?></span></li>
                  <li class="list-group-item d-flex justify-content-between"><span><i class="bi bi-ear" aria-hidden="true"></i> Auditif</span><span class="badge text-bg-vivora"><?= (int) $besoins['auditif'] ?></span></li>
                </ul>
                <a href="utilisateurs-par-besoin.php" class="btn btn-outline-vivora btn-sm mt-3">Voir le détail</a>
              </div>
            </div>
            <div class="card mb-4">
              <div class="card-header"><h3 class="card-title">Dons physiques par catégorie</h3></div>
              <div class="card-body p-0">
                <table class="table table-sm table-striped mb-0">
                  <thead><tr><th>Catégorie</th><th class="text-end">Dons</th><th class="text-end">En attente</th><th class="text-end">Reçus</th></tr></thead>
                  <tbody>
                    <?php foreach ($statistiquesPhysiques as $cle => $s): ?>
                      <tr>
                        <td><a href="dons-liste.php?categorie=<?= $cle ?>"><?= htmlspecialchars($s['libelle']) ?></a></td>
                        <td class="text-end"><?= $s['nombre'] ?></td>
                        <td class="text-end"><?= $s['nombre_attente'] ?></td>
                        <td class="text-end"><?= $s['nombre_recus'] ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

        <h2 class="h5 mb-3"><i class="bi bi-bar-chart" aria-hidden="true"></i> Statistiques</h2>
        <div class="row">
          <?php foreach ($graphiques as $cle => $g): ?>
            <?php include __DIR__ . '/includes/carte-graphique.php'; ?>
          <?php endforeach; ?>
        </div>

  <script type="application/json" id="donnees-graphiques"><?= json_encode($graphiques, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js" integrity="sha512-CQBWl4fJHWbryGE+Pc7UAxWMUMNMWzWxF4SQo9CgkJIN1kx6djDQZjh3Y8SZ1d+6I+1zze6Z7kHXO7q3UyZAWw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script src="assets/js/graphiques.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
