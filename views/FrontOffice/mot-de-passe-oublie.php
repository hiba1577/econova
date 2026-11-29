<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/JetonController.php';
require_once __DIR__ . '/../../controllers/EmailController.php';

if (estConnecte()) {
    header('Location: mon-profil.php');
    exit;
}

$erreurs = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Adresse e-mail invalide.';
    }

    if (empty($erreurs)) {
        $utilisateurController = new UtilisateurController();
        $utilisateur = $utilisateurController->getUtilisateurByEmail($email);
        if ($utilisateur && $utilisateur['statut'] === 'actif') {
            $jetonController = new JetonController();
            $emailController = new EmailController();
            $jeton = $jetonController->creer('reinitialisation_mdp', $utilisateur['id'], 60);
            if ($jeton) {
                $lien = $emailController->urlSite() . '/views/FrontOffice/reinitialiser-mdp.php?token=' . $jeton;
                $emailController->envoyerLien(
                    $utilisateur['email'],
                    $utilisateur['prenom'],
                    'Réinitialisation de votre mot de passe Vivora',
                    'Vous avez demandé à changer votre mot de passe. Cliquez sur le bouton pour en choisir un nouveau.',
                    'Choisir un nouveau mot de passe',
                    $lien,
                    '1 heure'
                );
            }
        }
        // Toujours le même message : on ne révèle pas si l'adresse a un compte
        $_SESSION['message'] = 'Si un compte existe avec cette adresse, un e-mail avec un lien de réinitialisation vient d\'être envoyé. Le lien est valable 1 heure.';
        header('Location: mot-de-passe-oublie.php');
        exit;
    }
}

$titre = 'Mot de passe oublié';
$sousTitre = 'Recevez un lien pour choisir un nouveau mot de passe';
$pageActive = 'connexion';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-5 col-md-8">
            <form method="post" action="mot-de-passe-oublie.php" class="formulaire-vivora" novalidate>
              <?= champJeton() ?>
              <p>Saisissez l'adresse e-mail de votre compte. Vous recevrez un lien valable 1 heure.</p>
              <div class="mb-3">
                <label for="email" class="form-label">E-mail</label>
                <input type="email" id="email" name="email" class="form-control" data-regle="email" value="<?= htmlspecialchars($email) ?>" autocomplete="email">
                <div class="erreur-champ"><?= htmlspecialchars($erreurs['email'] ?? '') ?></div>
              </div>
              <button type="submit" class="btn btn-vivora btn-lg w-100">Envoyer le lien</button>
              <p class="mt-3 text-center"><a href="connexion.php">Retour à la connexion</a></p>
            </form>
          </div>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
