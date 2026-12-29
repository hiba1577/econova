<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

exigerAdmin();

include __DIR__ . '/includes/filtres-utilisateurs.php';
$utilisateurs = $utilisateurController->rechercherUtilisateurs($recherche, $role, $statut, $tri, $page, $parPage);

$titre = 'Liste des utilisateurs';
$menu = 'utilisateurs';
include __DIR__ . '/includes/header.php';
?>

        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title">Rechercher, filtrer et trier</h3>
          </div>
          <div class="card-body">
            <form method="get" action="utilisateurs-liste.php" class="row g-3 align-items-end" id="form-recherche" novalidate>
              <div class="col-md-4">
                <label for="recherche" class="form-label">Recherche</label>
                <input type="search" id="recherche" name="recherche" class="form-control" placeholder="Nom, prénom ou e-mail" value="<?= htmlspecialchars($recherche) ?>" autocomplete="off" aria-describedby="aide-recherche">
                <div class="form-text" id="aide-recherche">Les résultats se mettent à jour pendant la saisie.</div>
              </div>
              <div class="col-md-2">
                <label for="role" class="form-label">Rôle</label>
                <select id="role" name="role" class="form-select">
                  <option value="">Tous</option>
                  <option value="utilisateur" <?= $role === 'utilisateur' ? 'selected' : '' ?>>Utilisateur</option>
                  <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
              </div>
              <div class="col-md-2">
                <label for="statut" class="form-label">Statut</label>
                <select id="statut" name="statut" class="form-select">
                  <option value="">Tous</option>
                  <option value="actif" <?= $statut === 'actif' ? 'selected' : '' ?>>Actif</option>
                  <option value="bloque" <?= $statut === 'bloque' ? 'selected' : '' ?>>Bloqué</option>
                  <option value="non_verifie" <?= $statut === 'non_verifie' ? 'selected' : '' ?>>E-mail non vérifié</option>
                </select>
              </div>
              <div class="col-md-2">
                <label for="tri" class="form-label">Trier par</label>
                <select id="tri" name="tri" class="form-select">
                  <option value="recent" <?= $tri === 'recent' ? 'selected' : '' ?>>Plus récents</option>
                  <option value="ancien" <?= $tri === 'ancien' ? 'selected' : '' ?>>Plus anciens</option>
                  <option value="nom" <?= $tri === 'nom' ? 'selected' : '' ?>>Nom</option>
                  <option value="email" <?= $tri === 'email' ? 'selected' : '' ?>>E-mail</option>
                </select>
              </div>
              <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-vivora w-100"><i class="bi bi-search" aria-hidden="true"></i> Filtrer</button>
                <a href="utilisateurs-liste.php" class="btn btn-outline-secondary" title="Réinitialiser" aria-label="Réinitialiser"><i class="bi bi-x-lg" aria-hidden="true"></i></a>
              </div>
            </form>
          </div>
        </div>

        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title" id="nombre-utilisateurs" aria-live="polite"><?= $total ?> utilisateur(s)<?= $pages > 1 ? ' - page ' . $page . ' sur ' . $pages : '' ?></h3>
            <div class="card-tools d-flex gap-2">
              <a href="utilisateurs-export.php<?= empty($filtres) ? '' : '?' . htmlspecialchars(http_build_query($filtres)) ?>" id="lien-export" class="btn btn-sm btn-outline-secondary"><i class="bi bi-filetype-csv" aria-hidden="true"></i> Exporter en CSV</a>
              <a href="utilisateur-ajout.php" class="btn btn-sm btn-vivora"><i class="bi bi-person-plus" aria-hidden="true"></i> Ajouter</a>
            </div>
          </div>
          <form id="actions-groupees" method="post" action="utilisateurs-groupe.php" class="barre-actions-groupees d-flex flex-wrap align-items-start gap-2 px-3 py-2 border-bottom" novalidate>
            <?= champJeton() ?>
            <input type="hidden" name="retour" value="<?= htmlspecialchars(http_build_query(array_merge($filtres, $page > 1 ? ['page' => $page] : []))) ?>">
            <div>
              <label for="action-groupee" class="visually-hidden">Action sur la sélection</label>
              <select id="action-groupee" name="action" class="form-select form-select-sm" data-regle="choix">
                <option value="">-- Action sur la sélection --</option>
                <option value="bloquer">Bloquer</option>
                <option value="debloquer">Débloquer</option>
                <option value="supprimer">Supprimer</option>
              </select>
              <div class="erreur-champ"></div>
            </div>
            <button type="submit" class="btn btn-sm btn-outline-dark"><i class="bi bi-check2-square" aria-hidden="true"></i> Appliquer</button>
            <span class="small text-muted pt-1" id="nombre-selection" aria-live="polite">0 utilisateur sélectionné</span>
            <div class="erreur-champ w-100" id="erreur-selection"></div>
          </form>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th><input class="form-check-input" type="checkbox" id="tout-cocher" aria-label="Sélectionner tous les utilisateurs de la page"></th>
                  <th>#</th>
                  <th>Nom et prénom</th>
                  <th>E-mail</th>
                  <th>Téléphone</th>
                  <th>Rôle</th>
                  <th>Statut</th>
                  <th>Besoins</th>
                  <th>Inscription</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody id="lignes-utilisateurs">
                <?php include __DIR__ . '/includes/lignes-utilisateurs.php'; ?>
              </tbody>
            </table>
          </div>
          <div class="card-footer" id="pagination-utilisateurs">
            <?php include __DIR__ . '/includes/pagination-utilisateurs.php'; ?>
          </div>
        </div>

<script src="assets/js/recherche-utilisateurs.js"></script>
<script src="assets/js/actions-groupees.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
