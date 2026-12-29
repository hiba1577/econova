// Graphiques du tableau de bord avec Chart.js : une seule série par graphique, une seule couleur
document.addEventListener('DOMContentLoaded', function () {
  var source = document.getElementById('donnees-graphiques');
  if (!source) {
    return;
  }
  var donnees = JSON.parse(source.textContent);

  if (typeof Chart === 'undefined') {
    document.querySelectorAll('.zone-graphique').forEach(function (zone) {
      zone.innerHTML = '<p class="small text-muted">Graphique indisponible (pas de connexion Internet). Ouvrez « Voir les données du graphique ».</p>';
    });
    return;
  }

  var contraste = document.documentElement.classList.contains('contraste-fort');
  var couleurBarre = contraste ? '#ffd60a' : '#00897B';
  var couleurTexte = contraste ? '#ffffff' : '#495057';
  var couleurGrille = contraste ? '#555555' : '#e9ecef';
  var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  Chart.defaults.font.family = '"Source Sans 3", system-ui, sans-serif';
  Chart.defaults.color = couleurTexte;

  function formater(valeur, g) {
    return valeur.toLocaleString('fr-FR', { minimumFractionDigits: g.decimales, maximumFractionDigits: g.decimales }) + ' ' + g.unite;
  }

  // Les titres trop longs sont coupés sur l'axe (le titre complet reste dans l'infobulle et le tableau)
  function couper(texte) {
    return texte.length > 24 ? texte.slice(0, 22) + '…' : texte;
  }

  document.querySelectorAll('canvas[data-graphique]').forEach(function (canvas) {
    var g = donnees[canvas.dataset.graphique];
    if (!g || g.libelles.length === 0) {
      canvas.hidden = true;
      return;
    }
    var axeValeurs = {
      beginAtZero: true,
      max: g.max === null ? undefined : g.max,
      grid: { color: couleurGrille },
      border: { display: false },
      ticks: {
        precision: g.decimales === 0 ? 0 : undefined,
        callback: function (valeur) {
          return valeur.toLocaleString('fr-FR') + (g.unite === '%' || g.unite === 'DT' ? ' ' + g.unite : '');
        }
      }
    };
    var axeLibelles = {
      grid: { display: false },
      ticks: {
        autoSkip: false,
        callback: function (valeur) {
          return couper(this.getLabelForValue(valeur));
        }
      }
    };

    canvas.parentNode.style.height = g.horizontal ? Math.max(160, g.libelles.length * 46) + 'px' : '260px';

    new Chart(canvas, {
      type: 'bar',
      data: {
        labels: g.libelles,
        datasets: [{
          label: g.titre,
          data: g.valeurs,
          backgroundColor: couleurBarre,
          hoverBackgroundColor: contraste ? '#ffffff' : '#00695C',
          borderRadius: 4,
          borderSkipped: 'start',
          maxBarThickness: 34
        }]
      },
      options: {
        indexAxis: g.horizontal ? 'y' : 'x',
        responsive: true,
        maintainAspectRatio: false,
        animation: reduit ? false : { duration: 600 },
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (contexte) {
                return formater(g.horizontal ? contexte.parsed.x : contexte.parsed.y, g);
              }
            }
          }
        },
        scales: g.horizontal ? { x: axeValeurs, y: axeLibelles } : { x: axeLibelles, y: axeValeurs }
      }
    });
  });
});
