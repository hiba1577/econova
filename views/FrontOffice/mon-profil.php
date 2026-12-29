<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/ProfilAccessibiliteController.php';
require_once __DIR__ . '/../../controllers/DonController.php';
require_once __DIR__ . '/../../lib/FaceService.php';

exigerConnexion();

$utilisateurController = new UtilisateurController();
$profilController = new ProfilAccessibiliteController();
$donController = new DonController();
$id = $_SESSION['user']['id'];
$utilisateur = $utilisateurController->getUtilisateurById($id);

if (!$utilisateur) {
    fermerSession();
    header('Location: connexion.php');
    exit;
}

$profil = $profilController->getProfilByUserId($id);
$statsDonateur = $donController->statistiquesDonateur($id);
$badges = $donController->badges($statsDonateur);
$prochainBadge = $donController->prochainBadge($statsDonateur);
$prochainSang = $donController->prochainDonSang($_SESSION['user']['id']);
$valeurs = $utilisateur;
$valeursProfil = $profil ? $profil : ['besoin_visuel' => 0, 'besoin_moteur' => 0, 'besoin_auditif' => 0, 'taille_texte' => 'normal', 'contraste_fort' => 0, 'lecture_facile' => 0];
$erreursInfos = [];
$erreursMdp = [];
$erreursProfil = [];
$erreursSuppression = [];
$erreursPhoto = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $action = $_POST['action'] ?? '';

    if ($action === 'photo') {
        $upload = $utilisateurController->uploadPhoto($_FILES['photo'] ?? null);
        if ($upload['erreur']) {
            $erreursPhoto['photo'] = $upload['erreur'];
        } else {
            $utilisateurController->changerPhoto($id, $upload['nom']);
            $_SESSION['user']['photo'] = $upload['nom'];
            $_SESSION['message'] = 'Votre photo de profil a été mise à jour.';
            header('Location: mon-profil.php');
            exit;
        }
    }

    if ($action === 'retirer_photo') {
        $utilisateurController->changerPhoto($id, null);
        $_SESSION['user']['photo'] = null;
        $_SESSION['message'] = 'Votre photo de profil a été retirée.';
        header('Location: mon-profil.php');
        exit;
    }

    if ($action === 'infos') {
        $valeurs = array_merge($utilisateur, $_POST);
        $erreursInfos = $utilisateurController->validerUtilisateur($_POST, $id, false);
        if (empty($erreursInfos)) {
            $modifie = new Utilisateur(
                $id,
                trim($_POST['nom']),
                trim($_POST['prenom']),
                trim($_POST['email']),
                '',
                trim($_POST['telephone']),
                $utilisateur['role'],
                $utilisateur['statut']
            );
            if ($utilisateurController->Update($modifie, $id)) {
                $_SESSION['user']['nom'] = $modifie->getNom();
                $_SESSION['user']['prenom'] = $modifie->getPrenom();
                $_SESSION['user']['email'] = $modifie->getEmail();
                $_SESSION['message'] = 'Vos informations ont été mises à jour.';
                header('Location: mon-profil.php');
                exit;
            }
        }
    }

    if ($action === 'motdepasse') {
        if (!password_verify($_POST['ancien_mot_de_passe'] ?? '', $utilisateur['mot_de_passe'])) {
            $erreursMdp['ancien_mot_de_passe'] = 'L\'ancien mot de passe est incorrect.';
        }
        $erreursMdp = array_merge($erreursMdp, $utilisateurController->validerMotDePasse($_POST['mot_de_passe'] ?? '', $_POST['confirmation'] ?? ''));
        if (empty($erreursMdp)) {
            $utilisateurController->changerMotDePasse($id, $_POST['mot_de_passe']);
            // Un nouveau mot de passe déconnecte tous les appareils mémorisés
            $connexionController = new ConnexionController();
            $connexionController->supprimerJetonsUtilisateur($id);
            $connexionController->oublierCetAppareil();
            session_regenerate_id(true);
            $_SESSION['message'] = 'Votre mot de passe a été changé. Les appareils mémorisés (« se souvenir de moi ») ont été déconnectés.';
            header('Location: mon-profil.php');
            exit;
        }
    }

    if ($action === 'accessibilite') {
        $erreursProfil = $profilController->valider($_POST);
        if (empty($erreursProfil)) {
            $profilController->enregistrer($profilController->depuisFormulaire($_POST, $id));
            majAccessibilite($profilController->getProfilByUserId($id));
            $_SESSION['message'] = 'Votre profil d\'accessibilité a été enregistré.';
            header('Location: mon-profil.php');
            exit;
        }
    }

    if ($action === 'supprimer') {
        if ($utilisateur['role'] === 'admin') {
            $erreursSuppression['general'] = 'Un administrateur ne peut pas supprimer son propre compte.';
        } elseif (!password_verify($_POST['mot_de_passe_suppression'] ?? '', $utilisateur['mot_de_passe'])) {
            $erreursSuppression['mot_de_passe_suppression'] = 'Mot de passe incorrect.';
        } else {
            $utilisateurController->Delete($id);
            fermerSession();
            session_start();
            $_SESSION['message'] = 'Votre compte a été supprimé.';
            header('Location: index.php');
            exit;
        }
    }

    if ($action === 'deconnecter_appareils') {
        // Garde cet appareil, supprime les jetons « se souvenir de moi » des autres
        $connexionController = new ConnexionController();
        $nombre = $connexionController->supprimerJetonsUtilisateur($id, $connexionController->selecteurCourant());
        $_SESSION['message'] = $nombre > 0 ? $nombre . ' autre(s) appareil(s) déconnecté(s).' : 'Aucun autre appareil n\'était mémorisé.';
        header('Location: mon-profil.php?onglet=securite');
        exit;
    }
}

