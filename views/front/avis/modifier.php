<?php
/**
 * VIVORA – Vue Front : Modifier un avis
 * Variables : $avis (array), $evenement (Evenement), $erreurs (array)
 */
$titreOnglet    = 'Modifier mon avis';
$metaDescription = 'Modifiez votre avis sur un événement Vivora.';
$pageActive     = 'mes-avis';

require __DIR__ . '/../layout/header.php';
?>

<!-- ── Fil d'Ariane ─────────────────────────────────────────── -->
<section class="breadcrumbs" aria-label="Fil d'Ariane">
  <div class="container">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php">Accueil</a></li>
      <li class="breadcrumb-item">
        <a href="<?= BASE_URL ?>index.php?controller=avis&action=mesAvis">Mes avis</a>
      </li>
      <li class="breadcrumb-item active" aria-current="page">Modifier</li>
    </ol>
    <h2>Modifier mon avis</h2>
  </div>
</section>

<section class="py-5">
  <div class="container" style="max-width:680px;">

    <!-- Rappel de l'événement -->
    <?php if ($evenement): ?>
    <div class="mb-4 p-3 rounded"
         style="background:#f0f8f6;border:1px solid #d0ecea;">
      <p class="mb-0 text-muted">
        <i class="bi bi-calendar-event me-2" style="color:#1F7A72;"></i>
        Votre avis pour :
        <strong style="color:#123B3A;">
          <?= htmlspecialchars($evenement->getTitre()) ?>
        </strong>
        — <?= htmlspecialchars($evenement->getDateFormatee()) ?>
      </p>
    </div>
    <?php endif; ?>

    <div class="formulaire-avis">
      <h3 class="formulaire-avis-titre">
        <i class="bi bi-pencil-square me-2"></i>Modifier votre avis
      </h3>

      <form method="POST"
            action="<?= BASE_URL ?>index.php?controller=avis&action=modifier&id=<?= (int) $avis['id'] ?>"
            novalidate
            id="form-avis-modifier">
        <?= champCsrf() ?>

        <!-- Note -->
        <div class="mb-3">
          <label class="form-label fw-semibold d-block">
            Votre note <span class="text-danger" aria-hidden="true">*</span>
          </label>
          <div class="etoiles-input" role="radiogroup" aria-label="Note de 1 à 5 étoiles">
            <?php for ($s = 5; $s >= 1; $s--): ?>
              <input type="radio" name="note" id="note-<?= $s ?>"
                     value="<?= $s ?>"
                     <?= (int) $avis['note'] === $s ? 'checked' : '' ?>>
              <label for="note-<?= $s ?>"
                     aria-label="<?= $s ?> étoile<?= $s > 1 ? 's' : '' ?>">
                <i class="bi bi-star-fill"></i>
              </label>
            <?php endfor; ?>
          </div>
          <?php if (!empty($erreurs['note'])): ?>
            <div class="invalid-feedback d-block">
              <?= htmlspecialchars($erreurs['note']) ?>
            </div>
          <?php endif; ?>
        </div>

        <!-- Commentaire -->
        <div class="mb-4">
          <label for="commentaire" class="form-label fw-semibold">
            Votre commentaire
            <span class="text-muted fw-normal">(10–500 caractères)</span>
            <span class="text-danger" aria-hidden="true">*</span>
          </label>
          <textarea name="commentaire"
                    id="commentaire"
                    class="form-control <?= !empty($erreurs['commentaire']) ? 'is-invalid' : '' ?>"
                    rows="5"
                    maxlength="500"
                    required
                    aria-describedby="compteur-mod erreur-commentaire-mod"><?= htmlspecialchars($avis['commentaire']) ?></textarea>
          <div class="compteur-commentaire" id="compteur-mod" aria-live="polite">
            <?= mb_strlen($avis['commentaire']) ?> / 500
          </div>
          <?php if (!empty($erreurs['commentaire'])): ?>
            <div class="invalid-feedback d-block" id="erreur-commentaire-mod">
              <?= htmlspecialchars($erreurs['commentaire']) ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="d-flex gap-2 flex-wrap">
          <button type="submit" class="btn btn-vivora-primary">
            <i class="bi bi-check-lg me-2"></i>Enregistrer
          </button>
          <a href="<?= BASE_URL ?>index.php?controller=avis&action=mesAvis"
             class="btn btn-outline-secondary">
            <i class="bi bi-x-lg me-1"></i>Annuler
          </a>
        </div>
      </form>
    </div><!-- Fin formulaire-avis -->

  </div>
</section>

<script>
(function () {
  'use strict';
  const textarea = document.getElementById('commentaire');
  const compteur = document.getElementById('compteur-mod');
  if (!textarea) return;

  function maj() {
    const len = textarea.value.length;
    compteur.textContent = len + ' / 500';
    compteur.className = (len < 10 || len > 500)
      ? 'compteur-commentaire trop-court'
      : 'compteur-commentaire ok';
  }
  textarea.addEventListener('input', maj);
  maj(); // init au chargement

  const form = document.getElementById('form-avis-modifier');
  form.addEventListener('submit', function (e) {
    const noteChoisie = form.querySelector('input[name="note"]:checked');
    const len = textarea.value.trim().length;
    let valid = true;

    if (!noteChoisie) {
      valid = false;
      alert('Veuillez sélectionner une note.');
    } else if (len < 10 || len > 500) {
      valid = false;
      alert('Le commentaire doit contenir entre 10 et 500 caractères.');
    }
    if (!valid) e.preventDefault();
  });
})();
</script>

<?php require __DIR__ . '/../layout/footer.php'; ?>
