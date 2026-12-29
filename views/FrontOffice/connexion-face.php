<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../lib/FaceService.php';

$face = new FaceService();
$disponible = $face->estActif() && FaceService::modelesDisponibles();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'defi') {
    header('Content-Type: application/json; charset=utf-8');
    if (!$disponible || !verifierJeton($_POST['jeton'] ?? '')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Visage non reconnu ou Face ID non activé']);
        exit;
    }
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Adresse e-mail invalide.']);
        exit;
    }
    $defi = bin2hex(random_bytes(32));
    $_SESSION['face_defi'] = [
        'valeur' => $defi,
        'email' => hash('sha256', $email),
        'expire' => time() + 120
    ];
    echo json_encode(['ok' => true, 'defi' => $defi]);
    exit;
}

if (!$disponible) {
    $_SESSION['erreur'] = 'Face ID est désactivé ou les modèles locaux sont introuvables.';
    header('Location: connexion.php');
    exit;
}

$titre = 'Connexion Face ID';
$sousTitre = 'Reconnaissance faciale locale';
$pageActive = 'connexion';
include __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container"><div class="row justify-content-center"><div class="col-lg-5">
<form id="face-login-form" class="formulaire-vivora" novalidate>
<?= champJeton() ?>
<div id="face-login-message" class="alert alert-info" role="status">Le traitement facial s’effectue sur cet appareil. Aucune image n’est envoyée.</div>
<div class="mb-3">
<label for="email" class="form-label">E-mail</label>
<input type="email" id="email" name="email" class="form-control" autocomplete="email" required>
</div>
<video id="face-login-video" class="w-100" autoplay muted playsinline></video>
<button type="button" id="face-login-retry" class="btn btn-vivora w-100 mt-3">Cligner des yeux et se connecter</button>
</form>
</div></div></div></section>
<script src="assets/face/face-api.min.js"></script>
<script>
(() => {
  const video = document.getElementById('face-login-video');
  const form = document.getElementById('face-login-form');
  const button = document.getElementById('face-login-retry');
  const status = document.getElementById('face-login-message');
  const models = 'assets/face/models';
  let stream;
  let pret = false;
  const pause = ms => new Promise(resolve => setTimeout(resolve, ms));
  const show = (message, error = false) => {
    status.textContent = message;
    status.className = error ? 'alert alert-danger' : 'alert alert-info';
  };
  const distance = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);
  const ear = eye => (distance(eye[1], eye[5]) + distance(eye[2], eye[4])) / (2 * distance(eye[0], eye[3]));
  const options = () => new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 });
  async function init() {
    try {
      if (!window.faceapi) throw new Error('La bibliothèque locale face-api.js est introuvable.');
      await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(models),
        faceapi.nets.faceLandmark68Net.loadFromUri(models),
        faceapi.nets.faceRecognitionNet.loadFromUri(models)
      ]);
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) throw new Error('Caméra absente ou indisponible dans ce navigateur.');
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
      video.srcObject = stream;
      await video.play();
      pret = true;
      show('Caméra prête. Appuyez sur le bouton et clignez des yeux.');
    } catch (error) {
      show(error.name === 'NotAllowedError' ? 'Autorisez l’accès à la caméra pour continuer.' : (error.message || 'Modèles introuvables ou caméra indisponible.'), true);
      button.textContent = 'Réessayer';
    }
  }
  async function waitForBlink() {
    let closed = false;
    let visageVu = false;
    const deadline = Date.now() + 20000;
    show('Clignez des yeux pour vérifier votre présence.');
    while (Date.now() < deadline) {
      const faces = await faceapi.detectAllFaces(video, options()).withFaceLandmarks();
      if (faces.length > 1) throw new Error('Plusieurs visages détectés. Gardez une seule personne dans le cadre.');
      if (faces.length === 1) {
        visageVu = true;
        const lm = faces[0].landmarks;
        const opening = (ear(lm.getLeftEye()) + ear(lm.getRightEye())) / 2;
        if (opening < 0.2) closed = true;
        if (closed && opening >= 0.2) return;
      }
      await pause(160);
    }
    throw new Error(visageVu ? 'Clignement non détecté. Vérifiez l’éclairage et réessayez.' : 'Aucun visage détecté. Placez-vous face à la caméra.');
  }
  button.addEventListener('click', async () => {
    if (!form.reportValidity()) return;
    if (!pret) { await init(); if (!pret) return; }
    button.disabled = true;
    try {
      const base = new FormData(form);
      base.set('action', 'defi');
      const challengeResponse = await fetch('connexion-face.php', { method: 'POST', body: base, credentials: 'same-origin' });
      const challengeResult = await challengeResponse.json();
      if (!challengeResponse.ok || !challengeResult.ok) throw new Error(challengeResult.message || 'Visage non reconnu ou Face ID non activé');
      await waitForBlink();
      const all = await faceapi.detectAllFaces(video, options());
      if (all.length === 0) throw new Error('Aucun visage détecté. Placez-vous face à la caméra.');
      if (all.length > 1) throw new Error('Plusieurs visages détectés. Gardez une seule personne dans le cadre.');
      const face = await faceapi.detectSingleFace(video, options()).withFaceLandmarks().withFaceDescriptor();
      if (!face) throw new Error('Aucun visage détecté. Placez-vous face à la caméra.');
      const data = new FormData(form);
      data.set('defi', challengeResult.defi);
      data.set('descripteur', JSON.stringify(Array.from(face.descriptor)));
      const response = await fetch('face-connexion.php', { method: 'POST', body: data, credentials: 'same-origin' });
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || 'Visage non reconnu ou Face ID non activé');
      if (stream) stream.getTracks().forEach(track => track.stop());
      window.location.assign(result.redirect || 'index.php');
    } catch (error) {
      show(error.message || 'Échec. Appuyez sur « Réessayer ».', true);
      button.textContent = 'Réessayer';
    } finally {
      button.disabled = false;
    }
  });
  init();
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
