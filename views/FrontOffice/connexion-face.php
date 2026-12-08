<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../lib/FaceService.php';

$face = new FaceService();
if (!$face->estActif()) {
    $_SESSION['erreur'] = 'Face ID n\'est pas disponible.';
    header('Location: connexion.php');
    exit;
}

$titre = 'Connexion Face ID';
$sousTitre = 'E-mail et reconnaissance faciale';
$pageActive = 'connexion';
include __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container"><div class="row justify-content-center"><div class="col-lg-5">
<form id="face-login-form" method="post" action="face-connexion.php" class="formulaire-vivora">
<?= champJeton() ?>
<div id="face-login-message" class="alert alert-danger d-none"></div>
<div class="mb-3">
<label for="email" class="form-label">E-mail</label>
<input type="email" id="email" name="email" class="form-control" required>
</div>
<div class="alert alert-info">Une photo ou une vidéo peut tromper cette reconnaissance. Les comptes administrateurs doivent utiliser leur mot de passe.</div>
<video id="face-login-video" width="100%" autoplay muted playsinline></video>
<canvas id="face-login-canvas" width="640" height="480" hidden></canvas>
<input type="hidden" name="image" id="face-login-image">
<button type="button" id="face-login-capture" class="btn btn-vivora w-100">Capturer et se connecter</button>
</form>
</div></div></div></section>
<script>
const loginVideo=document.getElementById('face-login-video'), loginCanvas=document.getElementById('face-login-canvas');
navigator.mediaDevices && navigator.mediaDevices.getUserMedia({video:true}).then(s=>loginVideo.srcObject=s);
document.getElementById('face-login-capture').addEventListener('click',()=>{
 loginCanvas.getContext('2d').drawImage(loginVideo,0,0,640,480);
 document.getElementById('face-login-image').value=loginCanvas.toDataURL('image/jpeg',0.8);
 document.getElementById('face-login-form').submit();
});
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
