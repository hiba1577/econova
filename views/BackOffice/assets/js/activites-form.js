/* Règles supplémentaires du formulaire d'activité (en plus de validation.js).
   Elles reprennent exactement les règles métier vérifiées côté PHP. */
(function () {
  var HEURE_MIN = '07:00';
  var HEURE_MAX = '21:00';

  function verifierHeure(champ) {
    var message = '';
    if (champ.value === '') {
      message = 'Veuillez indiquer l\'heure de début.';
    } else if (champ.value < HEURE_MIN || champ.value > HEURE_MAX) {
      message = 'Une activité commence entre ' + HEURE_MIN + ' et ' + HEURE_MAX + '.';
    }
    afficherErreur(champ, message);
    return message === '';
  }

  function verifierAdaptations(form) {
    var cases = form.querySelectorAll('input[name^="adapte_"]');
    if (cases.length === 0) {
      return true;
    }
    var coche = form.querySelector('input[name^="adapte_"]:checked');
    var zone = document.getElementById('erreur-adaptations');
    if (zone) {
      zone.textContent = coche ? '' : 'Cochez au moins une adaptation : l\'activité doit être adaptée à un besoin.';
    }
    return coche !== null;
  }

  function majFinPrevue(form) {
    var heure = form.querySelector('#heure');
    var duree = form.querySelector('#duree_minutes');
    var zone = document.getElementById('fin-prevue');
    if (!heure || !duree || !zone) {
      return;
    }
    var m = /^(\d{2}):(\d{2})$/.exec(heure.value);
    var d = parseInt(duree.value, 10);
    if (!m || isNaN(d)) {
      zone.textContent = '';
      return;
    }
    var total = parseInt(m[1], 10) * 60 + parseInt(m[2], 10) + d;
    var h = String(Math.floor(total / 60) % 24).padStart(2, '0');
    var min = String(total % 60).padStart(2, '0');
    zone.textContent = 'Fin prévue : ' + h + ':' + min;
  }

  // Phase de capture : s'exécute avant la validation générale
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('form[data-form-activite]')) {
      return;
    }
    var heureOk = verifierHeure(form.querySelector('#heure'));
    var adaptOk = verifierAdaptations(form);
    if (!heureOk || !adaptOk) {
      e.preventDefault();
    }
  }, true);

  document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('form[data-form-activite]');
    if (!form) {
      return;
    }
    var heure = form.querySelector('#heure');
    var duree = form.querySelector('#duree_minutes');
    heure.addEventListener('blur', function () { verifierHeure(heure); });
    form.querySelectorAll('input[name^="adapte_"]').forEach(function (c) {
      c.addEventListener('change', function () { verifierAdaptations(form); });
    });
    heure.addEventListener('input', function () { majFinPrevue(form); });
    duree.addEventListener('input', function () { majFinPrevue(form); });
    majFinPrevue(form);
  });
})();
