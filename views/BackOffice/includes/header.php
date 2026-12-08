<?php
require_once __DIR__ . '/../../avatar.php';
$titre = $titre ?? 'Back office';
$menu = $menu ?? '';
$groupeUtilisateurs = in_array($menu, ['utilisateurs', 'utilisateur-ajout', 'journal'], true);
// Module 5
$groupeCommunaute = in_array($menu, ['articles', 'commentaires'], true);
require_once __DIR__ . '/../../../controllers/CommentaireController.php';
$nbCommentairesSignales = (new CommentaireController())->compterSignales();
// End Module 5
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($titre) ?> - Vivora Admin</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css">
  <link rel="stylesheet" href="assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="assets/css/adminlte.min.css">
  <link rel="stylesheet" href="assets/css/vivora-admin.css">
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

  <nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Menu"><i class="bi bi-list"></i></a>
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
              <i class="nav-icon bi bi-speedometer"></i>
              <p>Tableau de bord</p>
            </a>
          </li>

          <li class="nav-header">GESTION</li>

          <li class="nav-item <?= $groupeUtilisateurs ? 'menu-open' : '' ?>">
            <a href="#" class="nav-link <?= $groupeUtilisateurs ? 'active' : '' ?>">
              <i class="nav-icon bi bi-people"></i>
              <p>Utilisateurs <i class="nav-arrow bi bi-chevron-right"></i></p>
            </a>
            <ul class="nav nav-treeview">
              <li class="nav-item">
                <a href="utilisateurs-liste.php" class="nav-link <?= $menu === 'utilisateurs' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Liste des utilisateurs</p></a>
              </li>
              <li class="nav-item">
                <a href="utilisateur-ajout.php" class="nav-link <?= $menu === 'utilisateur-ajout' ? 'active' : '' ?>"><i class="nav-icon bi bi-circle"></i><p>Ajouter un utilisateur</p></a>
              </li>
              <li class="nav-item">
                <a href="journal.php" class="nav-link <?= $menu === 'journal' ? 'active' : '' ?>"><i class="nav-icon bi bi-journal-text" aria-hidden="true"></i><p>Journal d'audit</p></a>
              </li>
            </ul>
          </li>

          <li class="nav-header">AUTRES MODULES</li>

          <li class="nav-item">
            <a href="#" class="nav-link">
              <i class="nav-icon bi bi-grid"></i>
              <p>Autres modules</p>
            </a>
          </li>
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
            </ul>
          </li>
          <!-- /Module 5 -->
        </ul>
      </nav>
    </div>
  </aside>

  <main class="app-main">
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
