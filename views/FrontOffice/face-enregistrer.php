<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/UtilisateurController.php';
require_once __DIR__ . '/../../controllers/JournalController.php';
require_once __DIR__ . '/../../lib/FaceService.php';

exigerConnexion();
$utilisateurController = new UtilisateurController();
$utilisateur = $utilisateurController->getUtilisateurById($_SESSION['user']['id']);
$face = new FaceService();
$disponible = $face->estActif() && FaceService::modelesDisponibles();

if (!$utilisateur || $utilisateur['role'] === 'admin') {
    $_SESSION['erreur'] = 'Face ID est réservé aux comptes utilisateurs.';
    header('Location: mon-profil.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $repondre = static function ($ok, $message, $code = 200) {
        http_response_code($code);
        echo json_encode(['ok' => $ok, 'message' => $message]);
        exit;
    };
    if (!verifierJeton($_POST['jeton'] ?? '')) {
        $repondre(false, 'Requête refusée. Actualisez la page puis réessayez.', 403);
    }
    if (!$disponible) {
        $repondre(false, 'Face ID ou ses modèles locaux ne sont pas disponibles.', 503);
    }
    if (empty($_POST['consentement'])) {
        $repondre(false, 'Votre consentement est obligatoire.');
    }
    if (!password_verify($_POST['mot_de_passe'] ?? '', $utilisateur['mot_de_passe'])) {
        $repondre(false, 'Le mot de passe actuel est incorrect.');
    }
    $descripteurs = json_decode((string) ($_POST['descripteurs'] ?? ''), true);
    if (!$face->enregistrer($utilisateur['id'], $descripteurs)) {
        $repondre(false, 'Les empreintes reçues sont invalides ou n’ont pas pu être enregistrées.', 422);
    }
    (new JournalController())->ajouter('face_enregistrement', $utilisateur['id'], 'Face ID local enregistré');
    $_SESSION['message'] = 'Votre visage a été enregistré.';
    $repondre(true, 'Votre visage a été enregistré.');
}

if (!$disponible) {
    $_SESSION['erreur'] = 'Face ID est désactivé ou les modèles locaux sont introuvables.';
    header('Location: mon-profil.php');
    exit;
}

$titre = 'Enregistrer Face ID';
$sousTitre = 'Enregistrement local avec consentement et clignement des yeux';
$pageActive = 'profil';
include __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="container"><div class="row justify-content-center"><div class="col-lg-7">
<form id="face-enroll-form" class="formulaire-vivora" novalidate>
<?= champJeton() ?>
<div id="face-message" class="alert alert-info" role="status">Votre vidéo reste sur cet appareil. Trois empreintes faciales seront calculées localement.</div>
<label for="mot_de_passe" class="form-label">Mot de passe actuel</label>
<input type="password" id="mot_de_passe" name="mot_de_passe" class="form-control mb-3" autocomplete="current-password" required>
<div class="form-check mb-3">
  <input class="form-check-input" type="checkbox" id="consentement" name="consentement" value="1" required>
  <label class="form-check-label" for="consentement">J’accepte l’utilisation locale de mes empreintes faciales pour me connecter. Je peux les supprimer à tout moment.</label>
</div>
<video id="face-video" class="w-100" autoplay muted playsinline></video>
<button type="button" id="face-retry" class="btn btn-vivora mt-3">Démarrer et cligner des yeux</button>
</form>
</div></div></div></section>
<script src="assets/face/face-api.min.js"></script>
<script>
(() => {
  const video = document.getElementById('face-video');
  const status = document.getElementById('face-message');
  const button = document.getElementById('face-retry');
  const form = document.getElementById('face-enroll-form');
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
      show('Caméra prête. Appuyez sur « Réessayer », puis clignez des yeux.');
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
      const results = await faceapi.detectAllFaces(video, options()).withFaceLandmarks();
      if (results.length > 1) throw new Error('Plusieurs visages détectés. Gardez une seule personne dans le cadre.');
      if (results.length === 1) {
        visageVu = true;
        const landmarks = results[0].landmarks;
        const ouverture = (ear(landmarks.getLeftEye()) + ear(landmarks.getRightEye())) / 2;
        if (ouverture < 0.2) closed = true;
        if (closed && ouverture >= 0.2) return;
      }
      await pause(160);
    }
    throw new Error(visageVu ? 'Clignement non détecté. Vérifiez l’éclairage et réessayez.' : 'Aucun visage détecté. Placez-vous face à la caméra.');
  }

  async function captureTroisEmpreintes() {
    const descripteurs = [];
    for (let i = 0; i < 3; i++) {
      if (i > 0) await pause(1000);
      const tous = await faceapi.detectAllFaces(video, options());
      if (tous.length === 0) throw new Error('Aucun visage détecté. Placez-vous face à la caméra.');
      if (tous.length > 1) throw new Error('Plusieurs visages détectés. Gardez une seule personne dans le cadre.');
      const resultat = await faceapi.detectSingleFace(video, options()).withFaceLandmarks().withFaceDescriptor();
      if (!resultat) throw new Error('Aucun visage détecté. Placez-vous face à la caméra.');
      descripteurs.push(Array.from(resultat.descriptor));
      show(`Capture locale ${i + 1} sur 3…`);
    }
    return descripteurs;
  }

  button.addEventListener('click', async () => {
    if (!form.reportValidity()) return;
    if (!pret) { await init(); if (!pret) return; }
    button.disabled = true;
    try {
      await waitForBlink();
      const descripteurs = await captureTroisEmpreintes();
      const data = new FormData(form);
      data.set('descripteurs', JSON.stringify(descripteurs));
      const response = await fetch('face-enregistrer.php', { method: 'POST', body: data, credentials: 'same-origin' });
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || 'Enregistrement impossible.');
      show(result.message);
      if (stream) stream.getTracks().forEach(track => track.stop());
      window.location.assign('mon-profil.php');
    } catch (error) {
      show(error.message || 'Échec de l’enregistrement. Réessayez.', true);
      button.textContent = 'Réessayer';
    } finally {
      button.disabled = false;
    }
  });

  init();
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
