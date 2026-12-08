<?php
/**
 * VIVORA – Vue Front : Détail d'un événement
 * Affiche toutes les informations d'un événement avec le bouton "S'inscrire".
 * Variables attendues depuis EvenementController::show() :
 *   $evenement (Evenement|null) – objet Evenement (avec nom_lieu via JOIN)
 */

$titreEv        = $evenement ? $evenement->getTitre() : 'Événement';
$titreOnglet    = $titreEv;
$metaDescription = $evenement ? 'Détail de l\'événement : ' . $titreEv : '';

require __DIR__ . '/../layout/header.php';
?>

<!-- ── Fil d'Ariane ─────────────────────────────────────────── -->
<section class="breadcrumbs" aria-label="Fil d'Ariane">
  <div class="container">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php">Accueil</a></li>
      <li class="breadcrumb-item">
        <a href="<?= BASE_URL ?>index.php?controller=evenement&action=list">Événements</a>
      </li>
      <li class="breadcrumb-item active" aria-current="page">
        <?= htmlspecialchars($titreEv) ?>
      </li>
    </ol>
    <h2><?= htmlspecialchars($titreEv) ?></h2>
  </div>
</section>

<!-- ── Contenu principal ────────────────────────────────────── -->
<section class="py-5">
  <div class="container">

    <?php if (!$evenement): ?>
      <div class="alert alert-warning" role="alert">
        <i class="bi bi-exclamation-triangle me-2" aria-hidden="true"></i>
        Cet événement n'existe pas ou a été supprimé.
        <a href="<?= BASE_URL ?>index.php?controller=evenement&action=list" class="ms-2">
          ← Retour à l'agenda
        </a>
      </div>

    <?php else: ?>

      <div class="row g-4">

        <!-- ── Colonne gauche : image ────────────────────────── -->
        <div class="col-lg-5">
          <figure>
            <?php if ($evenement->getImage()): ?>
              <img src="<?= BASE_URL ?>public/assets/front/img/evenements/<?= htmlspecialchars($evenement->getImage()) ?>"
                   class="img-fluid rounded shadow w-100"
                   alt="Affiche de l'événement : <?= htmlspecialchars($evenement->getTitre()) ?>"
                   style="height: 320px; object-fit: cover;">
            <?php else: ?>
              <img src="<?= BASE_URL ?>public/assets/front/img/evenement-placeholder.jpg"
                   class="img-fluid rounded shadow w-100"
                   alt="Aucune affiche disponible pour cet événement"
                   style="height: 320px; object-fit: cover;">
            <?php endif; ?>
          </figure>

          <!-- Encart "Date & Lieu" -->
          <div class="card border-0 shadow-sm mt-4"
               style="background-color: var(--vivora-sarcelle-clair);">
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-5">
                  <i class="bi bi-calendar-event me-1" aria-hidden="true"></i> Date
                </dt>
                <dd class="col-7"><?= htmlspecialchars($evenement->getDateFormatee()) ?></dd>

                <dt class="col-5">
                  <i class="bi bi-clock me-1" aria-hidden="true"></i> Heure
                </dt>
                <dd class="col-7"><?= htmlspecialchars($evenement->getHeureCourte()) ?></dd>

                <?php if ($evenement->getNomLieu()): ?>
                <dt class="col-5">
                  <i class="bi bi-geo-alt me-1" aria-hidden="true"></i> Lieu
                </dt>
                <dd class="col-7"><?= htmlspecialchars($evenement->getNomLieu()) ?></dd>
                <?php endif; ?>

                <dt class="col-5">
                  <i class="bi bi-people me-1" aria-hidden="true"></i> Places
                </dt>
                <dd class="col-7">
                  <strong style="color: <?= $evenement->getPlacesRestantes() > 0 ? 'var(--vivora-sarcelle)' : '#dc3545' ?>">
                    <?= $evenement->getPlacesRestantes() ?>
                    place<?= $evenement->getPlacesRestantes() > 1 ? 's' : '' ?> disponible<?= $evenement->getPlacesRestantes() > 1 ? 's' : '' ?>
                  </strong>
                </dd>
              </dl>
            </div>
          </div>

        </div><!-- Fin col gauche -->

        <!-- ── Colonne droite : description + CTA ───────────── -->
        <div class="col-lg-7">

          <h1 style="font-family: 'Lexend', sans-serif; color: var(--vivora-vert-profond);">
            <?= htmlspecialchars($evenement->getTitre()) ?>
          </h1>

          <?php if ($evenement->getNomLieu()): ?>
            <p class="text-muted mb-4">
              <i class="bi bi-geo-alt-fill me-1" style="color: var(--vivora-sarcelle);" aria-hidden="true"></i>
              <a href="<?= BASE_URL ?>index.php?controller=lieu&action=show&id=<?= $evenement->getLieuId() ?>">
                <?= htmlspecialchars($evenement->getNomLieu()) ?>
              </a>
            </p>
          <?php endif; ?>

          <!-- Description -->
          <?php if ($evenement->getDescription()): ?>
            <div class="mb-4" style="font-size: 1.05rem; line-height: 1.8;">
              <?= nl2br(htmlspecialchars($evenement->getDescription())) ?>
            </div>
          <?php endif; ?>

          <hr>

          <!-- Bouton d'inscription -->
          <?php if ($evenement->getPlacesRestantes() > 0 && $evenement->estAVenir()): ?>
            <div class="mt-4">
              <a href="<?= BASE_URL ?>index.php?controller=evenement&action=inscription&id=<?= $evenement->getId() ?>"
                 class="btn btn-vivora-primary btn-lg"
                 aria-label="S'inscrire à l'événement : <?= htmlspecialchars($evenement->getTitre()) ?>">
                <i class="bi bi-pencil-square me-2" aria-hidden="true"></i>
                S'inscrire à cet événement
              </a>
              <p class="text-muted small mt-2">
                Il reste <strong><?= $evenement->getPlacesRestantes() ?> place<?= $evenement->getPlacesRestantes() > 1 ? 's' : '' ?></strong>.
                L'inscription est gratuite et ouverte à tous.
              </p>
            </div>

          <?php elseif (!$evenement->estAVenir()): ?>
            <div class="alert" style="background-color: #f0efeb; border: 1px solid #ccc;" role="status">
              <i class="bi bi-clock-history me-2" aria-hidden="true"></i>
              Cet événement est passé. Consultez l'<a href="<?= BASE_URL ?>index.php?controller=evenement&action=list">agenda</a> pour les prochains événements.
            </div>

          <?php else: ?>
            <div class="alert alert-danger" role="status">
              <i class="bi bi-x-circle me-2" aria-hidden="true"></i>
              Plus de places disponibles pour cet événement.
            </div>
          <?php endif; ?>

          <!-- Bouton retour -->
          <div class="mt-3">
            <a href="<?= BASE_URL ?>index.php?controller=evenement&action=list"
               class="btn btn-outline-secondary">
              <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>
              Retour à l'agenda
            </a>
          </div>

        </div><!-- Fin col droite -->
      </div><!-- Fin row -->

    <?php endif; ?>

  </div><!-- Fin container -->
