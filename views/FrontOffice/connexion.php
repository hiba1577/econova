<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/ConnexionController.php';
require_once __DIR__ . '/../../lib/FaceService.php';

if (estConnecte()) {
    header('Location: ' . ($_SESSION['user']['role'] === 'admin' ? '../BackOffice/dashboard.php' : 'mon-profil.php'));
    exit;
}

$connexionController = new ConnexionController();
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$erreurs = [];
$email = '';
$renvoyerLien = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';
    $captchaDemande = $connexionController->nombreEchecs($email, $ip) >= ConnexionController::SEUIL_CAPTCHA;
    $attente = $connexionController->minutesBlocage($email, $ip);

    if ($attente > 0) {
        // Bloqué : on ne vérifie même pas le mot de passe
        $erreurs['general'] = 'Trop de tentatives, réessayez dans ' . $attente . ' minute' . ($attente > 1 ? 's' : '') . '.';
    } else {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Adresse e-mail invalide.';
        }
        if ($motDePasse === '') {
            $erreurs['mot_de_passe'] = 'Veuillez saisir votre mot de passe.';
        }
        if (empty($erreurs) && $captchaDemande && !$connexionController->verifierCaptcha($_POST['captcha'] ?? '')) {
            $erreurs['captcha'] = 'Le résultat du calcul est incorrect.';
            $connexionController->enregistrerTentative($email, $ip, false);
            // Ce mauvais calcul était peut-être le 5e échec : annoncer le blocage tout de suite
            $attente = $connexionController->minutesBlocage($email, $ip);
            if ($attente > 0) {
                $erreurs['general'] = 'Trop de tentatives, réessayez dans ' . $attente . ' minute' . ($attente > 1 ? 's' : '') . '.';
            }
        }
    }

    if (empty($erreurs)) {
        $utilisateurController = new UtilisateurController();
        $utilisateur = $utilisateurController->verifierConnexion($email, $motDePasse);
        if (!$utilisateur) {
            $connexionController->enregistrerTentative($email, $ip, false);
            $reste = ConnexionController::MAX_ECHECS - $connexionController->nombreEchecs($email, $ip);
            $erreurs['general'] = 'E-mail ou mot de passe incorrect.';
            if ($reste <= 0) {
                $erreurs['general'] = 'Trop de tentatives, réessayez dans ' . ConnexionController::MINUTES_BLOCAGE . ' minutes.';
            } elseif ($reste <= 2) {
                $erreurs['general'] .= ' Encore ' . $reste . ' essai(s) avant un blocage de ' . ConnexionController::MINUTES_BLOCAGE . ' minutes.';
            }
        } elseif ($utilisateur['statut'] === 'bloque') {
            $erreurs['general'] = 'Votre compte est bloqué. Contactez l\'administrateur de Vivora.';
        } elseif (!$utilisateur['email_verifie']) {
            $erreurs['general'] = 'Votre adresse e-mail n\'est pas encore vérifiée. Cliquez sur le lien d\'activation reçu par e-mail, ou demandez un nouveau lien.';
            $renvoyerLien = true;
        } else {
            $connexionController->enregistrerTentative($email, $ip, true);
            ouvrirSession($utilisateur);
            if (!empty($_POST['souvenir'])) {
                $connexionController->creerJetonSouvenir($utilisateur['id']);
            }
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

// À partir de 3 échecs : une addition à résoudre (nouvelle à chaque affichage)
$captcha = null;
if ($connexionController->nombreEchecs($email, $ip) >= ConnexionController::SEUIL_CAPTCHA && $connexionController->minutesBlocage($email, $ip) === 0) {
    $captcha = $connexionController->nouveauCaptcha();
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
                <button type="submit" class="btn btn-sm btn-vivora">Renvoyer l’e-mail de vérification</button>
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
              <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="souvenir" name="souvenir" value="1" <?= !empty($_POST['souvenir']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="souvenir">Se souvenir de moi (30 jours)</label>
                <div class="form-text">À ne pas cocher sur un ordinateur partagé.</div>
              </div>
              <?php if ($captcha): ?>
                <div class="mb-3 bloc-captcha">
                  <label for="captcha" class="form-label">Vérification : combien font <?= $captcha[0] ?> + <?= $captcha[1] ?> ?</label>
                  <input type="text" id="captcha" name="captcha" class="form-control" inputmode="numeric" autocomplete="off" data-regle="entier" data-min="0" data-max="99">
                  <div class="form-text">Plusieurs essais ont échoué : prouvez que vous n'êtes pas un robot.</div>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['captcha'] ?? '') ?></div>
                </div>
              <?php endif; ?>
              <div class="text-center">
                <button type="submit" class="btn btn-vivora btn-lg w-100">Se connecter</button>
                <?php $faceConnexion = new FaceService(); ?>
                <?php if ($faceConnexion->estActif() && FaceService::modelesDisponibles()): ?>
                  <a href="connexion-face.php" class="btn btn-outline-vivora btn-lg w-100 mt-2"><i class="bi bi-person-bounding-box" aria-hidden="true"></i> Se connecter avec mon visage</a>
                <?php endif; ?>
                <p class="mt-3">Pas encore de compte ? <a href="inscription.php">Créer un compte</a></p>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
