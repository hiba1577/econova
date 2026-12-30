<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/PubliciteController.php';
require_once __DIR__ . '/../../controllers/PartenaireController.php';
require_once __DIR__ . '/../../controllers/CampagneController.php';

$publiciteController = new PubliciteController();
$partenaireController = new PartenaireController();
$campagneController = new CampagneController();
$publicites = $publiciteController->readPublicitesActives();
$publiciteController->ajouterVues(array_column($publicites, 'id'));
$sponsors = $partenaireController->readSponsors();
$urgences = $campagneController->readCampagnesEnCours(true);

$titre = 'Accueil';
$pageActive = 'accueil';
include __DIR__ . '/includes/header.php';
?>

    <?php if (!empty($urgences)): ?>
      <section id="besoins-urgents" class="bandeau-urgent" aria-labelledby="titre-urgent">
        <div class="container">
          <h2 class="visually-hidden" id="titre-urgent">Besoins urgents</h2>
          <?php foreach ($urgences as $u): ?>
            <?php $jours = $campagneController->joursRestants($u); ?>
            <div class="ligne-urgent">
              <span class="etiquette-urgent"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i> Besoin urgent</span>
              <span class="texte-urgent">
                <strong><?= htmlspecialchars($u['titre']) ?></strong>
                <span class="d-none d-md-inline"> - <?= htmlspecialchars($u['partenaire_nom']) ?></span>
                - <?= $jours === 0 ? 'dernier jour' : 'encore ' . $jours . ' jour' . ($jours > 1 ? 's' : '') ?>
              </span>
              <a href="faire-don.php?campagne=<?= (int) $u['id'] ?>" class="btn btn-light btn-sm">Contribuer<span class="visually-hidden"> : <?= htmlspecialchars($u['titre']) ?></span></a>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <section id="hero" class="hero section light-background">
      <img src="assets/img/hero-bg.jpg" alt="" data-aos="fade-in">
      <div class="container position-relative">
        <div class="welcome position-relative" data-aos="fade-down" data-aos-delay="100">
          <h2>BIENVENUE SUR VIVORA</h2>
          <p>Vie + vitalité : la santé et le bien-être accessibles à tous</p>
          <?php $zoneLecture = 'besoins-urgents hero publicites'; include __DIR__ . '/includes/lecture-vocale.php'; ?>
        </div>

        <div class="content row gy-4">
          <div class="col-lg-4 d-flex align-items-stretch">
            <div class="why-box" data-aos="zoom-out" data-aos-delay="200">
              <h3>Pourquoi Vivora ?</h3>
              <p>Un seul compte et un seul profil d'accessibilité. La taille du texte, le contraste et le mode lecture facile s'adaptent à vos besoins sur toute la plateforme.</p>
              <div class="text-center">
                <?php if (estConnecte()): ?>
                  <a href="mon-profil.php" class="more-btn"><span>Mon profil</span> <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                <?php else: ?>
                  <a href="inscription.php" class="more-btn"><span>Créer mon compte</span> <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="col-lg-8 d-flex align-items-stretch">
            <div class="d-flex flex-column justify-content-center">
              <div class="row gy-4">
                <div class="col-xl-4 d-flex align-items-stretch">
                  <div class="icon-box" data-aos="zoom-out" data-aos-delay="300">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                    <h4>Besoin visuel</h4>
                    <p>Texte agrandi et contraste fort pour lire sans effort.</p>
                  </div>
                </div>
                <div class="col-xl-4 d-flex align-items-stretch">
                  <div class="icon-box" data-aos="zoom-out" data-aos-delay="400">
                    <i class="bi bi-person-wheelchair" aria-hidden="true"></i>
                    <h4>Besoin moteur</h4>
                    <p>Une navigation simple, au clavier, sans gestes compliqués.</p>
                  </div>
                </div>
                <div class="col-xl-4 d-flex align-items-stretch">
                  <div class="icon-box" data-aos="zoom-out" data-aos-delay="500">
                    <i class="bi bi-ear" aria-hidden="true"></i>
                    <h4>Besoin auditif</h4>
                    <p>Des informations écrites et claires, sans dépendre du son.</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section id="publicites" class="services section">
      <div class="container section-title" data-aos="fade-up">
        <h2>Offres de nos partenaires</h2>
        <p>Les annonces en cours des associations, cliniques, pharmacies et sponsors de Vivora</p>
      </div>

      <div class="container">
        <?php if (empty($publicites)): ?>
          <p class="text-center">Aucune offre en cours pour le moment.</p>
        <?php else: ?>
          <div class="carrousel-publicites" role="region" aria-roledescription="carrousel" aria-label="Offres de nos partenaires">
            <div class="d-flex justify-content-end mb-2">
              <button type="button" class="btn btn-outline-vivora btn-sm" data-carrousel="pause" aria-pressed="false">
                <span aria-hidden="true">⏸</span> <span data-carrousel-texte>Mettre en pause le défilement</span>
              </button>
            </div>
            <div class="swiper init-swiper">
              <script type="application/json" class="swiper-config">
                {
                  "rewind": true,
                  "speed": 600,
                  "autoplay": { "delay": 6000, "pauseOnMouseEnter": true, "disableOnInteraction": false },
                  "slidesPerView": 1,
                  "spaceBetween": 24,
                  "pagination": { "el": ".swiper-pagination", "clickable": true },
                  "navigation": { "nextEl": ".swiper-button-next", "prevEl": ".swiper-button-prev" },
                  "a11y": {
                    "prevSlideMessage": "Offre précédente",
                    "nextSlideMessage": "Offre suivante",
                    "paginationBulletMessage": "Aller à l'offre {{index}}",
                    "slideLabelMessage": "Offre {{index}} sur {{slidesLength}}"
                  },
                  "breakpoints": { "768": { "slidesPerView": 2 }, "1200": { "slidesPerView": 3 } }
                }
              </script>
              <div class="swiper-wrapper">
                <?php foreach ($publicites as $pub): ?>
                  <div class="swiper-slide">
                    <div class="carte-publicite h-100">
                      <?php if (!empty($pub['image'])): ?>
                        <img src="../../uploads/<?= htmlspecialchars($pub['image']) ?>" alt="<?= htmlspecialchars($pub['titre']) ?>" class="img-fluid">
                      <?php endif; ?>
                      <div class="p-4">
                        <span class="badge badge-vivora mb-2"><?= htmlspecialchars($pub['partenaire_nom']) ?></span>
                        <?php $niveau = $pub['niveau_sponsor']; include __DIR__ . '/includes/badge-sponsor.php'; ?>
                        <h3><?= htmlspecialchars($pub['titre']) ?></h3>
                        <p><?= htmlspecialchars($pub['description'] ?? '') ?></p>
                        <p class="small text-muted">Jusqu'au <?= htmlspecialchars(date('d/m/Y', strtotime($pub['date_fin']))) ?></p>
                        <a href="pub-clic.php?id=<?= (int) $pub['id'] ?>" target="_blank" rel="noopener noreferrer" class="btn btn-vivora btn-sm">En savoir plus<span class="visually-hidden"> (nouvel onglet)</span></a>
                        <a href="partenaire-detail.php?id=<?= (int) $pub['partenaire_id'] ?>" class="btn btn-outline-vivora btn-sm">Voir le partenaire</a>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
              <div class="swiper-pagination"></div>
              <div class="swiper-button-prev"></div>
              <div class="swiper-button-next"></div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <?php if (!empty($sponsors)): ?>
      <section id="sponsors" class="section">
        <div class="container section-title" data-aos="fade-up">
          <h2>Nos sponsors</h2>
          <p>Merci aux partenaires qui soutiennent Vivora</p>
        </div>
        <div class="container">
          <div class="row gy-4 justify-content-center">
            <?php foreach ($sponsors as $s): ?>
              <div class="col-lg-3 col-md-4 col-6">
                <a href="partenaire-detail.php?id=<?= (int) $s['id'] ?>" class="carte-sponsor niveau-<?= htmlspecialchars($s['niveau_sponsor']) ?>">
                  <?php if (!empty($s['logo'])): ?>
                    <img src="../../uploads/<?= htmlspecialchars($s['logo']) ?>" alt="" class="logo-partenaire mb-2">
                  <?php else: ?>
                    <span class="logo-partenaire logo-vide mb-2"><i class="bi bi-building-heart" aria-hidden="true"></i></span>
                  <?php endif; ?>
                  <strong><?= htmlspecialchars($s['nom']) ?></strong>
                  <?php $niveau = $s['niveau_sponsor']; include __DIR__ . '/includes/badge-sponsor.php'; ?>
                </a>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <section id="services" class="services section light-background">
      <div class="container section-title" data-aos="fade-up">
        <h2>Nos services</h2>
        <p>Cinq modules, un même compte utilisateur</p>
      </div>

      <div class="container">
        <div class="row gy-4">
          <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="100">
            <div class="service-item position-relative">
              <div class="icon"><i class="fas fa-universal-access" aria-hidden="true"></i></div>
              <a href="inscription.php" class="stretched-link"><h3>Profils et accessibilité</h3></a>
              <p>Créez votre compte et réglez vos préférences d'affichage.</p>
            </div>
          </div>
          <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="200">
            <div class="service-item position-relative">
              <div class="icon"><i class="fas fa-hand-holding-heart" aria-hidden="true"></i></div>
              <a href="partenaires.php" class="stretched-link"><h3>Partenaires et dons</h3></a>
              <p>Soutenez les associations, cliniques et pharmacies partenaires.</p>
            </div>
          </div>
          <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="300">
            <div class="service-item position-relative">
              <div class="icon"><i class="fas fa-running" aria-hidden="true"></i></div>
              <a href="activites.php" class="stretched-link"><h3>Activités adaptées</h3></a>
              <p>Sport et bien-être classés par catégorie et par besoin.</p>
            </div>
          </div>
          <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="400">
            <div class="service-item position-relative">
              <div class="icon"><i class="fas fa-user-md" aria-hidden="true"></i></div>
              <a href="rendez-vous.php?c=professionnel" class="stretched-link"><h3>Rendez-vous</h3></a>
              <p>Des professionnels de santé dans des cabinets accessibles.</p>
            </div>
          </div>
          <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="500">
            <div class="service-item position-relative">
              <div class="icon"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></div>
              <a href="lieux.php" class="stretched-link"><h3>Lieux et événements</h3></a>
              <p>Rampe, ascenseur, parking : l'accessibilité de chaque lieu.</p>
            </div>
          </div>
          <div class="col-lg-4 col-md-6" data-aos="fade-up" data-aos-delay="600">
            <div class="service-item position-relative">
              <div class="icon"><i class="fas fa-comments" aria-hidden="true"></i></div>
              <a href="articles.php" class="stretched-link"><h3>Conseils et communauté</h3></a>
              <p>Des articles de bien-être et un espace d'échange.</p>
            </div>
          </div>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
