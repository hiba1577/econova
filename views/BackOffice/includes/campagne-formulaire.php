            <?= champJeton() ?>
            <div class="card-body">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="titre" class="form-label">Titre</label>
                  <input type="text" id="titre" name="titre" class="form-control" data-regle="texte" data-min="3" data-max="150" value="<?= htmlspecialchars($valeurs['titre'] ?? '') ?>">
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['titre'] ?? '') ?></div>
                </div>
                <div class="col-md-6 mb-3">
                  <label for="partenaire_id" class="form-label">Partenaire bénéficiaire</label>
                  <select id="partenaire_id" name="partenaire_id" class="form-select" data-regle="choix">
                    <option value="">-- Choisir --</option>
                    <?php foreach ($partenaires as $p): ?>
                      <option value="<?= (int) $p['id'] ?>" <?= (string) ($valeurs['partenaire_id'] ?? '') === (string) $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['nom']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['partenaire_id'] ?? '') ?></div>
                </div>
                <div class="col-12 mb-3">
                  <label for="description" class="form-label">Description</label>
                  <textarea id="description" name="description" class="form-control" rows="3" data-regle="texte" data-min="10" data-max="1000"><?= htmlspecialchars($valeurs['description'] ?? '') ?></textarea>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['description'] ?? '') ?></div>
                </div>
                <div class="col-md-4 mb-3">
                  <label for="objectif_montant" class="form-label">Objectif (DT)</label>
                  <input type="text" id="objectif_montant" name="objectif_montant" class="form-control" inputmode="decimal" data-regle="montant" data-min="100" data-max="1000000" value="<?= htmlspecialchars($valeurs['objectif_montant'] ?? '') ?>">
                  <div class="form-text">Entre 100 et 1 000 000 DT.</div>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['objectif_montant'] ?? '') ?></div>
                </div>
                <div class="col-md-4 mb-3">
                  <label for="date_debut" class="form-label">Date de début</label>
                  <input type="date" id="date_debut" name="date_debut" class="form-control" data-regle="date" value="<?= htmlspecialchars($valeurs['date_debut'] ?? '') ?>">
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['date_debut'] ?? '') ?></div>
                </div>
                <div class="col-md-4 mb-3">
                  <label for="date_fin" class="form-label">Date de fin</label>
                  <input type="date" id="date_fin" name="date_fin" class="form-control" data-regle="datefin" data-champ="date_debut" value="<?= htmlspecialchars($valeurs['date_fin'] ?? '') ?>">
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['date_fin'] ?? '') ?></div>
                </div>
                <div class="col-md-4 mb-3">
                  <label for="statut" class="form-label">Statut</label>
                  <select id="statut" name="statut" class="form-select" data-regle="choix">
                    <option value="active" <?= ($valeurs['statut'] ?? '') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($valeurs['statut'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                  </select>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['statut'] ?? '') ?></div>
                </div>
                <div class="col-md-8 mb-3 d-flex align-items-end">
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="urgence" name="urgence" value="1" <?= !empty($valeurs['urgence']) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="urgence"><strong>Besoin urgent</strong> : afficher un bandeau rouge sur l'accueil du site</label>
                  </div>
                </div>
              </div>
            </div>
