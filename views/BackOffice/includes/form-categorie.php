<?php
/**
 * Formulaire commun d'ajout et de modification d'une catégorie.
 * Variables attendues : $valeurs, $erreurs, $action, $libelleBouton
 */
?>
        <div class="card card-vivora mb-4">
          <div class="card-header"><h3 class="card-title"><?= htmlspecialchars($libelleCarte) ?></h3></div>
          <form method="post" action="<?= htmlspecialchars($action) ?>" novalidate>
            <?= champJeton() ?>
            <div class="card-body">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="nom" class="form-label">Nom de la catégorie</label>
                  <input type="text" id="nom" name="nom" class="form-control" data-regle="texte" data-min="3" data-max="60" value="<?= htmlspecialchars($valeurs['nom'] ?? '') ?>">
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['nom'] ?? '') ?></div>
                </div>
                <div class="col-12 mb-3">
                  <label for="description" class="form-label">Description</label>
                  <textarea id="description" name="description" class="form-control" rows="3" data-regle="texte" data-min="10" data-max="300" data-compteur="300"><?= htmlspecialchars($valeurs['description'] ?? '') ?></textarea>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['description'] ?? '') ?></div>
                </div>
                <div class="col-12 mb-3">
                  <span class="form-label d-block">Icône affichée sur le site</span>
                  <div class="choix-icone" role="radiogroup" aria-label="Icône de la catégorie">
                    <?php foreach (CategorieController::ICONES as $classe => $libelle): ?>
                      <label>
                        <input type="radio" name="icone" value="<?= htmlspecialchars($classe) ?>" data-regle="choix" <?= ($valeurs['icone'] ?? '') === $classe ? 'checked' : '' ?>>
                        <span><i class="bi <?= htmlspecialchars($classe) ?>"></i><?= htmlspecialchars($libelle) ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                  <div class="erreur-champ" id="erreur-icone"><?= htmlspecialchars($erreurs['icone'] ?? '') ?></div>
                </div>
              </div>
            </div>
            <div class="card-footer d-flex gap-2">
              <button type="submit" class="btn btn-vivora"><i class="bi bi-check-lg"></i> <?= htmlspecialchars($libelleBouton) ?></button>
              <a href="categories-liste.php" class="btn btn-outline-secondary">Annuler</a>
            </div>
          </form>
        </div>
