<div class="<?= $g['colonne'] ?> mb-4">
  <div class="card h-100">
    <div class="card-header"><h3 class="card-title"><?= htmlspecialchars($g['titre']) ?></h3></div>
    <div class="card-body">
      <div class="zone-graphique">
        <canvas id="graphique-<?= $cle ?>" data-graphique="<?= $cle ?>" role="img" aria-label="<?= htmlspecialchars($g['titre'] . ' : ' . $g['resume']) ?>"></canvas>
      </div>
      <?php if (empty($g['libelles'])): ?>
        <p class="text-muted small mb-0">Pas encore de données.</p>
      <?php endif; ?>
      <details class="mt-2">
        <summary class="small">Voir les données du graphique</summary>
        <table class="table table-sm mb-0 mt-2">
          <thead><tr><th scope="col"><?= htmlspecialchars($g['colonneLibelle']) ?></th><th scope="col" class="text-end"><?= htmlspecialchars($g['colonneValeur']) ?></th></tr></thead>
          <tbody>
            <?php foreach ($g['libelles'] as $i => $libelle): ?>
              <tr><td><?= htmlspecialchars($libelle) ?></td><td class="text-end"><?= htmlspecialchars(number_format($g['valeurs'][$i], $g['decimales'], ',', ' ')) ?> <?= htmlspecialchars($g['unite']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </details>
    </div>
  </div>
</div>
