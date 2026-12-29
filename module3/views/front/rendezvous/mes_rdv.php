<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h2 mb-0">Mes rendez-vous</h1>
        <a class="btn btn-vv" href="<?= e(url('professionnel')) ?>">Nouveau rendez-vous</a></div>
    <div class="row g-3">
    <?php foreach ($rdvs as $r): $modifiable = $service->patientPeutModifier($r); ?>
        <div class="col-md-6"><div class="vv-card p-3">
            <div class="d-flex justify-content-between align-items-start">
                <div><h2 class="h5 mb-0"><?= e($r['pro_prenom'] . ' ' . $r['pro_nom']) ?></h2><span class="text-muted"><?= e($r['specialite']) ?> · <?= e($r['pro_ville']) ?></span></div>
                <?= badge_statut($r['statut']) ?>
            </div>
            <p class="my-2"><i class="bi bi-calendar-event"></i> <strong><?= e(fmt_dt($r['date_rdv'])) ?></strong>
                <?= $service->estImminent($r) ? '<span class="badge text-bg-warning ms-1">Dans moins de 24 h</span>' : '' ?></p>
            <p class="mb-2 small"><?= e($r['motif']) ?></p>
            <div class="d-flex gap-2">
                <?php if ($modifiable): ?>
                    <a class="btn btn-vv-outline btn-sm" href="<?= e(url('rendezvous', 'edit', ['id' => $r['id']])) ?>">Modifier</a>
                    <form method="post" action="<?= e(url('rendezvous', 'annuler', ['id' => $r['id']])) ?>" onsubmit="return confirm('Annuler ce rendez-vous ?');"><?= csrf_field() ?><button class="btn btn-outline-danger btn-sm">Annuler</button></form>
                <?php elseif (in_array($r['statut'], STATUTS_ACTIFS, true)): ?>
                    <span class="small text-muted">Moins de <?= DELAI_ANNULATION_H ?> h avant : contactez directement le cabinet.</span>
                <?php endif; ?>
            </div>
        </div></div>
    <?php endforeach; if (!$rdvs): ?>
        <div class="col-12"><div class="alert alert-info">Vous n'avez pas encore de rendez-vous.</div></div>
    <?php endif; ?>
    </div>
</div>
