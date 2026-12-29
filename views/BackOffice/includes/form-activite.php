<?php
/**
 * Formulaire commun d'ajout et de modification d'une activité.
 * Variables attendues : $valeurs, $erreurs, $categories, $action, $libelleCarte, $libelleBouton
 */
?>
        <div class="card card-vivora mb-4">
          <div class="card-header"><h3 class="card-title"><?= htmlspecialchars($libelleCarte) ?></h3></div>
          <form method="post" action="<?= htmlspecialchars($action) ?>" novalidate data-form-activite>
            <?= champJeton() ?>
            <div class="card-body">
              <div class="row">
                <div class="col-md-8 mb-3">
                  <label for="nom" class="form-label">Nom de l'activité</label>
                  <input type="text" id="nom" name="nom" class="form-control" data-regle="texte" data-min="3" data-max="100" value="<?= htmlspecialchars($valeurs['nom'] ?? '') ?>">
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['nom'] ?? '') ?></div>
                </div>
                <div class="col-md-4 mb-3">
                  <label for="categorie_id" class="form-label">Catégorie</label>
                  <select id="categorie_id" name="categorie_id" class="form-select" data-regle="choix">
                    <option value="">-- Choisir --</option>
                    <?php foreach ($categories as $c): ?>
                      <option value="<?= (int) $c['id'] ?>" <?= (int) ($valeurs['categorie_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['nom']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['categorie_id'] ?? '') ?></div>
                </div>
                <div class="col-md-3 mb-3">
                  <label for="jour" class="form-label">Jour</label>
                  <select id="jour" name="jour" class="form-select" data-regle="choix">
                    <option value="">-- Choisir --</option>
                    <?php foreach (ActiviteController::JOURS as $cle => $libelle): ?>
                      <option value="<?= $cle ?>" <?= ($valeurs['jour'] ?? '') === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['jour'] ?? '') ?></div>
                </div>
                <div class="col-md-3 mb-3">
                  <label for="heure" class="form-label">Heure de début</label>
                  <input type="time" id="heure" name="heure" class="form-control" value="<?= htmlspecialchars($valeurs['heure'] ?? '') ?>">
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['heure'] ?? '') ?></div>
                  <div class="fin-prevue" id="fin-prevue" aria-live="polite"></div>
                </div>
                <div class="col-md-3 mb-3">
                  <label for="duree_minutes" class="form-label">Durée (minutes)</label>
                  <input type="number" id="duree_minutes" name="duree_minutes" class="form-control" min="<?= ActiviteController::DUREE_MIN ?>" max="<?= ActiviteController::DUREE_MAX ?>" step="5" data-regle="entier" data-min="<?= ActiviteController::DUREE_MIN ?>" data-max="<?= ActiviteController::DUREE_MAX ?>" value="<?= htmlspecialchars($valeurs['duree_minutes'] ?? '60') ?>">
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['duree_minutes'] ?? '') ?></div>
                </div>
                <div class="col-md-3 mb-3">
                  <label for="niveau" class="form-label">Niveau</label>
                  <select id="niveau" name="niveau" class="form-select" data-regle="choix">
                    <?php foreach (ActiviteController::NIVEAUX as $cle => $libelle): ?>
                      <option value="<?= $cle ?>" <?= ($valeurs['niveau'] ?? 'debutant') === $cle ? 'selected' : '' ?>><?= $libelle ?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['niveau'] ?? '') ?></div>
                </div>
                <div class="col-12 mb-3">
                  <label for="description" class="form-label">Description</label>
                  <textarea id="description" name="description" class="form-control" rows="3" data-regle="texte" data-min="10" data-max="500" data-compteur="500"><?= htmlspecialchars($valeurs['description'] ?? '') ?></textarea>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['description'] ?? '') ?></div>
                </div>
                <div class="col-md-8 mb-3">
                  <fieldset>
                    <legend class="form-label fs-6">Adaptations proposées (au moins une)</legend>
                    <?php foreach (ActiviteController::BESOINS as $cle => $infos): ?>
                      <div class="form-check form-check-inline">
                        <input class="form-check-input" type="checkbox" id="<?= $infos[0] ?>" name="<?= $infos[0] ?>" value="1" <?= !empty($valeurs[$infos[0]]) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="<?= $infos[0] ?>"><i class="bi <?= $infos[2] ?>"></i> <?= $infos[1] ?></label>
                      </div>
                    <?php endforeach; ?>
                  </fieldset>
                  <div class="erreur-champ" id="erreur-adaptations"><?= htmlspecialchars($erreurs['adaptations'] ?? '') ?></div>
                </div>
                <div class="col-md-4 mb-3">
                  <label for="statut" class="form-label">Statut</label>
                  <select id="statut" name="statut" class="form-select" data-regle="choix">
                    <option value="active" <?= ($valeurs['statut'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active (visible sur le site)</option>
                    <option value="inactive" <?= ($valeurs['statut'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive (masquée)</option>
                  </select>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['statut'] ?? '') ?></div>
                </div>
              </div>
            </div>
            <div class="card-footer d-flex gap-2">
              <button type="submit" class="btn btn-vivora"><i class="bi bi-check-lg"></i> <?= htmlspecialchars($libelleBouton) ?></button>
              <a href="activites-liste.php" class="btn btn-outline-secondary">Annuler</a>
            </div>
          </form>
        </div>
