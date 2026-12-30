<?php
require_once __DIR__ . '/../../avatar.php';
$titre = $titre ?? 'Back office';
$menu = $menu ?? '';
$cssPage = $cssPage ?? [];
$groupeUtilisateurs = in_array($menu, ['utilisateurs', 'utilisateur-ajout', 'par-besoin', 'journal'], true);
$groupePartenariats = in_array($menu, ['partenaires', 'partenaire-ajout', 'publicites', 'publicite-ajout'], true);
$groupeDons = in_array($menu, ['dons', 'dons-physiques', 'dons-partenaire', 'campagnes', 'campagne-ajout'], true);
// Module 5
$groupeCommunaute = in_array($menu, ['articles', 'commentaires', 'moderer-contenus', 'mots-interdits'], true);
$groupeActivites = in_array($menu, ['activites', 'activite-ajout', 'categories', 'categorie-ajout', 'activites-categorie'], true);
$groupeLieux = in_array($menu, ['le-dashboard', 'lieux', 'lieu-ajout', 'evenements', 'evenement-ajout', 'participations'], true);
// Avis
$groupeAvis = in_array($menu, ['avis', 'avis-signales'], true);
require_once __DIR__ . '/../../../controllers/CommentaireController.php';
$nbCommentairesSignales = (new CommentaireController())->compterSignales();
// Avis
require_once __DIR__ . '/../../../controllers/AvisController.php';
$nbAvisSignales = (new AvisController())->compterSignales();
// Assistant IA
require_once __DIR__ . '/../../../controllers/AssistantController.php';
$nbLogsAssistant = (new AssistantController())->compterLogs();
// End Module 5
?>
<!DOCTYPE html>
<html lang="fr" class="<?= htmlspecialchars(classesAccessibilite()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($titre) ?> - Vivora Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/adminlte.min.css">
  <link rel="stylesheet" href="assets/css/vivora-admin.css">
<?php foreach ($cssPage as $css): ?>
  <link rel="stylesheet" href="<?= htmlspecialchars($css) ?>">
