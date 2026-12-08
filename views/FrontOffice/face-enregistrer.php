<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/JournalController.php';
require_once __DIR__ . '/../../lib/FaceService.php';

exigerConnexion();
$face = new FaceService();
if (!$face->estActif()) {
    $_SESSION['erreur'] = 'Face ID n\'est pas disponible.';
    header('Location: mon-profil.php');
    exit;
}

$utilisateurController = new UtilisateurController();
$utilisateur = $utilisateurController->getUtilisateurById($_SESSION['user']['id']);
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    if (empty($_POST['consentement'])) {
        $erreur = 'Votre consentement est obligatoire.';
    } elseif (!password_verify($_POST['mot_de_passe'] ?? '', $utilisateur['mot_de_passe'])) {
        $erreur = 'Le mot de passe actuel est incorrect.';
    } else {
        try {
            $face->creerFaceSetSiAbsent();
            $token = $face->detecter($_POST['image'] ?? '');
            if (!empty($utilisateur['face_token'])) {
                $face->supprimerDuFaceSet($utilisateur['face_token']);
            }
            $face->ajouterAuFaceSet($token);
            if ($utilisateurController->mettreAJourFace($utilisateur['id'], $token)) {
                (new JournalController())->ajouter('face_enregistrement', $utilisateur['id'], 'Face ID enregistré');
                $_SESSION['message'] = 'Votre visage a été enregistré.';
                header('Location: mon-profil.php');
                exit;
            }
            $erreur = 'L\'enregistrement du visage a échoué.';
        } catch (Exception $e) {
            $message = $e->getMessage();
            if (stripos($message, 'Aucun visage') !== false) {
                $erreur = 'Aucun visage détecté';
            } elseif (stripos($message, 'Plusieurs') !== false) {
                $erreur = 'Plusieurs visages détectés';
            } elseif (stripos($message, 'concurrency') !== false) {
                $erreur = 'Face++ est momentanément occupé. Veuillez réessayer.';
            } else {
                $erreur = 'Visage trop flou ou trop sombre.';
            }
        }
    }
}

$titre = 'Enregistrer Face ID';
$sousTitre = 'Consentement et reconnexion faciale';
$pageActive = 'profil';
include __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container"><div class="row justify-content-center"><div class="col-lg-7">
<form method="post" action="face-enregistrer.php" class="formulaire-vivora" novalidate>
<?= champJeton() ?>
<?php if ($erreur): ?><div class="alert alert-danger"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>
<div class="alert alert-info">Une photo ou une vidéo peut tromper une reconnaissance faciale de base. Face++ ne fournit pas ici de détection de vivacité automatique.</div>
<label for="mot_de_passe" class="form-label">Mot de passe actuel</label>
<input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control mb-3" autocomplete="current-password">
<div class="form-check mb-3">
  <input class="form-check-input" type="checkbox" id="consentement" name="consentement" value="1">
  <label class="form-check-label" for="consentement">J'accepte l'utilisation de mon visage pour me connecter ; je peux le supprimer à tout moment.</label>
</div>
<p>Finalité : connexion. Fournisseur : Face++. Aucune photo n'est conservée sur le disque ou en base ; seul un identifiant technique Face++ est enregistré.</p>
<video id="face-video" width="100%" autoplay muted playsinline></video>
<canvas id="face-canvas" width="640" height="480" hidden></canvas>
<input type="hidden" id="face-image" name="image">
<button type="button" id="face-capturer" class="btn btn-outline-vivora">Capturer</button>
<button type="submit" class="btn btn-vivora" disabled id="face-envoyer">Enregistrer</button>
</form>
</div></div></div></section>
<script>
const video=document.getElementById('face-video'), canvas=document.getElementById('face-canvas'), image=document.getElementById('face-image');
navigator.mediaDevices && navigator.mediaDevices.getUserMedia({video:true})
  .then(stream=>video.srcObject=stream).catch(()=>document.querySelector('.formulaire-vivora').insertAdjacentHTML('afterbegin','<div class="alert alert-danger">Caméra indisponible.</div>'));
document.getElementById('face-capturer').addEventListener('click',()=>{
  canvas.getContext('2d').drawImage(video,0,0,640,480);
  image.value=canvas.toDataURL('image/jpeg',0.8);
  document.getElementById('face-envoyer').disabled=false;
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
