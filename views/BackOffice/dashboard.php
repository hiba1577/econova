<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
// Module 5
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/CommentaireController.php';
// End Module 5

exigerAdmin();

$utilisateurController = new UtilisateurController();

$nbUtilisateurs = $utilisateurController->compterUtilisateurs();
$nbBloques = $utilisateurController->compterBloques();
$nbActifs = $nbUtilisateurs - $nbBloques;
$derniersInscrits = $utilisateurController->rechercherUtilisateurs('', '', '', 'recent', 1, 5);
// Module 5
$articleController = new ArticleController();
$commentaireController = new CommentaireController();
$nbArticles = $articleController->compterArticles();
$nbCommentaires = $commentaireController->compterTousCommentaires();
$nbCommentairesSignales = $commentaireController->compterSignales();
// End Module 5

// Données des graphiques (Chart.js) : un graphique = des libellés et des valeurs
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

$titre = 'Tableau de bord';
$menu = 'dashboard';
include __DIR__ . '/includes/header.php';
?>

        <div class="row">
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-vivora">
              <div class="inner">
                <h3><?= (int) $nbUtilisateurs ?></h3>
                <p>Utilisateurs inscrits</p>
              </div>
              <i class="small-box-icon bi bi-people-fill"></i>
              <a href="utilisateurs-liste.php" class="small-box-footer link-light link-underline-opacity-0">Voir la liste <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-success">
              <div class="inner">
                <h3><?= (int) $nbActifs ?></h3>
                <p>Comptes actifs</p>
              </div>
              <i class="small-box-icon bi bi-person-check"></i>
              <a href="utilisateurs-liste.php?statut=actif" class="small-box-footer link-light link-underline-opacity-0">Voir les comptes <i class="bi bi-arrow-right-circle"></i></a>
            </div>
          </div>
          <div class="col-lg-3 col-md-6">
            <div class="small-box text-bg-danger">
              <div class="inner">
                <h3><?= (int) $nbBloques ?></h3>
                <p>Comptes bloqués</p>
              </div>
              <i class="small-box-icon bi bi-person-lock"></i>
              <a href="utilisateurs-liste.php?statut=bloque" class="small-box-footer link-light link-underline-opacity-0">Voir les comptes <i class="bi bi-arrow-right-circle"></i></a>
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
          <!-- /Module 5 -->
        </div>

        <div class="row">
          <?php foreach ($graphiques as $cle => $g): ?>
            <?php include __DIR__ . '/includes/carte-graphique.php'; ?>
          <?php endforeach; ?>
        </div>

        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title">Derniers inscrits</h3>
            <div class="card-tools"><a href="utilisateur-ajout.php" class="btn btn-sm btn-vivora"><i class="bi bi-person-plus"></i> Ajouter</a></div>
          </div>
          <div class="card-body p-0">
            <table class="table table-striped mb-0">
              <thead>
                <tr><th>Inscription</th><th>Nom et prénom</th><th>E-mail</th><th>Rôle</th><th>Statut</th></tr>
              </thead>
              <tbody>
                <?php if (empty($derniersInscrits)): ?>
                  <tr><td colspan="5" class="text-center">Aucun utilisateur.</td></tr>
                <?php endif; ?>
                <?php foreach ($derniersInscrits as $u): ?>
                  <tr>
                    <td><?= htmlspecialchars(date('d/m/Y', strtotime($u['date_inscription']))) ?></td>
                    <td><a href="utilisateur-detail.php?id=<?= (int) $u['id'] ?>"><?= htmlspecialchars($u['prenom'] . ' ' . $u['nom']) ?></a></td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td><span class="badge <?= $u['role'] === 'admin' ? 'text-bg-dark' : 'text-bg-secondary' ?>"><?= htmlspecialchars($u['role']) ?></span></td>
                    <td><span class="badge <?= $u['statut'] === 'actif' ? 'text-bg-success' : 'text-bg-danger' ?>"><?= $u['statut'] === 'actif' ? 'Actif' : 'Bloqué' ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

  <script type="application/json" id="donnees-graphiques"><?= json_encode($graphiques, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js" integrity="sha512-CQBWl4fJHWbryGE+Pc7UAxWMUMNMWzWxF4SQo9CgkJIN1kx6djDQZjh3Y8SZ1d+6I+1zze6Z7kHXO7q3UyZAWw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <script src="assets/js/graphiques.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