<?php endforeach; ?>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="skip-links"><a href="#contenu" class="lien-evitement">Aller au contenu</a></div>
<div class="app-wrapper">

  <nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Menu"><i class="bi bi-list" aria-hidden="true"></i></a>
        </li>
        <li class="nav-item d-none d-md-block"><a href="dashboard.php" class="nav-link">Tableau de bord</a></li>
        <li class="nav-item d-none d-md-block"><a href="../FrontOffice/index.php" class="nav-link">Voir le site</a></li>
      </ul>
      <ul class="navbar-nav ms-auto">
        <li class="nav-item dropdown user-menu">
          <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
            <?= afficherAvatar($_SESSION['user']['prenom'], $_SESSION['user']['nom'], $_SESSION['user']['photo'] ?? null, 'mini') ?>
            <span class="d-none d-md-inline"><?= htmlspecialchars($_SESSION['user']['prenom'] . ' ' . $_SESSION['user']['nom']) ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
            <li class="user-header text-bg-vivora">
              <?= afficherAvatar($_SESSION['user']['prenom'], $_SESSION['user']['nom'], $_SESSION['user']['photo'] ?? null, 'grand') ?>
              <p>
                <?= htmlspecialchars($_SESSION['user']['prenom'] . ' ' . $_SESSION['user']['nom']) ?>
                <small><?= htmlspecialchars($_SESSION['user']['email']) ?></small>
              </p>
            </li>
            <li class="user-footer">
              <a href="../FrontOffice/mon-profil.php" class="btn btn-default btn-flat">Mon profil</a>
              <a href="../FrontOffice/deconnexion.php?jeton=<?= creerJeton() ?>" class="btn btn-default btn-flat float-end">Déconnexion</a>
            </li>
          </ul>
        </li>
      </ul>
    </div>
  </nav>

  <aside class="app-sidebar sidebar-vivora shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
      <a href="dashboard.php" class="brand-link">
        <img src="assets/img/AdminLTELogo.png" alt="Vivora" class="brand-image opacity-75 shadow">
        <span class="brand-text fw-light">Vivora Admin</span>
      </a>
    </div>
    <div class="sidebar-wrapper">
      <nav class="mt-2">
        <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="navigation" data-accordion="false">
          <li class="nav-item">
            <a href="dashboard.php" class="nav-link <?= $menu === 'dashboard' ? 'active' : '' ?>">
              <i class="nav-icon bi bi-speedometer" aria-hidden="true"></i>
              <p>Tableau de bord</p>
            </a>
          </li>

          <li class="nav-header">GESTION</li>

          <li class="nav-item <?= $groupeUtilisateurs ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link <?= $groupeUtilisateurs ? 'active' : '' ?>">
              <i class="nav-icon bi bi-people" aria-hidden="true"></i>
              <p>Utilisateurs <i class="nav-arrow bi bi-chevron-right" aria-hidden="true"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="utilisateurs-liste.php" class="nav-link <?= $menu === 'utilisateurs' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Liste des utilisateurs</p></a>
              </li>
              <li class="nav-item">
                <a href="utilisateur-ajout.php" class="nav-link <?= $menu === 'utilisateur-ajout' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Ajouter un utilisateur</p></a>
              </li>
              <li class="nav-item">
                <a href="utilisateurs-par-besoin.php" class="nav-link <?= $menu === 'par-besoin' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Utilisateurs par besoin</p></a>
              </li>
              <li class="nav-item">
                <a href="journal.php" class="nav-link <?= $menu === 'journal' ? 'active' : '' ?>"><i class="nav-icon bi bi-journal-text" aria-hidden="true"></i><p>Journal d'audit</p></a>
              </li>
            </ul>
          </li>

          <li class="nav-item <?= $groupePartenariats ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link <?= $groupePartenariats ? 'active' : '' ?>">
              <i class="nav-icon bi bi-building" aria-hidden="true"></i>
              <p>Partenariats <i class="nav-arrow bi bi-chevron-right" aria-hidden="true"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="partenaires-liste.php" class="nav-link <?= $menu === 'partenaires' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Partenaires</p></a>
              </li>
              <li class="nav-item">
                <a href="partenaire-ajout.php" class="nav-link <?= $menu === 'partenaire-ajout' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Ajouter un partenaire</p></a>
              </li>
              <li class="nav-item">
                <a href="publicites-liste.php" class="nav-link <?= $menu === 'publicites' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Publicités</p></a>
              </li>
              <li class="nav-item">
                <a href="publicite-ajout.php" class="nav-link <?= $menu === 'publicite-ajout' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Ajouter une publicité</p></a>
              </li>
            </ul>
          </li>

          <li class="nav-item <?= $groupeDons ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link <?= $groupeDons ? 'active' : '' ?>">
              <i class="nav-icon bi bi-heart" aria-hidden="true"></i>
              <p>Dons <i class="nav-arrow bi bi-chevron-right" aria-hidden="true"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="dons-liste.php" class="nav-link <?= $menu === 'dons' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Liste des dons</p></a>
              </li>
              <li class="nav-item">
                <a href="dons-liste.php?type=physique" class="nav-link <?= $menu === 'dons-physiques' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Dons physiques</p></a>
              </li>
              <li class="nav-item">
                <a href="dons-par-partenaire.php" class="nav-link <?= $menu === 'dons-partenaire' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Dons par partenaire</p></a>
              </li>
              <li class="nav-item">
                <a href="campagnes-liste.php" class="nav-link <?= $menu === 'campagnes' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Campagnes</p></a>
              </li>
              <li class="nav-item">
                <a href="campagne-ajout.php" class="nav-link <?= $menu === 'campagne-ajout' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Ajouter une campagne</p></a>
              </li>
            </ul>
          </li>
          <!-- Module 2 : Activités adaptées -->
          <li class="nav-header">ACTIVITÉS ADAPTÉES</li>
          <li class="nav-item <?= $groupeActivites ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link <?= $groupeActivites ? 'active' : '' ?>">
              <i class="nav-icon bi bi-activity"></i>
              <p>Activités adaptées <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item"><a href="activites-liste.php" class="nav-link <?= $menu === 'activites' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Activités</p></a></li>
              <li class="nav-item"><a href="activite-ajout.php" class="nav-link <?= $menu === 'activite-ajout' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Ajouter une activité</p></a></li>
              <li class="nav-item"><a href="categories-liste.php" class="nav-link <?= $menu === 'categories' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Catégories</p></a></li>
              <li class="nav-item"><a href="categorie-ajout.php" class="nav-link <?= $menu === 'categorie-ajout' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Ajouter une catégorie</p></a></li>
              <li class="nav-item"><a href="activites-par-categorie.php" class="nav-link <?= $menu === 'activites-categorie' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Activités par catégorie</p></a></li>
            </ul>
          </li>
          <!-- /Module 2 -->
          <!-- Module 4 : Lieux et événements -->
          <li class="nav-header">LIEUX ET ÉVÉNEMENTS</li>
          <li class="nav-item <?= $groupeLieux ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link <?= $groupeLieux ? 'active' : '' ?>">
              <i class="nav-icon bi bi-geo-alt"></i>
              <p>Lieux &amp; événements <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item"><a href="evenements-dashboard.php" class="nav-link <?= $menu === 'le-dashboard' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Statistiques</p></a></li>
              <li class="nav-item"><a href="lieux-liste.php" class="nav-link <?= $menu === 'lieux' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Lieux</p></a></li>
              <li class="nav-item"><a href="lieu-ajout.php" class="nav-link <?= $menu === 'lieu-ajout' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Ajouter un lieu</p></a></li>
              <li class="nav-item"><a href="evenements-liste.php" class="nav-link <?= $menu === 'evenements' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Événements</p></a></li>
              <li class="nav-item"><a href="evenement-ajout.php" class="nav-link <?= $menu === 'evenement-ajout' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Ajouter un événement</p></a></li>
              <li class="nav-item"><a href="evenements-participations.php" class="nav-link <?= $menu === 'participations' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Participations</p></a></li>
            </ul>
          </li>
          <!-- /Module 4 -->
          <!-- Module 3 : Rendez-vous santé -->
          <li class="nav-header">RENDEZ-VOUS SANTÉ</li>
          <li class="nav-item"><a href="rendez-vous.php?c=professionnel" class="nav-link <?= $menu === 'rdv-professionnel' ? 'active' : '' ?>"><i class="nav-icon bi bi-person-badge"></i><p>Professionnels</p></a></li>
          <li class="nav-item"><a href="rendez-vous.php?c=rendezvous" class="nav-link <?= $menu === 'rdv-rendezvous' ? 'active' : '' ?>"><i class="nav-icon bi bi-calendar-check"></i><p>Rendez-vous</p></a></li>
          <!-- /Module 3 -->
          <!-- Module 5 -->
          <li class="nav-header">COMMUNAUTÉ</li>

          <li class="nav-item <?= $groupeCommunaute ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link <?= $groupeCommunaute ? 'active' : '' ?>">
              <i class="nav-icon bi bi-chat-square-text"></i>
              <p>Communauté <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="articles-liste.php" class="nav-link <?= $menu === 'articles' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Articles</p></a>
              </li>
              <li class="nav-item">
                <a href="commentaires-liste.php" class="nav-link <?= $menu === 'commentaires' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-circle"></i><p>Commentaires
                  <?php if ($nbCommentairesSignales > 0): ?><span class="badge text-bg-danger float-end"><?= (int) $nbCommentairesSignales ?></span><?php endif; ?>
                  </p>
                </a>
              </li>
              <li class="nav-item">
                <a href="moderer-contenus.php" class="nav-link <?= $menu === 'moderer-contenus' ? 'active' : '' ?>"><i class="nav-icon bi bi-shield-check"></i><p>Modération automatique</p></a>
              </li>
              <li class="nav-item">
                <a href="mots-interdits.php" class="nav-link <?= $menu === 'mots-interdits' ? 'active' : '' ?>"><i class="nav-icon bi bi-slash-circle"></i><p>Mots interdits</p></a>
              </li>
            </ul>
          </li>
          <!-- /Module 5 -->

          <!-- Avis -->
          <li class="nav-header">AVIS</li>
          <li class="nav-item <?= $groupeAvis ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link <?= $groupeAvis ? 'active' : '' ?>">
              <i class="nav-icon bi bi-star-half" aria-hidden="true"></i>
              <p>Avis utilisateurs <i class="nav-arrow bi bi-chevron-right" aria-hidden="true"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="avis-liste.php" class="nav-link <?= $menu === 'avis' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Tous les avis</p></a>
              </li>
              <li class="nav-item">
                <a href="avis-liste.php?filtre=signales" class="nav-link <?= $menu === 'avis-signales' ? 'active' : '' ?>">
                  <i class="nav-icon bi bi-circle" aria-hidden="true"></i><p>Avis signalés
                  <?php if ($nbAvisSignales > 0): ?><span class="badge text-bg-danger float-end"><?= (int) $nbAvisSignales ?></span><?php endif; ?>
                  </p>
                </a>
              </li>
            </ul>
          </li>
          <!-- /Avis -->

          <!-- Assistant IA -->
          <li class="nav-header">ASSISTANT IA</li>
          <li class="nav-item">
            <a href="assistant-logs.php"
               class="nav-link <?= $menu === 'assistant-logs' ? 'active' : '' ?>">
              <i class="nav-icon bi bi-robot" aria-hidden="true"></i>
              <p>Conversations Vivi
                <?php if ($nbLogsAssistant > 0): ?>
                  <span class="badge text-bg-vivora float-end"><?= (int) $nbLogsAssistant ?></span>
                <?php endif; ?>
              </p>
            </a>
          </li>
          <!-- /Assistant IA -->
        </ul>
      </nav>
    </div>
  </aside>

  <main class="app-main" id="contenu" tabindex="-1">
    <div class="app-content-header">
      <div class="container-fluid">
        <div class="row">
          <div class="col-sm-6"><h3 class="mb-0"><?= htmlspecialchars($titre) ?></h3></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-end">
              <li class="breadcrumb-item"><a href="dashboard.php">Accueil</a></li>
              <li class="breadcrumb-item active" aria-current="page"><?= htmlspecialchars($titre) ?></li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <div class="app-content">
      <div class="container-fluid">
        <?php if (!empty($_SESSION['message'])): ?>
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
          </div>
          <?php unset($_SESSION['message']); ?>
        <?php endif; ?>
        <?php if (!empty($_SESSION['erreur'])): ?>
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($_SESSION['erreur']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
          </div>
          <?php unset($_SESSION['erreur']); ?>
        <?php endif; ?>
