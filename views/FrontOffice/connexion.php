<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';

if (estConnecte()) {
    header('Location: ' . ($_SESSION['user']['role'] === 'admin' ? '../BackOffice/dashboard.php' : 'mon-profil.php'));
    exit;
}

$erreurs = [];
$email = '';
$renvoyerLien = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Adresse e-mail invalide.';
    }
    if ($motDePasse === '') {
        $erreurs['mot_de_passe'] = 'Veuillez saisir votre mot de passe.';
    }

    if (empty($erreurs)) {
        $utilisateurController = new UtilisateurController();
        $utilisateur = $utilisateurController->verifierConnexion($email, $motDePasse);
        if (!$utilisateur) {
            $erreurs['general'] = 'E-mail ou mot de passe incorrect.';
        } elseif ($utilisateur['statut'] === 'bloque') {
            $erreurs['general'] = 'Votre compte est bloqué. Contactez l\'administrateur de Vivora.';
        } elseif (!$utilisateur['email_verifie']) {
            $erreurs['general'] = 'Votre adresse e-mail n\'est pas encore vérifiée. Cliquez sur le lien d\'activation reçu par e-mail, ou demandez un nouveau lien.';
            $renvoyerLien = true;
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => $utilisateur['id'],
                'nom' => $utilisateur['nom'],
                'prenom' => $utilisateur['prenom'],
                'email' => $utilisateur['email'],
                'role' => $utilisateur['role']
            ];
            $_SESSION['message'] = 'Bienvenue ' . $utilisateur['prenom'] . ' !';
            if ($utilisateur['role'] === 'admin') {
                header('Location: ../BackOffice/dashboard.php');
            } else {
                header('Location: index.php');
            }
            exit;
        }
    }
}

$titre = 'Connexion';
$sousTitre = 'Accédez à votre espace Vivora';
$pageActive = 'connexion';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-5 col-md-8">
            <?php if ($renvoyerLien): ?>
              <form method="post" action="renvoyer-verification.php" class="alert alert-warning d-flex flex-wrap align-items-center gap-2" novalidate>
                <?= champJeton() ?>
                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                <span><i class="bi bi-envelope-exclamation" aria-hidden="true"></i> Vous n'avez pas reçu le lien ?</span>
                <button type="submit" class="btn btn-sm btn-vivora">Renvoyer le lien</button>
              </form>
            <?php endif; ?>
            <form method="post" action="connexion.php" class="formulaire-vivora" novalidate>
              <?= champJeton() ?>
              <?php if (isset($erreurs['general'])): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($erreurs['general']) ?></div>
              <?php endif; ?>
              <div class="mb-3">
                <label for="email" class="form-label">E-mail</label>
                <input type="email" id="email" name="email" class="form-control" data-regle="email" value="<?= htmlspecialchars($email) ?>">
                <div class="erreur-champ"><?= htmlspecialchars($erreurs['email'] ?? '') ?></div>
              </div>
              <div class="mb-3">
                <label for="mot_de_passe" class="form-label">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control" data-regle="requis">
                <div class="erreur-champ"><?= htmlspecialchars($erreurs['mot_de_passe'] ?? '') ?></div>
                <p class="small mt-1 mb-0"><a href="mot-de-passe-oublie.php">Mot de passe oublié ?</a></p>
              </div>
              <div class="text-center">
                <button type="submit" class="btn btn-vivora btn-lg w-100">Se connecter</button>
                <p class="mt-3">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
