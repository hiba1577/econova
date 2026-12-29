var CLE_ACCESSIBILITE = 'vivora-accessibilite';
var TAILLES = ['normal', 'grand', 'tres-grand'];
var NOMS_TAILLES = { 'normal': 'Normal', 'grand': 'Grand', 'tres-grand': 'Très grand' };
var OPTIONS = {
  contraste_fort: 'contraste-fort',
  lecture_facile: 'lecture-facile',
  police_dyslexie: 'police-dyslexie',
  surligner_liens: 'surligner-liens',
  grand_curseur: 'grand-curseur'
};

function estConnecteAccessibilite() {
  return document.documentElement.dataset.connecte === '1';
}

function preferencesParDefaut() {
  var p = { taille_texte: 'normal' };
  for (var cle in OPTIONS) {
    p[cle] = 0;
  }
  return p;
}

function lirePreferences() {
  var html = document.documentElement;
  var p = preferencesParDefaut();

  if (estConnecteAccessibilite()) {
    if (html.classList.contains('texte-grand')) {
      p.taille_texte = 'grand';
    }
    if (html.classList.contains('texte-tres-grand')) {
      p.taille_texte = 'tres-grand';
    }
    for (var option in OPTIONS) {
      p[option] = html.classList.contains(OPTIONS[option]) ? 1 : 0;
    }
    return p;
  }

  var enregistre = {};
  try {
    enregistre = JSON.parse(localStorage.getItem(CLE_ACCESSIBILITE)) || {};
  } catch (e) {
    enregistre = {};
  }
  if (TAILLES.indexOf(enregistre.taille_texte) !== -1) {
    p.taille_texte = enregistre.taille_texte;
  }
  for (var cle in OPTIONS) {
    p[cle] = enregistre[cle] === 1 ? 1 : 0;
  }
  return p;
}

function appliquerPreferences(p) {
  var html = document.documentElement;
  html.classList.toggle('texte-grand', p.taille_texte === 'grand');
  html.classList.toggle('texte-tres-grand', p.taille_texte === 'tres-grand');
  for (var cle in OPTIONS) {
    html.classList.toggle(OPTIONS[cle], p[cle] === 1);
  }
}

function enregistrerPreferences(p, zoneStatut) {
  if (!estConnecteAccessibilite()) {
    try {
      localStorage.setItem(CLE_ACCESSIBILITE, JSON.stringify(p));
      zoneStatut.textContent = 'Vos choix sont gardés sur cet appareil.';
    } catch (e) {
      zoneStatut.textContent = 'Impossible de garder vos choix sur cet appareil.';
    }
    return;
  }

  var donnees = new FormData();
  donnees.append('jeton', document.querySelector('meta[name="jeton"]').content);
  donnees.append('taille_texte', p.taille_texte);
  for (var cle in OPTIONS) {
    donnees.append(cle, String(p[cle]));
  }
  fetch('accessibilite-enregistrer.php', { method: 'POST', body: donnees, credentials: 'same-origin' })
    .then(function (reponse) {
      return reponse.json().then(function (json) {
        zoneStatut.textContent = json.message;
      });
    })
    .catch(function () {
      zoneStatut.textContent = 'Erreur : vos préférences n\'ont pas été enregistrées.';
    });
}

// Appliquer tout de suite les choix d'un visiteur, avant l'affichage de la page
appliquerPreferences(lirePreferences());

// Les éléments role="button" qui ne sont pas de vrais boutons s'activent aussi avec Entrée et Espace
document.addEventListener('keydown', function (e) {
  var cible = e.target;
  if ((e.key === 'Enter' || e.key === ' ') && cible.getAttribute && cible.getAttribute('role') === 'button' && cible.tagName !== 'BUTTON') {
    e.preventDefault();
    cible.click();
  }
});

document.addEventListener('DOMContentLoaded', function () {
  var menu = document.querySelector('.mobile-nav-toggle');
  if (menu) {
    menu.setAttribute('aria-expanded', 'false');
    menu.addEventListener('click', function () {
      menu.setAttribute('aria-expanded', document.body.classList.contains('mobile-nav-active') ? 'true' : 'false');
    });
  }

  var barre = document.getElementById('barre-accessibilite');
  if (!barre) {
    return;
  }
  var bouton = barre.querySelector('.bouton-accessibilite');
  var panneau = document.getElementById('panneau-accessibilite');
  var zoneTaille = barre.querySelector('[data-taille]');
  var zoneStatut = barre.querySelector('[data-statut]');
  var preferences = lirePreferences();

  function majPanneau() {
    zoneTaille.textContent = NOMS_TAILLES[preferences.taille_texte];
    var index = TAILLES.indexOf(preferences.taille_texte);
    barre.querySelector('[data-action="moins"]').disabled = index === 0;
    barre.querySelector('[data-action="plus"]').disabled = index === TAILLES.length - 1;
    barre.querySelectorAll('[data-option]').forEach(function (b) {
      b.setAttribute('aria-pressed', preferences[b.dataset.option] === 1 ? 'true' : 'false');
    });
  }

  function changer() {
    appliquerPreferences(preferences);
    majPanneau();
    enregistrerPreferences(preferences, zoneStatut);
  }

  function ouvrir(ouvert) {
    panneau.hidden = !ouvert;
    bouton.setAttribute('aria-expanded', ouvert ? 'true' : 'false');
    if (ouvert) {
      panneau.querySelector('button:not([disabled])').focus();
    }
  }

  bouton.addEventListener('click', function () {
    ouvrir(panneau.hidden);
  });

  barre.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panneau.hidden) {
      ouvrir(false);
      bouton.focus();
    }
  });

  barre.querySelector('[data-action="moins"]').addEventListener('click', function () {
    var index = TAILLES.indexOf(preferences.taille_texte);
    if (index > 0) {
      preferences.taille_texte = TAILLES[index - 1];
      changer();
    }
  });

  barre.querySelector('[data-action="plus"]').addEventListener('click', function () {
    var index = TAILLES.indexOf(preferences.taille_texte);
    if (index < TAILLES.length - 1) {
      preferences.taille_texte = TAILLES[index + 1];
      changer();
    }
  });

  barre.querySelectorAll('[data-option]').forEach(function (b) {
    b.addEventListener('click', function () {
      preferences[b.dataset.option] = preferences[b.dataset.option] === 1 ? 0 : 1;
      changer();
    });
  });

  barre.querySelector('[data-action="reinitialiser"]').addEventListener('click', function () {
    preferences = preferencesParDefaut();
    changer();
  });

  majPanneau();
});
