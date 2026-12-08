<?php
/**
 * VIVORA – Vue Back : Statistiques avancées (Task 4)
 * Variables :
 *   $stats             (array)   – nb_lieux, nb_evenements, evenements_a_venir, lieux_accessibles
 *   $statsParEvenement (array[]) – titre, nb_inscrits, capacite_max, taux
 *   $statsParMois      (array[]) – mois (YYYY-MM), nb_inscrits
 *   $statsTop5         (array[]) – titre, moyenne, nb_avis
 *   $statsTaux         (array)   – total_places, total_inscrits, taux
 */
require __DIR__ . '/layout/header.php';

// ── Préparation des données JSON pour Chart.js ───────────────
// Graphique 1 : Inscriptions par événement
$labels1  = array_map(fn($r) => $r['titre'],       $statsParEvenement);
$data1    = array_map(fn($r) => (int) $r['nb_inscrits'], $statsParEvenement);
$capacite = array_map(fn($r) => (int) $r['capacite_max'], $statsParEvenement);

// Graphique 2 : Inscriptions par mois
$labels2 = array_map(fn($r) => $r['mois'],              $statsParMois);
$data2   = array_map(fn($r) => (int) $r['nb_inscrits'],  $statsParMois);

// Graphique 3 : Top 5 notes
$labels3 = array_map(fn($r) => $r['titre'],              $statsTop5);
$data3   = array_map(fn($r) => (float) $r['moyenne'],    $statsTop5);
$nbAvis3 = array_map(fn($r) => (int) $r['nb_avis'],      $statsTop5);

// Graphique 4 : Jauge taux de remplissage global (doughnut)
$tauxGlobal     = $statsTaux['taux'];
$tauxRestant    = max(0, 100 - $tauxGlobal);
?>

<!-- ── En-tête ───────────────────────────────────────────────── -->
<div class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="m-0">
          <i class="bi bi-bar-chart-fill me-2" aria-hidden="true"></i>
          Statistiques avancées
        </h1>
      </div>
      <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right" aria-label="Fil d'Ariane">
          <li class="breadcrumb-item">
            <a href="<?= BASE_URL ?>index.php?controller=evenement&action=adminDashboard">Tableau de bord</a>
          </li>
          <li class="breadcrumb-item active">Statistiques</li>
        </ol>
      </div>
    </div>
  </div>
</div>

