// Lecture vocale avec speechSynthesis (fr-FR), sans bibliothèque
function texteDesZones(ids) {
  var morceaux = [];
  ids.split(' ').forEach(function (id) {
    var zone = document.getElementById(id);
    if (!zone) {
      return;
    }
    var copie = zone.cloneNode(true);
    copie.querySelectorAll('.lecture-vocale, script, style, [aria-hidden="true"], .visually-hidden-lecture').forEach(function (e) {
      e.remove();
    });
    copie.querySelectorAll('h1, h2, h3, h4, h5, p, li, dt, dd, td, th, a, span, div').forEach(function (e) {
      e.append(' ');
    });
    morceaux.push(copie.textContent);
  });
  return morceaux.join('. ').replace(/\s+/g, ' ').trim();
}

function decouperPhrases(texte) {
  var phrases = [];
  texte.split(/(?<=[.!?:])\s+/).forEach(function (phrase) {
    // Une phrase trop longue est coupée au dernier espace avant 200 caractères
    while (phrase.length > 200) {
      var coupure = phrase.lastIndexOf(' ', 200);
      if (coupure <= 0) {
        coupure = 200;
      }
      phrases.push(phrase.slice(0, coupure));
      phrase = phrase.slice(coupure).trim();
    }
    phrases.push(phrase);
  });
  var blocs = [];
  var courant = '';
  phrases.forEach(function (phrase) {
    if ((courant + ' ' + phrase).length > 200 && courant !== '') {
      blocs.push(courant);
      courant = '';
    }
    courant += (courant === '' ? '' : ' ') + phrase;
  });
  if (courant.trim() !== '') {
    blocs.push(courant);
  }
  return blocs;
}

function voixFrancaise() {
  var voix = window.speechSynthesis.getVoices();
  for (var i = 0; i < voix.length; i++) {
    if (voix[i].lang === 'fr-FR') {
      return voix[i];
    }
  }
  for (var j = 0; j < voix.length; j++) {
    if (voix[j].lang.indexOf('fr') === 0) {
      return voix[j];
    }
  }
  return null;
}

document.addEventListener('DOMContentLoaded', function () {
  var blocs = document.querySelectorAll('.lecture-vocale');
  if (blocs.length === 0) {
    return;
  }

  if (!('speechSynthesis' in window)) {
    blocs.forEach(function (bloc) {
      bloc.querySelectorAll('button').forEach(function (b) {
        b.disabled = true;
      });
      bloc.querySelector('[data-vocal-statut]').textContent = 'La lecture vocale n\'est pas disponible dans ce navigateur.';
    });
    return;
  }

  var synthese = window.speechSynthesis;
  synthese.getVoices();

  blocs.forEach(function (bloc) {
    var statut = bloc.querySelector('[data-vocal-statut]');
    var boutons = {
      ecouter: bloc.querySelector('[data-vocal="ecouter"]'),
      pause: bloc.querySelector('[data-vocal="pause"]'),
      reprendre: bloc.querySelector('[data-vocal="reprendre"]'),
      stop: bloc.querySelector('[data-vocal="stop"]')
    };

    function etat(nouvel) {
      bloc.dataset.etat = nouvel;
      boutons.ecouter.disabled = nouvel !== 'arret';
      boutons.pause.disabled = nouvel !== 'lecture';
      boutons.reprendre.disabled = nouvel !== 'pause';
      boutons.stop.disabled = nouvel === 'arret';
      var messages = { arret: '', lecture: 'Lecture en cours...', pause: 'Lecture en pause.' };
      statut.textContent = messages[nouvel];
    }

    boutons.ecouter.addEventListener('click', function () {
      synthese.cancel();
      document.querySelectorAll('.lecture-vocale').forEach(function (autre) {
        if (autre !== bloc && autre.dataset.etat !== 'arret') {
          autre.querySelector('[data-vocal="stop"]').click();
        }
      });
      var phrases = decouperPhrases(texteDesZones(bloc.dataset.cible));
      if (phrases.length === 0) {
        statut.textContent = 'Il n\'y a rien à lire.';
        return;
      }
      var voix = voixFrancaise();
      var lente = document.documentElement.classList.contains('lecture-facile');
      phrases.forEach(function (phrase, i) {
        var enonce = new SpeechSynthesisUtterance(phrase);
        enonce.lang = 'fr-FR';
        if (voix) {
          enonce.voice = voix;
        }
        enonce.rate = lente ? 0.8 : 1;
        if (i === phrases.length - 1) {
          enonce.onend = function () {
            if (bloc.dataset.etat !== 'arret') {
              etat('arret');
              statut.textContent = 'Lecture terminée.';
            }
          };
        }
        enonce.onerror = function (e) {
          if (e.error !== 'interrupted' && e.error !== 'canceled') {
            etat('arret');
            statut.textContent = 'La lecture a échoué.';
          }
        };
        synthese.speak(enonce);
      });
      etat('lecture');
    });

    boutons.pause.addEventListener('click', function () {
      synthese.pause();
      etat('pause');
      boutons.reprendre.focus();
    });

    boutons.reprendre.addEventListener('click', function () {
      synthese.resume();
      etat('lecture');
      boutons.pause.focus();
    });

    boutons.stop.addEventListener('click', function () {
      etat('arret');
      synthese.cancel();
      boutons.ecouter.focus();
    });

    etat('arret');
  });

  window.addEventListener('beforeunload', function () {
    synthese.cancel();
  });
});
