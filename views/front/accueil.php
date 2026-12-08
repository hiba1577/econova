<?php
/**
 * VIVORA – Vue Front : Page d'accueil
 * Variables : $nbLieux, $nbEvenements, $lieux (Lieu[]), $evenements (Evenement[]), $erreurBase
 */
$titreOnglet     = 'Accueil';
$metaDescription = 'Vivora : trouvez des lieux et des événements accessibles à tous, en Tunisie.';
$pageActive      = 'accueil';

require __DIR__ . '/layout/header.php';
?>

<!-- ── Hero ─────────────────────────────────────────────────── -->
<section id="hero" class="hero section light-background">
  <img src="<?= BASE_URL ?>public/assets/front/img/hero-bg.jpg" alt="" data-aos="fade-in">
  <div class="container position-relative">
    <div class="welcome position-relative" data-aos="fade-down" data-aos-delay="100">
      <h2>BIENVENUE SUR VIVORA</h2>
      <p>Des lieux et des événements accessibles à tous</p>
    </div>

    <div class="content row gy-4">
      <div class="col-lg-4 d-flex align-items-stretch">
        <div class="why-box" data-aos="zoom-out" data-aos-delay="200">
          <h3>Sortir sans obstacle</h3>
          <p>Rampes, ascenseurs, toilettes adaptées, parking PMR : consultez les critères d'accessibilité de chaque lieu avant de vous déplacer, puis inscrivez-vous aux événements.</p>
          <div class="text-center">
            <a href="<?= BASE_URL ?>index.php?controller=lieu&action=list" class="more-btn"><span>Voir les lieux</span> <i class="bi bi-chevron-right"></i></a>
          </div>
        </div>
      </div>

      <div class="col-lg-8 d-flex align-items-stretch">
        <div class="d-flex flex-column justify-content-center">
          <div class="row gy-4">
            <div class="col-xl-4 d-flex align-items-stretch">
              <div class="icon-box" data-aos="zoom-out" data-aos-delay="300">
                <i class="bi bi-geo-alt"></i>
                <h4>Lieux accessibles</h4>
                <p><?= (int) $nbLieux ?> lieu(x) référencé(s), filtrables par ville et par critère.</p>
              </div>
            </div>
            <div class="col-xl-4 d-flex align-items-stretch">
              <div class="icon-box" data-aos="zoom-out" data-aos-delay="400">
                <i class="bi bi-calendar-event"></i>
                <h4>Événements</h4>
                <p><?= (int) $nbEvenements ?> événement(s) à venir, avec inscription en ligne.</p>
              </div>
            </div>
            <div class="col-xl-4 d-flex align-items-stretch">
              <div class="icon-box" data-aos="zoom-out" data-aos-delay="500">
                <i class="bi bi-universal-access"></i>
                <h4>Pour tous</h4>
                <p>Une plateforme de santé et de bien-être inclusive.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php if ($erreurBase): ?>
<div class="container mt-4">
  <div class="alert alert-warning" role="alert">
    La base de données est indisponible : importez <code>database/vivora_db.sql</code> et vérifiez <code>config/database.php</code>.
  </div>
</div>
<?php endif; ?>

<!-- ── Aperçu des lieux ─────────────────────────────────────── -->
<section class="py-5">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="h3 mb-0">Lieux accessibles</h2>
      <a href="<?= BASE_URL ?>index.php?controller=lieu&action=list" class="btn btn-vivora-secondary">Tous les lieux</a>
    </div>
    <div class="row g-4">
      <?php if (empty($lieux)): ?>
        <p class="text-muted">Aucun lieu pour le moment.</p>
      <?php endif; ?>
      <?php foreach ($lieux as $lieu): ?>
        <div class="col-md-4">
          <article class="card card-lieu h-100">
            <?php $img = $lieu->getImage(); ?>
            <img class="card-img-top"
                 src="<?= BASE_URL ?>public/assets/front/img/<?= $img ? 'lieux/' . htmlspecialchars($img) : 'lieu-placeholder.jpg' ?>"
                 alt="<?= htmlspecialchars($lieu->getNom()) ?>"
                 onerror="this.onerror=null;this.src='<?= BASE_URL ?>public/assets/front/img/lieu-placeholder.jpg'">
            <div class="card-body">
              <h3 class="card-title"><?= htmlspecialchars($lieu->getNom()) ?></h3>
              <p class="text-muted mb-2"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars($lieu->getVille()) ?></p>
              <a href="<?= BASE_URL ?>index.php?controller=lieu&action=show&id=<?= (int) $lieu->getId() ?>" class="stretched-link">Voir la fiche</a>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ── Aperçu des événements ────────────────────────────────── -->
<section class="py-5 light-background">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="h3 mb-0">Prochains événements</h2>
      <a href="<?= BASE_URL ?>index.php?controller=evenement&action=list" class="btn btn-vivora-primary">Tous les événements</a>
    </div>
    <div class="row g-4">
      <?php if (empty($evenements)): ?>
        <p class="text-muted">Aucun événement à venir.</p>
      <?php endif; ?>
      <?php foreach ($evenements as $ev): ?>
        <div class="col-md-4">
          <article class="card card-evenement h-100">
            <div class="card-body">
              <p class="text-muted mb-1"><i class="bi bi-calendar-event" aria-hidden="true"></i>
                <?= htmlspecialchars($ev->getDateFormatee()) ?> · <?= htmlspecialchars($ev->getHeureCourte()) ?></p>
              <h3 class="card-title"><?= htmlspecialchars($ev->getTitre()) ?></h3>
              <p class="mb-2"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= htmlspecialchars((string) $ev->getNomLieu()) ?></p>
              <a href="<?= BASE_URL ?>index.php?controller=evenement&action=show&id=<?= (int) $ev->getId() ?>" class="stretched-link">Détails et inscription</a>
            </div>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/layout/footer.php'; ?>
