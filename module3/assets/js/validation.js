
(function () {
  'use strict';

  var RULES = {
    required: function (v) { return v.trim() !== '' || 'Ce champ est obligatoire.'; },
    min: function (v, n) { return v.trim() === '' || v.trim().length >= +n || 'Minimum ' + n + ' caractères.'; },
    max: function (v, n) { return v.trim().length <= +n || 'Maximum ' + n + ' caractères.'; },
    name: function (v) { return v.trim() === '' || /^[A-Za-zÀ-ÿ][A-Za-zÀ-ÿ\s'\-]*$/.test(v.trim()) || 'Uniquement des lettres.'; },
    email: function (v) { return v.trim() === '' || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) || 'Adresse e-mail invalide.'; },
    phone: function (v) { return v.trim() === '' || /^[2-579]\d{7}$/.test(v.trim()) || 'Numéro à 8 chiffres requis (ex. 98123456).'; },
    number: function (v) { return v.trim() === '' || !isNaN(parseFloat(v)) && isFinite(v) || 'Veuillez saisir un nombre.'; },
    minval: function (v, n) { return v.trim() === '' || parseFloat(v) >= +n || 'La valeur doit être ≥ ' + n + '.'; },
    maxval: function (v, n) { return v.trim() === '' || parseFloat(v) <= +n || 'La valeur doit être ≤ ' + n + '.'; },
    date_future: function (v) {
      if (v === '') return true;
      var today = new Date(); today.setHours(0, 0, 0, 0);
      return new Date(v + 'T00:00:00') >= today || 'La date ne peut pas être dans le passé.';
    },
    notsunday: function (v) {
      return v === '' || new Date(v + 'T00:00:00').getDay() !== 0 || 'Les cabinets sont fermés le dimanche.';
    }
  };

  function feedbackOf(field) {
    var next = field.nextElementSibling;
    while (next && !next.classList.contains('invalid-feedback')) { next = next.nextElementSibling; }
    if (!next) {
      next = document.createElement('div');
      next.className = 'invalid-feedback';
      field.parentNode.insertBefore(next, field.nextSibling);
    }
    return next;
  }

  function validateField(field) {
    var rules = (field.getAttribute('data-rules') || '').split('|').filter(Boolean);
    var value = field.type === 'checkbox' ? (field.checked ? '1' : '') : field.value;
    var message = '';
    for (var i = 0; i < rules.length; i++) {
      var parts = rules[i].split(':');
      var fn = RULES[parts[0]];
      if (!fn) continue;
      var res = fn(value, parts[1]);
      if (res !== true) { message = res; break; }
    }
    feedbackOf(field).textContent = message;
    field.classList.toggle('is-invalid', message !== '');
    return message === '';
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var fields = form.querySelectorAll('[data-rules]');
    fields.forEach(function (f) {
      f.addEventListener('blur', function () { validateField(f); });
      f.addEventListener('input', function () { if (f.classList.contains('is-invalid')) validateField(f); });
      f.addEventListener('change', function () { validateField(f); });
    });
    form.addEventListener('submit', function (e) {
      var ok = true, first = null;
      fields.forEach(function (f) {
        if (!validateField(f)) { ok = false; first = first || f; }
      });
      if (!ok) { e.preventDefault(); first.focus(); }
    });
  });
})();