<section class="content">
  <div class="container-fluid">

    <!-- ── Cartes résumé ─────────────────────────────────────── -->
    <div class="row mb-4">
      <div class="col-6 col-lg-3">
        <div class="info-box">
          <span class="info-box-icon" style="background:#1F7A72;color:#fff;">
            <i class="bi bi-geo-alt-fill"></i>
          </span>
          <div class="info-box-content">
            <span class="info-box-text">Lieux</span>
            <span class="info-box-number"><?= (int) $stats['nb_lieux'] ?></span>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="info-box">
          <span class="info-box-icon" style="background:#E07A5F;color:#fff;">
            <i class="bi bi-calendar-event-fill"></i>
          </span>
          <div class="info-box-content">
            <span class="info-box-text">Événements</span>
            <span class="info-box-number"><?= (int) $stats['nb_evenements'] ?></span>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="info-box">
          <span class="info-box-icon" style="background:#123B3A;color:#fff;">
            <i class="bi bi-people-fill"></i>
          </span>
          <div class="info-box-content">
            <span class="info-box-text">Inscrits total</span>
            <span class="info-box-number"><?= (int) $statsTaux['total_inscrits'] ?></span>
          </div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="info-box">
          <span class="info-box-icon" style="background:#f5a623;color:#fff;">
            <i class="bi bi-star-fill"></i>
          </span>
          <div class="info-box-content">
            <span class="info-box-text">Avis publiés</span>
            <span class="info-box-number"><?= count($statsTop5) > 0 ? array_sum($nbAvis3) : 0 ?></span>
          </div>
        </div>
      </div>
    </div>

    <!-- ── Ligne 1 : Inscriptions par événement + Taux global ── -->
    <div class="row mb-4">

      <!-- Graphique 1 : Barres – inscriptions vs capacité par événement -->
      <div class="col-lg-8">
        <div class="card h-100">
          <div class="card-header">
            <h2 class="card-title">
              <i class="bi bi-bar-chart me-2" aria-hidden="true"></i>
              Inscriptions par événement
            </h2>
            <div class="card-tools">
              <span class="text-muted small">Inscrits (bleu) vs Capacité max (gris)</span>
            </div>
          </div>
          <div class="card-body">
            <?php if (empty($statsParEvenement)): ?>
              <p class="text-center text-muted py-5">Aucune donnée disponible.</p>
            <?php else: ?>
              <canvas id="chartEvenements"
                      aria-label="Graphique : inscriptions par événement"
                      role="img"
                      style="max-height:320px;"></canvas>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Graphique 4 : Doughnut – taux de remplissage global -->
      <div class="col-lg-4">
        <div class="card h-100">
          <div class="card-header">
            <h2 class="card-title">
              <i class="bi bi-pie-chart me-2" aria-hidden="true"></i>
              Taux de remplissage global
            </h2>
          </div>
          <div class="card-body d-flex flex-column align-items-center justify-content-center">
            <canvas id="chartTaux"
                    aria-label="Taux de remplissage global <?= $tauxGlobal ?>%"
                    role="img"
                    style="max-height:220px;max-width:220px;"></canvas>
            <div class="mt-3 text-center">
              <strong style="font-size:2rem;color:#1F7A72;"><?= $tauxGlobal ?>%</strong>
              <p class="text-muted mb-0" style="font-size:.85rem;">
                <?= number_format($statsTaux['total_inscrits'], 0, ',', ' ') ?>
                inscrits pour
                <?= number_format($statsTaux['total_places'], 0, ',', ' ') ?> places
              </p>
            </div>
          </div>
        </div>
      </div>

    </div><!-- Fin ligne 1 -->

    <!-- ── Ligne 2 : Inscriptions par mois + Top 5 notes ──────── -->
    <div class="row mb-4">

      <!-- Graphique 2 : Ligne – inscriptions par mois -->
      <div class="col-lg-7">
        <div class="card h-100">
          <div class="card-header">
            <h2 class="card-title">
              <i class="bi bi-graph-up me-2" aria-hidden="true"></i>
              Inscriptions par mois (12 derniers mois)
            </h2>
          </div>
          <div class="card-body">
            <?php if (empty($statsParMois)): ?>
              <p class="text-center text-muted py-5">Aucune inscription ces 12 derniers mois.</p>
            <?php else: ?>
              <canvas id="chartMois"
                      aria-label="Inscriptions par mois"
                      role="img"
                      style="max-height:280px;"></canvas>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Graphique 3 : Barres horizontales – Top 5 meilleures notes -->
      <div class="col-lg-5">
        <div class="card h-100">
          <div class="card-header">
            <h2 class="card-title">
              <i class="bi bi-trophy me-2" aria-hidden="true"></i>
              Top 5 événements les mieux notés
            </h2>
          </div>
          <div class="card-body">
            <?php if (empty($statsTop5)): ?>
              <p class="text-center text-muted py-5">
                <i class="bi bi-info-circle me-1"></i>
                Aucun avis visible. Importez le fichier SQL de test.
              </p>
            <?php else: ?>
              <canvas id="chartTop5"
                      aria-label="Top 5 événements les mieux notés"
                      role="img"
                      style="max-height:280px;"></canvas>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </div><!-- Fin ligne 2 -->

    <!-- ── Tableau récapitulatif taux de remplissage ─────────── -->
    <div class="card">
      <div class="card-header">
        <h2 class="card-title">
          <i class="bi bi-table me-2" aria-hidden="true"></i>
          Détail du taux de remplissage par événement
        </h2>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover table-striped mb-0"
                 aria-label="Taux de remplissage par événement">
            <thead class="table-dark">
              <tr>
                <th>Événement</th>
                <th class="text-center">Capacité</th>
                <th class="text-center">Inscrits</th>
                <th class="text-center">Places libres</th>
                <th style="min-width:160px;">Remplissage</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($statsParEvenement as $r): ?>
              <?php
                $taux   = (float) $r['taux'];
                $libres = (int) $r['capacite_max'] - (int) $r['nb_inscrits'];
                $couleur = $taux >= 90 ? '#dc3545' : ($taux >= 60 ? '#E07A5F' : '#1F7A72');
              ?>
              <tr>
                <td><?= htmlspecialchars($r['titre']) ?></td>
                <td class="text-center"><?= (int) $r['capacite_max'] ?></td>
                <td class="text-center"><strong><?= (int) $r['nb_inscrits'] ?></strong></td>
                <td class="text-center"
                    style="color:<?= $libres === 0 ? '#dc3545' : '#1F7A72' ?>">
                  <?= $libres ?>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div style="flex:1;background:#e9ecef;border-radius:50px;height:10px;overflow:hidden;">
                      <div style="width:<?= min(100, $taux) ?>%;height:100%;background:<?= $couleur ?>;border-radius:50px;transition:width .4s;"></div>
                    </div>
                    <span style="min-width:40px;font-size:.85rem;color:<?= $couleur ?>;font-weight:600;">
                      <?= $taux ?>%
                    </span>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div><!-- Fin card tableau -->

  </div><!-- Fin container-fluid -->
</section>

<!-- ══════════════════════════════════════════════════════════
     CHART.JS (CDN) + Initialisation des 4 graphiques
