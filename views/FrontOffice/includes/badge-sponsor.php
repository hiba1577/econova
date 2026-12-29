<?php if ($niveau !== 'aucun'): ?>
  <span class="badge badge-sponsor sponsor-<?= htmlspecialchars($niveau) ?>"><span aria-hidden="true"><?= PartenaireController::ICONES_NIVEAUX[$niveau] ?></span> Sponsor <?= htmlspecialchars(PartenaireController::NIVEAUX[$niveau]) ?></span>
<?php endif; ?>
