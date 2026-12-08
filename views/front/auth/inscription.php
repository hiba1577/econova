<?php
/** Vue Front : création de compte. Variables : $erreurs, $d */
$titreOnglet = 'Créer un compte';
require __DIR__ . '/../layout/header.php';
$champ = fn(string $k) => '<div class="text-danger small">' . htmlspecialchars($erreurs[$k] ?? '') . '</div>';
?>
<section class="breadcrumbs"><div class="container"><h2>Créer un compte</h2></div></section>
<section class="py-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-6 col-md-8">
        <form method="post" action="<?= BASE_URL ?>index.php?controller=auth&action=inscription" class="card card-body shadow-sm border-0" novalidate>
          <?= champCsrf() ?>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="prenom" class="form-label">Prénom</label>
              <input type="text" id="prenom" name="prenom" class="form-control" value="<?= htmlspecialchars($d['prenom']) ?>" required>
              <?= $champ('prenom') ?>
            </div>
            <div class="col-md-6 mb-3">
              <label for="nom" class="form-label">Nom</label>
              <input type="text" id="nom" name="nom" class="form-control" value="<?= htmlspecialchars($d['nom']) ?>" required>
              <?= $champ('nom') ?>
            </div>
          </div>
          <div class="mb-3">
            <label for="email" class="form-label">E-mail</label>
            <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($d['email']) ?>" required>
            <?= $champ('email') ?>
          </div>
          <div class="mb-3">
            <label for="mot_de_passe" class="form-label">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control" required>
            <div class="form-text">8 caractères minimum, une majuscule et un chiffre.</div>
            <?= $champ('mot_de_passe') ?>
          </div>
          <div class="mb-3">
            <label for="confirmation" class="form-label">Confirmer le mot de passe</label>
            <input type="password" id="confirmation" name="confirmation" class="form-control" required>
            <?= $champ('confirmation') ?>
          </div>
          <button type="submit" class="btn btn-vivora-secondary w-100">Créer mon compte</button>
          <p class="mt-3 mb-0 text-center">Déjà un compte ?
            <a href="<?= BASE_URL ?>index.php?controller=auth&action=connexion">Se connecter</a></p>
        </form>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/../layout/footer.php'; ?>
