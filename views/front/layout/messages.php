<?php foreach (['message' => 'success', 'erreur' => 'danger'] as $cle => $type): ?>
  <?php if (!empty($_SESSION[$cle])): ?>
    <div class="alert alert-<?= $type ?> alert-dismissible fade show" role="alert">
      <?= htmlspecialchars($_SESSION[$cle]) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
    </div>
    <?php unset($_SESSION[$cle]); ?>
  <?php endif; ?>
<?php endforeach; ?>
