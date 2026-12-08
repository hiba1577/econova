<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Description de la page (définie dans chaque vue avant l'include) -->
  <meta name="description" content="<?= htmlspecialchars($metaDescription ?? 'Vivora – Plateforme de santé et bien-être inclusif en Tunisie') ?>">

  <title><?= htmlspecialchars($titreOnglet ?? 'Vivora') ?> – Lieux & Événements accessibles</title>

  <!-- ── Favicon ──────────────────────────────────────────── -->
  <link rel="icon" href="<?= BASE_URL ?>public/assets/front/img/favicon.png" type="image/png">

  <!-- Polices -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&family=Poppins:wght@300;400;500;600;700&family=Raleway:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Template Medilab (fichiers locaux) -->
  <link rel="stylesheet" href="<?= BASE_URL ?>public/assets/front/vendor/bootstrap/css/bootstrap.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>public/assets/front/vendor/bootstrap-icons/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>public/assets/front/vendor/aos/aos.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>public/assets/front/vendor/glightbox/css/glightbox.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>public/assets/front/vendor/swiper/swiper-bundle.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>public/assets/front/css/main.css">

  <!-- Surcharges Vivora (après les CSS du template) -->
  <link rel="stylesheet" href="<?= BASE_URL ?>public/assets/front/css/vivora-front.css?v=2">
  <!-- Avis utilisateurs (Task 2) -->
  <link rel="stylesheet" href="<?= BASE_URL ?>public/assets/front/css/vivora-avis.css?v=1">
</head>
<body>

  <!-- ══════════════════════════════════════════════════════════
       BARRE D'ACCESSIBILITÉ
       Réservée au Module 1 – Accessibilité numérique
       Les boutons A+/A−, contraste, lecture facile seront
       branchés par le responsable du module 1.
  ══════════════════════════════════════════════════════════ -->
  <div id="barre-accessibilite" role="complementary" aria-label="Outils d'accessibilité">
    <div class="container-fluid">
      <span>Accessibilité :</span>
      <!-- Module 1 : insérer ici les boutons d'accessibilité -->
      <button aria-label="Augmenter la taille du texte" title="Texte plus grand">A+</button>
      <button aria-label="Diminuer la taille du texte" title="Texte plus petit">A−</button>
      <button aria-label="Basculer le mode contraste élevé" title="Contraste élevé">◑</button>
      <button aria-label="Activer la lecture facile" title="Lecture facile">📖</button>
    </div>
  </div>

  <!-- ══════════════════════════════════════════════════════════
       EN-TÊTE ET NAVIGATION (Medilab style)
  ══════════════════════════════════════════════════════════ -->
  <header id="header" class="header sticky-top" role="banner">
    <div class="branding d-flex align-items-center">
      <div class="container position-relative d-flex align-items-center justify-content-between">

        <a href="<?= BASE_URL ?>index.php" class="logo d-flex align-items-center" aria-label="Vivora – Accueil">
          <h1 class="sitename">Vivora</h1>
        </a>

        <nav id="navmenu" class="navmenu" role="navigation" aria-label="Navigation principale">
          <ul>
            <li><a href="<?= BASE_URL ?>index.php?controller=home&action=index" class="<?= ($pageActive ?? '') === 'accueil' ? 'active' : '' ?>">Accueil</a></li>
            <li class="dropdown">
              <a href="#"><span>Lieux &amp; Événements</span> <i class="bi bi-chevron-down toggle-dropdown"></i></a>
              <ul>
                <li><a href="<?= BASE_URL ?>index.php?controller=lieu&action=list">Lieux accessibles</a></li>
                <li><a href="<?= BASE_URL ?>index.php?controller=evenement&action=list">Événements</a></li>
              </ul>
            </li>
          </ul>
          <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
        </nav>

        <div class="d-flex align-items-center gap-2">
          <?php if (estConnecte()): ?>
            <span class="d-none d-md-inline"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['user']['prenom']) ?></span>
            <?php if (estAdmin()): ?>
              <a class="cta-btn d-none d-sm-block" href="<?= BASE_URL ?>index.php?controller=evenement&action=adminDashboard">Administration</a>
            <?php endif; ?>
            <!-- Task 2 : Mes avis -->
            <a class="btn btn-sm btn-outline-secondary d-none d-sm-inline"
               href="<?= BASE_URL ?>index.php?controller=avis&action=mesAvis"
               title="Mes avis">
              <i class="bi bi-star-half me-1"></i>Mes avis
            </a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>index.php?controller=auth&action=deconnexion&jeton=<?= htmlspecialchars(getCsrfToken()) ?>">Déconnexion</a>
          <?php else: ?>
            <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>index.php?controller=auth&action=connexion">Connexion</a>
            <a class="cta-btn d-none d-sm-block" href="<?= BASE_URL ?>index.php?controller=auth&action=inscription">Créer un compte</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </header>

  <main id="main" class="main" role="main">
