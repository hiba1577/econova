<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/JetonController.php';

// Le jeton est dans l'adresse : ne pas l'envoyer à d'autres sites par l'en-tête Referer
header('Referrer-Policy: no-referrer');

$utilisateurController = new UtilisateurController();
$jetonController = new JetonController();
$jeton = $_POST['token'] ?? ($_GET['token'] ?? '');
$demande = $jetonController->trouverValide('reinitialisation_mdp', $jeton);
$erreurs = [];

if ($demande && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $erreurs = $utilisateurController->validerMotDePasse($_POST['mot_de_passe'] ?? '', $_POST['confirmation'] ?? '');
    if (empty($erreurs)) {
        $utilisateurController->reinitialiserMotDePasse($demande['utilisateur_id'], $_POST['mot_de_passe']);
        $jetonController->marquerUtilise('reinitialisation_mdp', $demande['id']);
        $connexionController = new ConnexionController();
        $connexionController->supprimerJetonsUtilisateur($demande['utilisateur_id']);
        if (estConnecte()) {
            fermerSession();
            session_start();
        }
        $_SESSION['message'] = 'Votre mot de passe a été changé. Vous pouvez vous connecter.';
        header('Location: connexion.php');
        exit;
    }
}

$titre = 'Nouveau mot de passe';
$sousTitre = 'Choisissez un nouveau mot de passe pour votre compte';
$pageActive = 'connexion';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <div class="row justify-content-center">
          <div class="col-lg-5 col-md-8">
            <?php if (!$demande): ?>
              <div class="formulaire-vivora zone-danger">
                <h2 class="h4">Lien invalide</h2>
                <p>Ce lien de réinitialisation n'est plus valable : il a expiré (1 heure) ou il a déjà été utilisé.</p>
                <a href="mot-de-passe-oublie.php" class="btn btn-vivora">Demander un nouveau lien</a>
              </div>
            <?php else: ?>
              <form method="post" action="reinitialiser-mdp.php" class="formulaire-vivora" novalidate>
                <?= champJeton() ?>
                <input type="hidden" name="token" value="<?= htmlspecialchars($jeton) ?>">
                <div class="mb-3">
                  <label for="mot_de_passe" class="form-label">Nouveau mot de passe</label>
                  <input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control" data-regle="motdepasse" data-force="1" autocomplete="new-password">
                  <div class="form-text">8 caractères minimum, une majuscule et un chiffre.</div>
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['mot_de_passe'] ?? '') ?></div>
                </div>
                <div class="mb-3">
                  <label for="confirmation" class="form-label">Confirmer le mot de passe</label>
                  <input type="password" id="confirmation" name="confirmation" class="form-control" data-regle="confirmation" data-champ="mot_de_passe" autocomplete="new-password">
                  <div class="erreur-champ"><?= htmlspecialchars($erreurs['confirmation'] ?? '') ?></div>
                </div>
                <button type="submit" class="btn btn-vivora btn-lg w-100">Enregistrer le nouveau mot de passe</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