</section>

<?php
// ── Chargement des avis pour cet événement ──────────────────
if ($evenement) {
    require_once __DIR__ . '/../../../models/AvisRepository.php';
    $avisRepo     = new AvisRepository();
    $avisVisibles = $avisRepo->findVisiblesByEvenement($evenement->getId());
    $statsAvis    = $avisRepo->statistiquesEvenement($evenement->getId());
    $monAvis      = estConnecte()
        ? $avisRepo->findByUtilisateurEtEvenement((int) $_SESSION['user']['id'], $evenement->getId())
        : null;
}
?>

<?php if ($evenement): ?>
<!-- ══════════════════════════════════════════════════════════
     SECTION AVIS (Task 2)
══════════════════════════════════════════════════════════ -->
<section class="section-avis" id="avis" aria-labelledby="titre-avis">
  <div class="container">

    <?php require __DIR__ . '/../layout/messages.php'; ?>

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
      <h2 class="avis-titre" id="titre-avis">
        <i class="bi bi-chat-square-text me-2" aria-hidden="true"></i>
        Avis des participants
      </h2>
      <?php if ($statsAvis['total'] > 0): ?>
        <span class="text-muted">
          <?= $statsAvis['total'] ?> avis
        </span>
      <?php endif; ?>
    </div>

    <!-- Note moyenne -->
    <?php if ($statsAvis['total'] > 0): ?>
    <div class="note-moyenne-bloc">
      <div class="note-moyenne-chiffre" aria-label="Note moyenne : <?= $statsAvis['moyenne'] ?> sur 5">
        <?= number_format($statsAvis['moyenne'], 1) ?>
      </div>
      <div>
        <div class="note-moyenne-etoiles" aria-hidden="true">
          <?php for ($s = 1; $s <= 5; $s++): ?>
            <i class="bi <?= $s <= round($statsAvis['moyenne']) ? 'bi-star-fill' : 'bi-star' ?>"></i>
          <?php endfor; ?>
        </div>
        <div class="note-moyenne-label">sur 5 · <?= $statsAvis['total'] ?> avis</div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Liste des avis visibles -->
    <?php if (empty($avisVisibles)): ?>
      <p class="text-muted mb-4">
        <i class="bi bi-chat-dots me-1"></i>
        Aucun avis pour le moment. Soyez le premier à partager votre expérience !
      </p>
    <?php else: ?>
      <div class="mb-4" role="list" aria-label="Liste des avis">
        <?php foreach ($avisVisibles as $av): ?>
        <div class="carte-avis" role="listitem">
          <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
            <div>
              <span class="avis-auteur">
                <?= htmlspecialchars($av['prenom'] . ' ' . mb_substr($av['nom'], 0, 1) . '.') ?>
              </span>
              <span class="avis-date ms-2">
                · <?= htmlspecialchars(date('d/m/Y', strtotime($av['created_at']))) ?>
              </span>
            </div>
            <div class="avis-etoiles" aria-label="Note : <?= (int) $av['note'] ?> sur 5">
              <?php for ($s = 1; $s <= 5; $s++): ?>
                <i class="bi <?= $s <= (int) $av['note'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
              <?php endfor; ?>
            </div>
          </div>
          <p class="avis-commentaire"><?= nl2br(htmlspecialchars($av['commentaire'])) ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- ── Formulaire dépôt d'avis ───────────────────────── -->
    <?php if (!$evenement->estAVenir()): // Seulement pour événements passés ?>

      <?php if (!estConnecte()): ?>
        <div class="alert" style="background:#f0f8f6;border:1px solid #d0ecea;" role="note">
          <i class="bi bi-info-circle me-2" style="color:#1F7A72;"></i>
          <a href="<?= BASE_URL ?>index.php?controller=auth&action=connexion"
             style="color:#1F7A72;font-weight:600;">Connectez-vous</a>
          pour laisser un avis sur cet événement.
        </div>

      <?php elseif ($monAvis): ?>
        <div class="alert" style="background:#f0f8f6;border:1px solid #d0ecea;" role="note">
          <i class="bi bi-check-circle me-2" style="color:#1F7A72;"></i>
          Vous avez déjà laissé un avis.
          <a href="<?= BASE_URL ?>index.php?controller=avis&action=modifier&id=<?= (int) $monAvis['id'] ?>"
             style="color:#1F7A72;font-weight:600;margin-left:8px;">
            <i class="bi bi-pencil me-1"></i>Modifier mon avis
          </a>
        </div>

      <?php else: ?>
        <div class="formulaire-avis" id="laisser-avis">
          <h3 class="formulaire-avis-titre">
            <i class="bi bi-pencil-square me-2" aria-hidden="true"></i>
            Laisser un avis
          </h3>

          <form method="POST"
                action="<?= BASE_URL ?>index.php?controller=avis&action=creer"
                novalidate
                id="form-avis">
            <?= champCsrf() ?>
            <input type="hidden" name="evenement_id" value="<?= $evenement->getId() ?>">

            <!-- Note étoiles -->
            <div class="mb-3">
              <label class="form-label fw-semibold d-block">
                Votre note <span class="text-danger" aria-hidden="true">*</span>
              </label>
              <div class="etoiles-input" role="radiogroup" aria-label="Note de 1 à 5 étoiles">
                <?php for ($s = 5; $s >= 1; $s--): ?>
                  <input type="radio" name="note" id="note-<?= $s ?>"
                         value="<?= $s ?>" required>
                  <label for="note-<?= $s ?>"
                         aria-label="<?= $s ?> étoile<?= $s > 1 ? 's' : '' ?>">
                    <i class="bi bi-star-fill"></i>
                  </label>
                <?php endfor; ?>
              </div>
              <div id="erreur-note" class="invalid-feedback d-block" aria-live="polite"></div>
            </div>

            <!-- Commentaire -->
            <div class="mb-3">
              <label for="commentaire" class="form-label fw-semibold">
                Votre commentaire
                <span class="text-muted fw-normal">(10–500 caractères)</span>
                <span class="text-danger" aria-hidden="true">*</span>
              </label>
              <textarea name="commentaire"
                        id="commentaire"
                        class="form-control"
                        rows="4"
                        maxlength="500"
                        placeholder="Partagez votre expérience…"
                        required
                        aria-describedby="compteur-commentaire erreur-commentaire"></textarea>
              <div class="compteur-commentaire" id="compteur-commentaire" aria-live="polite">
                0 / 500
              </div>
              <div id="erreur-commentaire" class="invalid-feedback d-block" aria-live="polite"></div>
            </div>

            <button type="submit" class="btn btn-vivora-primary">
              <i class="bi bi-send me-2" aria-hidden="true"></i>
              Publier mon avis
            </button>
          </form>
        </div>
      <?php endif; ?>

    <?php endif; // fin événement passé ?>

  </div><!-- Fin container -->
