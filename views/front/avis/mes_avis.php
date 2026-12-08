<?php
/**
 * VIVORA – Vue Front : Mes avis
 * Variables : $avis (array[])
 */
require __DIR__ . '/../layout/header.php';
?>

<!-- ── Fil d'Ariane ─────────────────────────────────────────── -->
<section class="breadcrumbs" aria-label="Fil d'Ariane">
  <div class="container">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="<?= BASE_URL ?>index.php">Accueil</a></li>
      <li class="breadcrumb-item active" aria-current="page">Mes avis</li>
    </ol>
    <h2>Mes avis</h2>
  </div>
</section>

<section class="py-5">
  <div class="container">

    <?php require __DIR__ . '/../layout/messages.php'; ?>

    <?php if (empty($avis)): ?>
      <div class="mes-avis-vide">
        <i class="bi bi-chat-square-dots" aria-hidden="true"></i>
        <h3 class="h5">Vous n'avez pas encore laissé d'avis.</h3>
        <p class="text-muted">
          Participez à un événement, puis revenez ici pour partager votre expérience.
        </p>
        <a href="<?= BASE_URL ?>index.php?controller=evenement&action=list"
           class="btn btn-vivora-secondary mt-2">
          <i class="bi bi-calendar-event me-2"></i>Voir les événements passés
        </a>
      </div>

    <?php else: ?>

      <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <p class="mb-0 text-muted">
          <strong><?= count($avis) ?></strong>
          avis publié<?= count($avis) > 1 ? 's' : '' ?>
        </p>
        <a href="<?= BASE_URL ?>index.php?controller=evenement&action=list"
           class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-calendar-event me-1"></i>Voir les événements
        </a>
      </div>

      <?php foreach ($avis as $av): ?>
      <div class="carte-avis mb-3" role="article">

        <!-- En-tête : événement + date + statut -->
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
          <div>
            <h3 class="h6 mb-1" style="font-family:'Lexend',sans-serif;color:#123B3A;">
              <i class="bi bi-calendar-event me-1" style="color:#1F7A72;"></i>
              <a href="<?= BASE_URL ?>index.php?controller=evenement&action=show&id=<?= (int) $av['evenement_id'] ?>#avis"
                 style="color:#123B3A;">
                <?= htmlspecialchars($av['evenement_titre']) ?>
              </a>
            </h3>
            <span class="avis-date">
              Événement du <?= htmlspecialchars(date('d/m/Y', strtotime($av['date_evenement']))) ?>
            </span>
          </div>
          <!-- Statut -->
          <?php if ($av['statut'] === 'visible'): ?>
            <span class="statut-badge-visible">
              <i class="bi bi-eye me-1"></i>Visible
            </span>
          <?php else: ?>
            <span class="statut-badge-masque">
              <i class="bi bi-eye-slash me-1"></i>Masqué par l'admin
            </span>
          <?php endif; ?>
        </div>

        <!-- Note -->
        <div class="avis-etoiles mb-2"
             aria-label="Note : <?= (int) $av['note'] ?> sur 5">
          <?php for ($s = 1; $s <= 5; $s++): ?>
            <i class="bi <?= $s <= (int) $av['note'] ? 'bi-star-fill' : 'bi-star' ?>"></i>
          <?php endfor; ?>
          <span class="ms-2 text-muted" style="font-size:.85rem;">
            Publié le <?= htmlspecialchars(date('d/m/Y', strtotime($av['created_at']))) ?>
          </span>
        </div>

        <!-- Commentaire -->
        <p class="avis-commentaire mb-3">
          <?= nl2br(htmlspecialchars($av['commentaire'])) ?>
        </p>

        <!-- Actions -->
        <div class="d-flex gap-2 flex-wrap">
          <a href="<?= BASE_URL ?>index.php?controller=avis&action=modifier&id=<?= (int) $av['id'] ?>"
             class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-pencil me-1"></i>Modifier
          </a>
          <form method="POST"
                action="<?= BASE_URL ?>index.php?controller=avis&action=supprimer"
                class="d-inline"
                onsubmit="return confirm('Supprimer définitivement cet avis ?')">
            <?= champCsrf() ?>
            <input type="hidden" name="avis_id" value="<?= (int) $av['id'] ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger">
              <i class="bi bi-trash me-1"></i>Supprimer
            </button>
          </form>
        </div>

      </div><!-- Fin carte-avis -->
      <?php endforeach; ?>

    <?php endif; ?>

  </div><!-- Fin container -->
</section>

<?php require __DIR__ . '/../layout/footer.php'; ?>
