<div class="lecture-vocale" data-cible="<?= htmlspecialchars($zoneLecture) ?>" role="group" aria-label="Lecture vocale de la page">
  <button type="button" class="btn btn-vivora btn-sm" data-vocal="ecouter"><span aria-hidden="true">🔊</span> Écouter</button>
  <button type="button" class="btn btn-outline-vivora btn-sm" data-vocal="pause" disabled><span aria-hidden="true">⏸</span> Pause</button>
  <button type="button" class="btn btn-outline-vivora btn-sm" data-vocal="reprendre" disabled><span aria-hidden="true">▶</span> Reprendre</button>
  <button type="button" class="btn btn-outline-vivora btn-sm" data-vocal="stop" disabled><span aria-hidden="true">⏹</span> Stop</button>
  <span class="statut-vocal small" data-vocal-statut aria-live="polite"></span>
</div>
