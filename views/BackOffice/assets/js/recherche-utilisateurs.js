// Recherche en direct : à chaque saisie, fetch() vers utilisateurs-recherche.php qui renvoie du JSON,
// puis le tableau et la pagination sont remplacés sans recharger la page
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('form-recherche');
  if (!form) {
    return;
  }
  var lignes = document.getElementById('lignes-utilisateurs');
  var pagination = document.getElementById('pagination-utilisateurs');
  var nombre = document.getElementById('nombre-utilisateurs');
  var minuterie = null;
  var controleur = null;

  function parametres(page) {
    var donnees = new URLSearchParams(new FormData(form));
    if (page > 1) {
      donnees.set('page', page);
    }
    return donnees;
  }

  function charger(page) {
    if (controleur) {
      controleur.abort();
    }
    controleur = new AbortController();
    lignes.setAttribute('aria-busy', 'true');
    fetch('utilisateurs-recherche.php?' + parametres(page).toString(), {
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin',
      signal: controleur.signal
    })
      .then(function (reponse) {
        if (!reponse.ok || reponse.headers.get('Content-Type').indexOf('application/json') === -1) {
          throw new Error('session');
        }
        return reponse.json();
      })
      .then(function (json) {
        // Le HTML vient du serveur, déjà échappé avec htmlspecialchars
        lignes.innerHTML = json.lignes;
        pagination.innerHTML = json.pagination;
        nombre.textContent = json.total + ' utilisateur(s)' + (json.pages > 1 ? ' - page ' + json.page + ' sur ' + json.pages : '');
        lignes.removeAttribute('aria-busy');
        history.replaceState(null, '', 'utilisateurs-liste.php' + (json.filtres ? '?' + json.filtres : ''));
        // L'export CSV suit la recherche (sans le numéro de page)
        var lienExport = document.getElementById('lien-export');
        if (lienExport) {
          var filtresExport = new URLSearchParams(json.filtres);
          filtresExport.delete('page');
          lienExport.href = 'utilisateurs-export.php' + (filtresExport.toString() ? '?' + filtresExport.toString() : '');
        }
        document.dispatchEvent(new CustomEvent('utilisateurs-maj', { detail: json }));
      })
      .catch(function (erreur) {
        if (erreur.name !== 'AbortError') {
          // Session expirée ou erreur : on recharge la page normalement
          window.location.reload();
        }
      });
  }

  form.querySelector('#recherche').addEventListener('input', function () {
    clearTimeout(minuterie);
    minuterie = setTimeout(function () {
      charger(1);
    }, 300);
  });

  form.querySelectorAll('select').forEach(function (select) {
    select.addEventListener('change', function () {
      charger(1);
    });
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    charger(1);
  });

  pagination.addEventListener('click', function (e) {
    var lien = e.target.closest('a[data-page]');
    if (lien && !lien.closest('.disabled')) {
      e.preventDefault();
      charger(parseInt(lien.dataset.page, 10));
      nombre.focus();
    }
  });
  nombre.setAttribute('tabindex', '-1');
});