$connexionController = new ConnexionController();
$historique = $connexionController->readHistorique($id, 10);
$appareils = $connexionController->compterJetons($id);
$ongletSecurite = ($_GET['onglet'] ?? '') === 'securite';

$titre = 'Mon profil';
$sousTitre = 'Mes informations, mon profil d\'accessibilité et la sécurité de mon compte';
$pageActive = 'profil';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
      <div class="container">
        <ul class="nav nav-tabs mb-4 onglets-profil" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link <?= $ongletSecurite ? '' : 'active' ?>" id="onglet-compte-tab" data-bs-toggle="tab" data-bs-target="#onglet-compte" type="button" role="tab" aria-controls="onglet-compte" aria-selected="<?= $ongletSecurite ? 'false' : 'true' ?>"><i class="bi bi-person" aria-hidden="true"></i> Mon compte</button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link <?= $ongletSecurite ? 'active' : '' ?>" id="onglet-securite-tab" data-bs-toggle="tab" data-bs-target="#onglet-securite" type="button" role="tab" aria-controls="onglet-securite" aria-selected="<?= $ongletSecurite ? 'true' : 'false' ?>"><i class="bi bi-shield-lock" aria-hidden="true"></i> Sécurité du compte</button>
          </li>
        </ul>

        <div class="tab-content">
        <div class="tab-pane fade <?= $ongletSecurite ? '' : 'show active' ?>" id="onglet-compte" role="tabpanel" aria-labelledby="onglet-compte-tab" tabindex="0">
        <?php include __DIR__ . '/includes/badges.php'; ?>

        <div class="row gy-4">
          <?php $faceServiceProfil = new FaceService(); ?>
          <?php if ($faceServiceProfil->estActif() && FaceService::modelesDisponibles() && $utilisateur['role'] !== 'admin'): ?>
          <div class="col-12">
            <div class="formulaire-vivora">
              <h3><i class="bi bi-person-bounding-box" aria-hidden="true"></i> Connexion par Face ID</h3>
              <p>Vos empreintes biométriques sont calculées localement dans votre navigateur et stockées dans la base de données pour la connexion. Aucune image n’est envoyée. Vous pouvez les supprimer à tout moment.</p>
              <?php if (!empty($utilisateur['face_actif'])): ?>
                <p class="text-success"><strong>Face ID activé.</strong></p>
                <a href="face-enregistrer.php" class="btn btn-outline-vivora">Modifier mon visage</a>
                <form method="post" action="face-supprimer.php" class="d-inline">
                  <?= champJeton() ?>
                  <button type="submit" class="btn btn-outline-danger">Supprimer mon visage</button>
                </form>
              <?php else: ?>
                <a href="face-enregistrer.php" class="btn btn-vivora">Enregistrer mon visage</a>
              <?php endif; ?>
            </div>
          </div>
          <?php endif; ?>

          <div class="col-12">
            <div class="formulaire-vivora bloc-photo">
              <div class="d-flex flex-wrap align-items-center gap-4">
                <div class="text-center">
                  <div class="apercu-photo" id="apercu-photo"><?= afficherAvatar($utilisateur['prenom'], $utilisateur['nom'], $utilisateur['photo'], 'grand') ?></div>
                  <?php if (!empty($utilisateur['photo'])): ?>
                    <form method="post" action="mon-profil.php" class="mt-2" novalidate>
                      <?= champJeton() ?>
                      <input type="hidden" name="action" value="retirer_photo">
                      <button type="submit" class="btn btn-sm btn-outline-danger">Retirer ma photo</button>
                    </form>
                  <?php endif; ?>
                </div>
                <form method="post" action="mon-profil.php" enctype="multipart/form-data" class="flex-grow-1" novalidate>
                  <?= champJeton() ?>
                  <input type="hidden" name="action" value="photo">
                  <h3 class="mb-3"><i class="bi bi-camera" aria-hidden="true"></i> Ma photo de profil</h3>
                  <div class="mb-3">
                    <label for="photo" class="form-label">Choisir une image (jpg, png ou webp, 2 Mo maximum)</label>
                    <input type="file" id="photo" name="photo" class="form-control" accept=".jpg,.jpeg,.png,.webp" data-regle="image" data-apercu="apercu-photo">
                    <div class="erreur-champ"><?= htmlspecialchars($erreursPhoto['photo'] ?? '') ?></div>
                  </div>
                  <button type="submit" class="btn btn-vivora"><i class="bi bi-upload" aria-hidden="true"></i> Enregistrer la photo</button>
                </form>
              </div>
            </div>
          </div>

          <div class="col-lg-6">
            <form method="post" action="mon-profil.php" class="formulaire-vivora h-100" novalidate>
              <?= champJeton() ?>
              <input type="hidden" name="action" value="infos">
              <h3 class="mb-3"><i class="bi bi-person" aria-hidden="true"></i> Mes informations</h3>
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="nom" class="form-label">Nom</label>
                  <input type="text" id="nom" name="nom" class="form-control" data-regle="nom" value="<?= htmlspecialchars($valeurs['nom'] ?? '') ?>">
                  <div class="erreur-champ"><?= htmlspecialchars($erreursInfos['nom'] ?? '') ?></div>
                </div>
                <div class="col-md-6 mb-3">
                  <label for="prenom" class="form-label">Prénom</label>
                  <input type="text" id="prenom" name="prenom" class="form-control" data-regle="nom" value="<?= htmlspecialchars($valeurs['prenom'] ?? '') ?>">
                  <div class="erreur-champ"><?= htmlspecialchars($erreursInfos['prenom'] ?? '') ?></div>
                </div>
              </div>
              <div class="mb-3">
                <label for="email" class="form-label">E-mail</label>
                <input type="email" id="email" name="email" class="form-control" data-regle="email" value="<?= htmlspecialchars($valeurs['email'] ?? '') ?>">
                <div class="erreur-champ"><?= htmlspecialchars($erreursInfos['email'] ?? '') ?></div>
              </div>
              <div class="mb-3">
                <label for="telephone" class="form-label">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" class="form-control" data-regle="telephone" value="<?= htmlspecialchars($valeurs['telephone'] ?? '') ?>">
                <div class="erreur-champ"><?= htmlspecialchars($erreursInfos['telephone'] ?? '') ?></div>
              </div>
              <p class="small text-muted">Inscrit le <?= htmlspecialchars(date('d/m/Y', strtotime($utilisateur['date_inscription']))) ?></p>
              <button type="submit" class="btn btn-vivora">Enregistrer mes informations</button>
            </form>
          </div>

          <div class="col-lg-6">
            <form method="post" action="mon-profil.php" class="formulaire-vivora h-100" novalidate>
              <?= champJeton() ?>
              <input type="hidden" name="action" value="motdepasse">
              <h3 class="mb-3"><i class="bi bi-key" aria-hidden="true"></i> Changer mon mot de passe</h3>
              <div class="mb-3">
                <label for="ancien_mot_de_passe" class="form-label">Ancien mot de passe</label>
                <input type="password" id="ancien_mot_de_passe" name="ancien_mot_de_passe" class="form-control" data-regle="requis">
                <div class="erreur-champ"><?= htmlspecialchars($erreursMdp['ancien_mot_de_passe'] ?? '') ?></div>
              </div>
              <div class="mb-3">
                <label for="nouveau_mot_de_passe" class="form-label">Nouveau mot de passe</label>
                <input type="password" id="nouveau_mot_de_passe" name="mot_de_passe" class="form-control" data-regle="motdepasse" data-force="1" autocomplete="new-password">
                <div class="form-text">8 caractères minimum, une majuscule et un chiffre.</div>
                <div class="erreur-champ"><?= htmlspecialchars($erreursMdp['mot_de_passe'] ?? '') ?></div>
              </div>
              <div class="mb-3">
                <label for="confirmation" class="form-label">Confirmer le nouveau mot de passe</label>
                <input type="password" id="confirmation" name="confirmation" class="form-control" data-regle="confirmation" data-champ="nouveau_mot_de_passe">
                <div class="erreur-champ"><?= htmlspecialchars($erreursMdp['confirmation'] ?? '') ?></div>
              </div>
              <button type="submit" class="btn btn-vivora">Changer le mot de passe</button>
            </form>
          </div>

          <div class="col-lg-6">
            <form method="post" action="mon-profil.php" class="formulaire-vivora h-100" novalidate>
              <?= champJeton() ?>
              <input type="hidden" name="action" value="accessibilite">
              <h3 class="mb-3"><i class="bi bi-universal-access" aria-hidden="true"></i> Mon profil d'accessibilité</h3>
              <div class="mb-3">
                <span class="form-label d-block">Mes besoins</span>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="checkbox" id="besoin_visuel" name="besoin_visuel" value="1" <?= !empty($valeursProfil['besoin_visuel']) ? 'checked' : '' ?>>
                  <label class="form-check-label" for="besoin_visuel">Visuel</label>
                </div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="checkbox" id="besoin_moteur" name="besoin_moteur" value="1" <?= !empty($valeursProfil['besoin_moteur']) ? 'checked' : '' ?>>
                  <label class="form-check-label" for="besoin_moteur">Moteur</label>
                </div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="checkbox" id="besoin_auditif" name="besoin_auditif" value="1" <?= !empty($valeursProfil['besoin_auditif']) ? 'checked' : '' ?>>
                  <label class="form-check-label" for="besoin_auditif">Auditif</label>
                </div>
              </div>
              <div class="mb-3">
                <label for="taille_texte" class="form-label">Taille du texte</label>
                <select id="taille_texte" name="taille_texte" class="form-select" data-regle="choix">
                  <option value="normal" <?= $valeursProfil['taille_texte'] === 'normal' ? 'selected' : '' ?>>Normal</option>
                  <option value="grand" <?= $valeursProfil['taille_texte'] === 'grand' ? 'selected' : '' ?>>Grand</option>
                  <option value="tres-grand" <?= $valeursProfil['taille_texte'] === 'tres-grand' ? 'selected' : '' ?>>Très grand</option>
                </select>
                <div class="erreur-champ"><?= htmlspecialchars($erreursProfil['taille_texte'] ?? '') ?></div>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="contraste_fort" name="contraste_fort" value="1" <?= !empty($valeursProfil['contraste_fort']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="contraste_fort">Contraste fort</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="lecture_facile" name="lecture_facile" value="1" <?= !empty($valeursProfil['lecture_facile']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="lecture_facile">Lecture facile</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="police_dyslexie" name="police_dyslexie" value="1" <?= !empty($valeursProfil['police_dyslexie']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="police_dyslexie">Police adaptée à la dyslexie</label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="surligner_liens" name="surligner_liens" value="1" <?= !empty($valeursProfil['surligner_liens']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="surligner_liens">Surligner les liens</label>
              </div>
              <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="grand_curseur" name="grand_curseur" value="1" <?= !empty($valeursProfil['grand_curseur']) ? 'checked' : '' ?>>
                <label class="form-check-label" for="grand_curseur">Curseur agrandi</label>
              </div>
              <button type="submit" class="btn btn-vivora">Enregistrer mon profil</button>
            </form>
          </div>

          <div class="col-lg-6">
            <form method="post" action="mon-profil.php" class="formulaire-vivora zone-danger h-100" novalidate onsubmit="return confirm('Voulez-vous vraiment supprimer votre compte ? Cette action est définitive.');">
              <?= champJeton() ?>
              <input type="hidden" name="action" value="supprimer">
              <h3 class="mb-3"><i class="bi bi-trash" aria-hidden="true"></i> Supprimer mon compte</h3>
              <?php if (isset($erreursSuppression['general'])): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($erreursSuppression['general']) ?></div>
              <?php endif; ?>
              <?php if ($utilisateur['role'] === 'admin'): ?>
                <p>Un administrateur ne peut pas supprimer son propre compte.</p>
              <?php else: ?>
                <p>Votre compte et votre profil d'accessibilité seront supprimés définitivement.</p>
                <div class="mb-3">
                  <label for="mot_de_passe_suppression" class="form-label">Confirmez avec votre mot de passe</label>
                  <input type="password" id="mot_de_passe_suppression" name="mot_de_passe_suppression" class="form-control" data-regle="requis">
                  <div class="erreur-champ"><?= htmlspecialchars($erreursSuppression['mot_de_passe_suppression'] ?? '') ?></div>
                </div>
                <button type="submit" class="btn btn-danger">Supprimer mon compte</button>
              <?php endif; ?>
            </form>
          </div>

        </div>
        </div>

        <div class="tab-pane fade <?= $ongletSecurite ? 'show active' : '' ?>" id="onglet-securite" role="tabpanel" aria-labelledby="onglet-securite-tab" tabindex="0">
          <div class="row gy-4">
            <div class="col-lg-8">
              <div class="formulaire-vivora h-100">
                <h3 class="mb-3"><i class="bi bi-clock-history" aria-hidden="true"></i> Mes 10 dernières connexions</h3>
                <?php if (empty($historique)): ?>
                  <p>Aucune connexion enregistrée.</p>
                <?php else: ?>
                  <div class="table-responsive">
                    <table class="table table-sm align-middle tableau-vivora mb-0">
                      <thead><tr><th scope="col">Date</th><th scope="col">Navigateur</th><th scope="col">Adresse IP</th></tr></thead>
                      <tbody>
                        <?php foreach ($historique as $i => $h): ?>
                          <tr>
                            <td><?= htmlspecialchars(date('d/m/Y à H:i', strtotime($h['date_connexion']))) ?><?= $i === 0 ? ' <span class="badge text-bg-success">Actuelle</span>' : '' ?></td>
                            <td><?= htmlspecialchars($h['navigateur']) ?></td>
                            <td><?= htmlspecialchars($h['ip']) ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
                  <p class="small mt-2 mb-0">Une connexion que vous ne reconnaissez pas ? Changez votre mot de passe tout de suite.</p>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-lg-4">
              <form method="post" action="mon-profil.php" class="formulaire-vivora zone-danger h-100" novalidate>
                <?= champJeton() ?>
                <input type="hidden" name="action" value="deconnecter_appareils">
                <h3 class="mb-3"><i class="bi bi-laptop" aria-hidden="true"></i> Appareils mémorisés</h3>
                <p><strong><?= $appareils ?></strong> appareil(s) avec « Se souvenir de moi » actif.</p>
                <p class="small">Ce bouton déconnecte tous vos autres appareils (ordinateur d'un ami, téléphone perdu...). Cet appareil reste connecté.</p>
                <button type="submit" class="btn btn-danger"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Déconnecter mes autres appareils</button>
              </form>
            </div>
          </div>
        </div>
        </div>
      </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
