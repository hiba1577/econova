// Photo de profil : aperçu avant l'envoi et contrôle de l'extension et de la taille
var EXTENSIONS_PHOTO = ['jpg', 'jpeg', 'png', 'webp'];

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('input[type="file"][data-apercu]').forEach(function (champ) {
    var zone = document.getElementById(champ.dataset.apercu);
    var original = zone.innerHTML;

    champ.addEventListener('change', function () {
      var fichier = champ.files[0];
      zone.innerHTML = original;
      if (!fichier) {
        return;
      }
      var extension = fichier.name.split('.').pop().toLowerCase();
      if (EXTENSIONS_PHOTO.indexOf(extension) === -1 || fichier.size > 2 * 1024 * 1024) {
        return;
      }
      var image = document.createElement('img');
      image.className = 'avatar avatar-grand';
      image.alt = 'Aperçu de la nouvelle photo';
      image.src = URL.createObjectURL(fichier);
      zone.innerHTML = '';
      zone.appendChild(image);
    });

    // Pas d'envoi sans fichier choisi
    champ.form.addEventListener('submit', function (e) {
      if (champ.files.length === 0) {
        e.preventDefault();
        afficherErreur(champ, 'Veuillez choisir une image.');
        champ.focus();
      }
    });
  });
});
