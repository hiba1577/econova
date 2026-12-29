                <div class="col-md-4 mb-3">
                  <label for="niveau_sponsor" class="form-label">Niveau de sponsor</label>
                  <select id="niveau_sponsor" name="niveau_sponsor" class="form-select" data-regle="choix">
                    <?php foreach (PartenaireController::NIVEAUX as $cle => $libelle): ?>
                      <option value="<?= $cle ?>" <?= ($valeurs['niveau_sponsor'] ?? 'aucun') === $cle ? 'selected' : '' ?>><?= htmlspecialchars($libelle) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="form-text">Les sponsors Or sont affichés en premier sur le site.</div>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['niveau_sponsor'] ?? '') ?></div>
                </div>
                <fieldset class="col-md-8 mb-3">
                  <legend class="form-label fs-6 fw-semibold">Accessibilité du lieu</legend>
                  <?php foreach (PartenaireController::CRITERES as $cle => $libelle): ?>
                    <div class="form-check form-check-inline">
                      <input class="form-check-input" type="checkbox" id="<?= $cle ?>" name="<?= $cle ?>" value="1" <?= !empty($valeurs[$cle]) ? 'checked' : '' ?>>
                      <label class="form-check-label" for="<?= $cle ?>"><?= htmlspecialchars($libelle) ?></label>
                    </div>
                  <?php endforeach; ?>
                  <div class="form-text">Chaque critère coché donne une étoile au score d'accessibilité (sur 5).</div>
                </fieldset>
