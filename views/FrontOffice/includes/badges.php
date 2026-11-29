<section class="formulaire-vivora mb-4" aria-labelledby="titre-badges">
  <h3 class="mb-3" id="titre-badges"><i class="bi bi-award" aria-hidden="true"></i> Mes badges de donateur</h3>
  <p class="small mb-3">
    <?= (int) $statsDonateur['nombre'] ?> don(s) validé(s), dont <?= htmlspecialchars(number_format($statsDonateur['total'], 2, ',', ' ')) ?> DT de dons financiers.
  </p>
  <ul class="liste-badges list-unstyled">
    <?php foreach ($badges as $cle => $badge): ?>
      <li class="badge-donateur <?= $badge['obtenu'] ? 'obtenu' : 'verrouille' ?>">
        <span class="icone-badge" aria-hidden="true"><?= $badge['icone'] ?></span>
        <strong><?= htmlspecialchars($badge['nom']) ?></strong>
        <span class="small"><?= htmlspecialchars($badge['description']) ?></span>
        <span class="small etat-badge"><?= $badge['obtenu'] ? 'Obtenu' : 'Pas encore obtenu' ?></span>
      </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($prochainSang !== null): ?>
    <p class="info-sang mt-3 mb-0">
      <span aria-hidden="true">🩸</span>
      <?php if ($prochainSang > date('Y-m-d')): ?>
        Prochain don de sang possible à partir du <strong><?= htmlspecialchars(date('d/m/Y', strtotime($prochainSang))) ?></strong> (3 mois après votre dernier don).
      <?php else: ?>
        Vous pouvez de nouveau donner votre sang. <a href="faire-don.php?type=physique">Faire un don de sang</a>
      <?php endif; ?>
    </p>
  <?php endif; ?>
  <?php if ($prochainBadge): ?>
    <p class="mb-1 mt-3"><strong>Prochain badge : <span aria-hidden="true"><?= $prochainBadge['icone'] ?></span> <?= htmlspecialchars($prochainBadge['nom']) ?></strong></p>
    <div class="progress progression-campagne mb-1" role="progressbar" aria-label="Progression vers le badge <?= htmlspecialchars($prochainBadge['nom']) ?>" aria-valuenow="<?= $prochainBadge['progression'] ?>" aria-valuemin="0" aria-valuemax="100">
      <div class="progress-bar" style="width: <?= $prochainBadge['progression'] ?>%"></div>
    </div>
    <p class="small mb-0"><?= $prochainBadge['progression'] ?> % - <?= htmlspecialchars($prochainBadge['texte']) ?></p>
  <?php else: ?>
    <p class="mt-3 mb-0"><strong>Bravo, vous avez atteint le plus haut niveau de donateur !</strong></p>
  <?php endif; ?>
</section>
