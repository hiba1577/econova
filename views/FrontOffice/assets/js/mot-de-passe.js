// Mots de passe : bouton 👁 pour afficher / masquer, et indicateur de force (champs avec data-force)
var NIVEAUX_FORCE = [
  { texte: 'Faible', classe: 'faible', largeur: 25 },
  { texte: 'Moyen', classe: 'moyen', largeur: 50 },
  { texte: 'Fort', classe: 'fort', largeur: 75 },
  { texte: 'Très fort', classe: 'tres-fort', largeur: 100 }
];

var REGLES_MDP = [
  { cle: 'longueur', texte: '8 caractères minimum', test: function (v) { return v.length >= 8; } },
  { cle: 'majuscule', texte: 'une majuscule', test: function (v) { return /[A-Z]/.test(v); } },
  { cle: 'chiffre', texte: 'un chiffre', test: function (v) { return /[0-9]/.test(v); } },
  { cle: 'symbole', texte: 'un symbole (conseillé)', test: function (v) { return /[^A-Za-z0-9]/.test(v); } }
];

// Un point par critère : 8 caractères, 12 caractères, majuscules et minuscules, chiffre, symbole
function niveauMotDePasse(valeur) {
  var points = 0;
  if (valeur.length >= 8) { points++; }
  if (valeur.length >= 12) { points++; }
  if (/[A-Z]/.test(valeur) && /[a-z]/.test(valeur)) { points++; }
  if (/[0-9]/.test(valeur)) { points++; }
  if (/[^A-Za-z0-9]/.test(valeur)) { points++; }
  var obligatoires = REGLES_MDP[0].test(valeur) && REGLES_MDP[1].test(valeur) && REGLES_MDP[2].test(valeur);
  if (!obligatoires || points <= 2) {
    return 0;
  }
  return Math.min(points - 2, 3);
}

function ajouterOeil(champ) {
  // Le champ, le bouton et la zone d'erreur dans un même bloc (validation.js cherche l'erreur à côté du champ)
  var saisie = document.createElement('div');
  saisie.className = 'saisie-mot-de-passe';
  var zoneErreur = champ.parentNode.querySelector('.erreur-champ');
  champ.parentNode.insertBefore(saisie, champ);
  saisie.appendChild(champ);
  var bloc = saisie;

  var bouton = document.createElement('button');
  bouton.type = 'button';
  bouton.className = 'bouton-oeil';
  bouton.setAttribute('aria-pressed', 'false');
  bouton.setAttribute('aria-label', 'Afficher le mot de passe');
  bouton.innerHTML = '<span aria-hidden="true">👁</span>';
  saisie.appendChild(bouton);
  if (zoneErreur) {
    saisie.appendChild(zoneErreur);
  }
  bouton.addEventListener('click', function () {
    var visible = champ.type === 'password';
    champ.type = visible ? 'text' : 'password';
    bouton.setAttribute('aria-pressed', visible ? 'true' : 'false');
    bouton.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    champ.focus();
  });
  return bloc;
}

function ajouterIndicateur(champ, bloc) {
  var zone = document.createElement('div');
  zone.className = 'force-mot-de-passe';
  zone.innerHTML = '<div class="barre-force" aria-hidden="true"><span></span></div>' +
    '<p class="texte-force" aria-live="polite">Force du mot de passe : -</p><ul class="regles-mdp"></ul>';
  bloc.parentNode.insertBefore(zone, bloc.nextSibling);
  var liste = zone.querySelector('.regles-mdp');
  REGLES_MDP.forEach(function (regle) {
    var li = document.createElement('li');
    li.dataset.regleMdp = regle.cle;
    liste.appendChild(li);
  });

  function maj() {
    var valeur = champ.value;
    var niveau = NIVEAUX_FORCE[niveauMotDePasse(valeur)];
    var barre = zone.querySelector('.barre-force span');
    barre.className = valeur === '' ? '' : niveau.classe;
    barre.style.width = valeur === '' ? '0' : niveau.largeur + '%';
    zone.querySelector('.texte-force').textContent = 'Force du mot de passe : ' + (valeur === '' ? '-' : niveau.texte);
    REGLES_MDP.forEach(function (regle) {
      var li = liste.querySelector('[data-regle-mdp="' + regle.cle + '"]');
      var ok = regle.test(valeur);
      li.classList.toggle('ok', ok);
      li.textContent = (ok ? '✓ ' : '✗ ') + regle.texte;
      li.setAttribute('aria-label', regle.texte + (ok ? ' : respecté' : ' : pas encore'));
    });
  }
  champ.addEventListener('input', maj);
  maj();
}

document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('input[type="password"]').forEach(function (champ) {
    var bloc = ajouterOeil(champ);
    if (champ.dataset.force) {
      ajouterIndicateur(champ, bloc);
    }
  });
});