</section>
<?php endif; // fin $evenement ?>

<!-- Script validation JS du formulaire avis -->
<script>
(function () {
  'use strict';
  const form        = document.getElementById('form-avis');
  const textarea    = document.getElementById('commentaire');
  const compteur    = document.getElementById('compteur-commentaire');
  const errNote     = document.getElementById('erreur-note');
  const errComment  = document.getElementById('erreur-commentaire');

  if (!form) return;

  // Compteur de caractères en temps réel
  textarea.addEventListener('input', function () {
    const len = this.value.length;
    compteur.textContent = len + ' / 500';
    if (len < 10 || len > 500) {
      compteur.className = 'compteur-commentaire trop-court';
    } else {
      compteur.className = 'compteur-commentaire ok';
    }
  });

  // Validation à la soumission
  form.addEventListener('submit', function (e) {
    let valid = true;

    // Vérification note
    const noteChoisie = form.querySelector('input[name="note"]:checked');
    if (!noteChoisie) {
      errNote.textContent = 'Veuillez sélectionner une note (1 à 5 étoiles).';
      valid = false;
    } else {
      errNote.textContent = '';
    }

    // Vérification commentaire
    const len = textarea.value.trim().length;
    if (len < 10) {
      errComment.textContent = 'Le commentaire doit contenir au moins 10 caractères.';
      valid = false;
    } else if (len > 500) {
      errComment.textContent = 'Le commentaire ne peut pas dépasser 500 caractères.';
      valid = false;
    } else {
      errComment.textContent = '';
    }

    if (!valid) {
      e.preventDefault();
      form.querySelector('.etoiles-input label')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
  });
})();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
