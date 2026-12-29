
(function () {
  'use strict';
  var form = document.querySelector('form[data-slots-url]');
  if (!form) return;

  var pro = form.querySelector('[name=professionnel_id]');
  var date = form.querySelector('[name=date_rdv]');
  var heure = form.querySelector('[name=heure_rdv]');
  var info = document.getElementById('slots-info');
  var exclude = form.getAttribute('data-exclude-id') || '0';
  var selected = heure.getAttribute('data-selected') || heure.value;

  function setInfo(text) { if (info) info.textContent = text; }

  function charger() {
    if (!pro.value || !date.value) { return; }
    var url = form.getAttribute('data-slots-url') +
      '&pro=' + encodeURIComponent(pro.value) + '&date=' + encodeURIComponent(date.value) +
      '&exclude=' + encodeURIComponent(exclude);
    setInfo('Chargement des disponibilités…');
    fetch(url, { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        heure.innerHTML = '<option value="">— Choisir —</option>';
        if (!data.ok || data.ferme) { setInfo(data.message || ''); return; }
        var libres = 0;
        data.slots.forEach(function (s) {
          var o = document.createElement('option');
          o.value = s.h;
          o.textContent = s.h + (s.libre ? '' : '  (indisponible)');
          o.disabled = !s.libre;
          if (s.libre) libres++;
          if (s.h === selected && s.libre) o.selected = true;
          heure.appendChild(o);
        });
        setInfo(libres + ' créneau(x) disponible(s) ce jour-là.');
      })
      .catch(function () { setInfo('Impossible de charger les disponibilités.'); });
  }

  [pro, date].forEach(function (el) { if (el) el.addEventListener('change', function () { selected = ''; charger(); }); });
  charger();
})();
