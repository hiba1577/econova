<?php
/** Vue Front : connexion. Variables : $erreurs, $email */
$titreOnglet = 'Connexion';
require __DIR__ . '/../layout/header.php';
?>
<section class="breadcrumbs"><div class="container"><h2>Connexion</h2></div></section>
<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-5 col-md-8">
        <?php include __DIR__ . '/../layout/messages.php'; ?>
        <form method="post" action="<?= BASE_URL ?>index.php?controller=auth&action=connexion" class="card card-body shadow-sm border-0" novalidate>
          <?= champCsrf() ?>
          <?php if (isset($erreurs['general'])): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($erreurs['general']) ?></div>
          <?php endif; ?>
          <div class="mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($email) ?>" required>
            <div class="text-danger small"><?= htmlspecialchars($erreurs['email'] ?? '') ?></div>
          </div>
          <div class="mb-3">
            <label for="mot_de_passe" class="form-label">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control" required>
            <div class="text-danger small"><?= htmlspecialchars($erreurs['mot_de_passe'] ?? '') ?></div>
          </div>
          <button type="submit" class="btn btn-vivora-secondary w-100">Se connecter</button>
          <p class="mt-3 mb-0 text-center">Pas encore de compte ?
            <a href="<?= BASE_URL ?>index.php?controller=auth&action=inscription">Créer un compte</a></p>
        </form>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
