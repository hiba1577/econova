<div class="row">
    <div class="col-6 col-lg-3"><div class="small-box bg-info"><div class="inner"><h3><?= (int) $totalRdv ?></h3><p>Rendez-vous au total</p></div><div class="icon"><i class="fas fa-calendar"></i></div><a href="<?= e(url('rendezvous')) ?>" class="small-box-footer">Voir <i class="fas fa-arrow-circle-right"></i></a></div></div>
    <div class="col-6 col-lg-3"><div class="small-box bg-warning"><div class="inner"><h3><?= (int) ($rdvStats['en_attente'] ?? 0) ?></h3><p>Demandes en attente</p></div><div class="icon"><i class="fas fa-hourglass-half"></i></div><a href="<?= e(url('rendezvous', 'index', ['statut' => 'en_attente'])) ?>" class="small-box-footer">Traiter <i class="fas fa-arrow-circle-right"></i></a></div></div>
    <div class="col-6 col-lg-3"><div class="small-box bg-success"><div class="inner"><h3><?= (int) $semaine ?></h3><p>RDV actifs sur 7 jours</p></div><div class="icon"><i class="fas fa-calendar-week"></i></div><span class="small-box-footer">&nbsp;</span></div></div>
    <div class="col-6 col-lg-3"><div class="small-box bg-danger"><div class="inner"><h3><?= (int) ($proStats['en_attente'] ?? 0) ?></h3><p>Professionnels à valider</p></div><div class="icon"><i class="fas fa-user-clock"></i></div><a href="<?= e(url('professionnel', 'index', ['statut' => 'en_attente'])) ?>" class="small-box-footer">Valider <i class="fas fa-arrow-circle-right"></i></a></div></div>
</div>

<div class="row">
    <div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">Rendez-vous par statut</h3></div><div class="card-body"><canvas id="chartStatut" height="220"></canvas></div></div></div>
    <div class="col-lg-6"><div class="card"><div class="card-header"><h3 class="card-title">Spécialités les plus demandées</h3></div><div class="card-body"><canvas id="chartSpec" height="220"></canvas></div></div></div>
</div>

<div class="card">
    <div class="card-header"><h3 class="card-title">Prochains rendez-vous</h3></div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0">
            <thead><tr><th>Date</th><th>Patient</th><th>Professionnel</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($prochains as $r): ?>
                <tr><td><?= e(fmt_dt($r['date_rdv'])) ?></td><td><?= e($r['user_prenom'] . ' ' . $r['user_nom']) ?></td>
                    <td><?= e($r['pro_prenom'] . ' ' . $r['pro_nom']) ?> <small class="text-muted">· <?= e($r['specialite']) ?></small></td>
                    <td><?= badge_statut($r['statut']) ?></td></tr>
            <?php endforeach; if (!$prochains): ?>
                <tr><td colspan="4" class="text-center text-muted py-3">Aucun rendez-vous à venir.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$labels = STATUTS_RDV;
$scripts = '<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script><script>
new Chart(document.getElementById("chartStatut"), {type:"doughnut", data:{labels:' . json_encode(array_values($labels), JSON_UNESCAPED_UNICODE) . ',
 datasets:[{data:' . json_encode(array_map(fn($k) => (int) ($rdvStats[$k] ?? 0), array_keys($labels))) . ',
 backgroundColor:["#f0ad4e","#1F7A72","#d9534f","#6c757d","#adb5bd"]}]}});
new Chart(document.getElementById("chartSpec"), {type:"bar", data:{labels:' . json_encode(array_keys($parSpecialite), JSON_UNESCAPED_UNICODE) . ',
 datasets:[{label:"RDV actifs",data:' . json_encode(array_map('intval', array_values($parSpecialite))) . ',backgroundColor:"#E07A5F"}]}, options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
</script>';
