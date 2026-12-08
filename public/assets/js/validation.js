/**
 * VIVORA – Validation JavaScript des formulaires (Module Lieux & Événements)
 *
 * S'applique à tous les <form novalidate> de la page :
 *   - formulaire Lieu (back office)
 *   - formulaire Événement (back office)
 *   - formulaire d'inscription à un événement (front office)
 *
 * Complète la validation HTML5 par des règles de cohérence :
 *   espaces seuls refusés, longueurs, date non passée, heure, capacité entière,
 *   email, téléphone, noms (lettres uniquement), image (type et taille).
 * La validation PHP côté serveur reste la référence (le JS peut être contourné).
 */
(function () {
  'use strict';

  var REGEX_NOM   = /^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ\s'’-]*$/;
  var REGEX_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  var REGEX_TEL   = /^\+?[0-9 ()-]{8,20}$/;

  /** Date du jour au format AAAA-MM-JJ (heure locale du navigateur). */
  function aujourdhui() {
    var d = new Date();
    var m = String(d.getMonth() + 1).padStart(2, '0');
    var j = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + m + '-' + j;
  }

  /**
   * Retourne un message d'erreur pour un champ, ou '' s'il est valide.
   * @param {HTMLElement} champ
   * @param {HTMLFormElement} form
   */
  function verifier(champ, form) {
    var nom = champ.name;
    var type = champ.type;
    var valeur = (type === 'checkbox' || type === 'file') ? '' : champ.value.trim();
    var estInscription = !!form.querySelector('[name="prenom"]');

    // Champs obligatoires (les espaces seuls ne comptent pas)
    if (champ.required && type === 'checkbox' && !champ.checked) {
      return 'Ce champ est obligatoire.';
    }
    if (champ.required && type !== 'checkbox' && type !== 'file' && valeur === '') {
      return 'Ce champ est obligatoire.';
    }

    switch (nom) {
      case 'nom':
        if (estInscription) {
          if (valeur.length < 2 || valeur.length > 100 || !REGEX_NOM.test(valeur)) {
            return 'Le nom doit contenir 2 à 100 lettres (pas de chiffres).';
          }
        } else if (valeur.length < 2 || valeur.length > 150) {
          return 'Le nom du lieu doit contenir entre 2 et 150 caractères.';
        }
        break;

      case 'prenom':
        if (valeur.length < 2 || valeur.length > 100 || !REGEX_NOM.test(valeur)) {
          return 'Le prénom doit contenir 2 à 100 lettres (pas de chiffres).';
        }
        break;

      case 'email':
        if (!REGEX_EMAIL.test(valeur) || valeur.length > 150) {
          return 'Veuillez saisir une adresse email valide (ex. : nom@exemple.com).';
        }
        break;

      case 'telephone':
        if (valeur !== '' && !REGEX_TEL.test(valeur)) {
          return 'Numéro invalide : 8 à 20 chiffres, ex. : +216 22 111 222.';
        }
        break;

      case 'adresse':
        if (valeur.length < 5 || valeur.length > 255) {
          return 'L\'adresse doit contenir entre 5 et 255 caractères.';
        }
        break;

      case 'titre':
        if (valeur.length < 3 || valeur.length > 200) {
          return 'Le titre doit contenir entre 3 et 200 caractères.';
        }
        break;

      case 'description':
        if (valeur.length > 3000) {
          return 'La description est trop longue (3000 caractères maximum).';
        }
        break;

      case 'besoin_accessibilite':
        if (valeur.length > 500) {
          return 'Maximum 500 caractères.';
        }
        break;

      case 'date_evenement':
        if (!/^\d{4}-\d{2}-\d{2}$/.test(valeur)) {
          return 'La date est obligatoire.';
        }
        // Règle métier : pas de date dans le passé (sauf date d'origine en modification,
        // repérée par l'absence d'attribut min sur le champ)
        if (champ.getAttribute('min') && valeur < aujourdhui()) {
          return 'La date de l\'événement ne peut pas être dans le passé.';
        }
        break;

      case 'heure':
        if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(valeur)) {
          return 'L\'heure est invalide (format HH:MM).';
        }
        break;

      case 'nb_places':
        if (!/^\d+$/.test(valeur) || parseInt(valeur, 10) < 1 || parseInt(valeur, 10) > 10000) {
          return 'La capacité doit être un entier entre 1 et 10 000.';
        }
        break;

      case 'lieu_id':
        if (valeur === '' || valeur === '0') {
          return 'Veuillez choisir un lieu.';
        }
        break;

      case 'image':
        if (champ.files && champ.files.length > 0) {
          var f = champ.files[0];
          if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1) {
            return 'Format non autorisé (JPEG, PNG ou WebP).';
          }
          if (f.size > 2 * 1024 * 1024) {
            return 'L\'image est trop lourde (2 Mo maximum).';
          }
        }
        break;
    }
    return '';
  }

  /** Applique le résultat : message natif + texte du bloc .invalid-feedback voisin. */
  function appliquer(champ, form) {
    var message = verifier(champ, form);
    champ.setCustomValidity(message);

    var parent = champ.closest('.mb-3, .col-md-4, .col-md-6, .form-check') || champ.parentNode;
    var feedback = parent ? parent.querySelector('.invalid-feedback') : null;
    if (feedback && !feedback.hasAttribute('data-serveur')) {
      if (!feedback.hasAttribute('data-defaut')) {
        feedback.setAttribute('data-defaut', feedback.textContent);
      }
      feedback.textContent = message || feedback.getAttribute('data-defaut');
    }
    return message === '';
  }

  document.querySelectorAll('form[novalidate]').forEach(function (form) {
    var champs = form.querySelectorAll('input:not([type=hidden]), select, textarea');

    // Validation en direct (quand l'utilisateur quitte ou modifie un champ)
    champs.forEach(function (champ) {
      var evt = (champ.type === 'checkbox' || champ.type === 'file' || champ.tagName === 'SELECT')
        ? 'change' : 'input';
      champ.addEventListener(evt, function () { appliquer(champ, form); });
      champ.addEventListener('blur', function () { appliquer(champ, form); });
    });

    // Validation à l'envoi
    form.addEventListener('submit', function (event) {
      var premiereErreur = null;
      champs.forEach(function (champ) {
        if (!appliquer(champ, form) && !premiereErreur) {
          premiereErreur = champ;
        }
      });

      if (premiereErreur || !form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
        if (premiereErreur) { premiereErreur.focus(); }
      } else {
        // Nettoie les espaces superflus avant l'envoi
        champs.forEach(function (c) {
          if (c.type === 'text' || c.tagName === 'TEXTAREA') { c.value = c.value.trim(); }
        });
      }
      form.classList.add('was-validated');
    }, false);
  });
})();
