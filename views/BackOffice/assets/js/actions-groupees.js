// Actions groupées : cases à cocher, « tout cocher », compteur et confirmation avant l'envoi
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('actions-groupees');
  if (!form) {
    return;
  }
  var toutCocher = document.getElementById('tout-cocher');
  var compteur = document.getElementById('nombre-selection');
  var erreur = document.getElementById('erreur-selection');

  function cases() {
    return document.querySelectorAll('.case-utilisateur');
  }

  function cochees() {
    return document.querySelectorAll('.case-utilisateur:checked');
  }

  function maj() {
    var n = cochees().length;
    compteur.textContent = n + (n > 1 ? ' utilisateurs sélectionnés' : ' utilisateur sélectionné');
    toutCocher.checked = n > 0 && n === cases().length;
    toutCocher.indeterminate = n > 0 && n < cases().length;
    if (n > 0) {
      erreur.textContent = '';
    }
  }

  toutCocher.addEventListener('change', function () {
    cases().forEach(function (c) {
      c.checked = toutCocher.checked;
    });
    maj();
  });

  document.addEventListener('change', function (e) {
    if (e.target.classList && e.target.classList.contains('case-utilisateur')) {
      maj();
    }
  });

  // La recherche en direct remplace les lignes : la sélection repart à zéro
  document.addEventListener('utilisateurs-maj', function (e) {
    form.querySelector('[name="retour"]').value = e.detail.filtres;
    maj();
  });

  // Au moins une case cochée, et une confirmation avant de supprimer
  form.addEventListener('submit', function (e) {
    var action = form.querySelector('[name="action"]').value;
    var n = cochees().length;
    if (n === 0) {
      e.preventDefault();
      erreur.textContent = 'Cochez au moins un utilisateur.';
      return;
    }
    if (action === 'supprimer' && !confirm('Supprimer définitivement ' + n + ' utilisateur(s) ? Cette action est irréversible.')) {
      e.preventDefault();
    }
  });

  maj();
});
