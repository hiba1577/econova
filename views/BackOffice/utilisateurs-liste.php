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
                <button type="submit" class="btn btn-vivora w-100"><i class="bi bi-search"></i> Filtrer</button>
                <a href="utilisateurs-liste.php" class="btn btn-outline-secondary" title="Réinitialiser"><i class="bi bi-x-lg"></i></a>
              </div>
            </form>
          </div>
        </div>

        <div class="card mb-4">
          <div class="card-header">
            <h3 class="card-title" id="nombre-utilisateurs" aria-live="polite"><?= $total ?> utilisateur(s)<?= $pages > 1 ? ' - page ' . $page . ' sur ' . $pages : '' ?></h3>
            <div class="card-tools">
              <a href="utilisateur-ajout.php" class="btn btn-sm btn-vivora"><i class="bi bi-person-plus"></i> Ajouter</a>
            </div>
          </div>
          <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
              <thead>
                <tr>
                  <th>#</th>
                  <th>Nom et prénom</th>
                  <th>E-mail</th>
                  <th>Téléphone</th>
                  <th>Rôle</th>
                  <th>Statut</th>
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

<?php include __DIR__ . '/includes/footer.php'; ?>
