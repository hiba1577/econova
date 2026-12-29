// Reçu de don : QR code (bibliothèque qrcodejs) et bouton d'impression
document.addEventListener('DOMContentLoaded', function () {
  var zone = document.getElementById('qrcode-recu');
  if (zone) {
    var adresse = window.location.origin + window.location.pathname + '?id=' + encodeURIComponent(zone.dataset.id);
    if (typeof QRCode === 'function') {
      new QRCode(zone, { text: adresse, width: 140, height: 140, correctLevel: QRCode.CorrectLevel.M });
      zone.title = '';
    } else {
      zone.textContent = 'QR code indisponible (pas de connexion Internet). Adresse du reçu : ' + adresse;
    }
  }

  var bouton = document.querySelector('[data-imprimer]');
  if (bouton) {
    bouton.addEventListener('click', function () {
      window.print();
    });
  }
});
