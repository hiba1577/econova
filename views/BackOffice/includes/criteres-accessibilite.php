                <fieldset class="col-12 mb-3">
                  <legend class="form-label fs-6 fw-semibold">Accessibilité du lieu</legend>
                  <?php foreach (PartenaireController::CRITERES as $cle => $libelle): ?>
                    <div class="form-check form-check-inline">
                      <input class="form-check-input" type="checkbox" id="<?= $cle ?>" name="<?= $cle ?>" value="1" <?= !empty($valeurs[$cle]) ? 'checked' : '' ?>>
                      <label class="form-check-label" for="<?= $cle ?>"><?= htmlspecialchars($libelle) ?></label>
                    </div>
                  <?php endforeach; ?>
                  <div class="form-text">Chaque critère coché donne une étoile au score d'accessibilité (sur 5).</div>
                </fieldset>