══════════════════════════════════════════════════════════ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
  'use strict';

  // ── Données PHP → JS (encodage sécurisé) ────────────────
  const labels1   = <?= json_encode(array_values($labels1),  JSON_UNESCAPED_UNICODE) ?>;
  const data1     = <?= json_encode(array_values($data1)) ?>;
  const capacite  = <?= json_encode(array_values($capacite)) ?>;

  const labels2   = <?= json_encode(array_values($labels2),  JSON_UNESCAPED_UNICODE) ?>;
  const data2     = <?= json_encode(array_values($data2)) ?>;

  const labels3   = <?= json_encode(array_values($labels3),  JSON_UNESCAPED_UNICODE) ?>;
  const data3     = <?= json_encode(array_values($data3)) ?>;

  const tauxGlobal  = <?= json_encode($tauxGlobal) ?>;
  const tauxRestant = <?= json_encode($tauxRestant) ?>;

  // ── Palette Vivora ───────────────────────────────────────
  const TEAL   = '#1F7A72';
  const CORAL  = '#E07A5F';
  const DARK   = '#123B3A';
  const GREY   = '#d0ecea';
  const GOLD   = '#f5a623';

  // ── Options communes ─────────────────────────────────────
  const fontOpts = { family: "'Atkinson Hyperlegible', Arial, sans-serif", size: 12 };
  Chart.defaults.font          = fontOpts;
  Chart.defaults.color         = '#555';
  Chart.defaults.plugins.legend.labels.usePointStyle = true;

  // ── Graphique 1 : Barres groupées inscriptions / capacité ──
  const ctx1 = document.getElementById('chartEvenements');
  if (ctx1) {
    // Tronquer les labels longs
    const shortLabels1 = labels1.map(l => l.length > 28 ? l.slice(0, 26) + '…' : l);
    new Chart(ctx1, {
      type: 'bar',
      data: {
        labels: shortLabels1,
        datasets: [
          {
            label: 'Inscrits',
            data: data1,
            backgroundColor: TEAL,
            borderRadius: 4,
          },
          {
            label: 'Capacité max',
            data: capacite,
            backgroundColor: GREY,
            borderRadius: 4,
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
          legend: { position: 'top' },
          tooltip: {
            callbacks: {
              afterLabel: function(ctx) {
                if (ctx.datasetIndex === 0) {
                  const cap = capacite[ctx.dataIndex];
                  const taux = cap > 0 ? Math.round(ctx.parsed.y * 100 / cap) : 0;
                  return 'Taux : ' + taux + '%';
                }
              }
            }
          }
        },
        scales: {
          y: { beginAtZero: true, ticks: { stepSize: 1 } }
        }
      }
    });
  }

  // ── Graphique 2 : Courbe inscriptions par mois ──────────
  const ctx2 = document.getElementById('chartMois');
  if (ctx2) {
    // Formater YYYY-MM en mois lisible
    const moisNoms = ['Jan','Fév','Mar','Avr','Mai','Jun','Jul','Aoû','Sep','Oct','Nov','Déc'];
    const labelsM = labels2.map(m => {
      const parts = m.split('-');
      return moisNoms[parseInt(parts[1], 10) - 1] + ' ' + parts[0];
    });
    new Chart(ctx2, {
      type: 'line',
      data: {
        labels: labelsM,
        datasets: [{
          label: 'Inscriptions',
          data: data2,
          borderColor: CORAL,
          backgroundColor: 'rgba(224,122,95,0.12)',
          pointBackgroundColor: CORAL,
          pointRadius: 5,
          fill: true,
          tension: 0.3,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
      }
    });
  }

  // ── Graphique 3 : Barres horizontales Top 5 notes ───────
  const ctx3 = document.getElementById('chartTop5');
  if (ctx3) {
    const shortLabels3 = labels3.map(l => l.length > 24 ? l.slice(0, 22) + '…' : l);
    new Chart(ctx3, {
      type: 'bar',
      data: {
        labels: shortLabels3,
        datasets: [{
          label: 'Note moyenne',
          data: data3,
          backgroundColor: [TEAL, CORAL, DARK, GOLD, '#8ecae6'],
          borderRadius: 4,
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: (ctx) => ' ' + ctx.parsed.x + ' / 5'
            }
          }
        },
        scales: {
          x: { min: 0, max: 5, ticks: { stepSize: 1 } }
        }
      }
    });
  }

  // ── Graphique 4 : Doughnut taux de remplissage global ───
  const ctx4 = document.getElementById('chartTaux');
  if (ctx4) {
    new Chart(ctx4, {
      type: 'doughnut',
      data: {
        labels: ['Rempli', 'Disponible'],
        datasets: [{
          data: [tauxGlobal, tauxRestant],
          backgroundColor: [TEAL, GREY],
          borderWidth: 0,
          hoverOffset: 6,
        }]
      },
      options: {
        responsive: true,
        cutout: '72%',
        plugins: {
          legend: { position: 'bottom' },
          tooltip: {
            callbacks: {
              label: (ctx) => ' ' + ctx.parsed + '%'
            }
          }
        }
      }
    });
  }

})();
</script>

<?php require __DIR__ . '/layout/footer.php'; ?>
