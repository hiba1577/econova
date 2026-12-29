<div class="container py-4">
    <h1 class="h2 mb-3">Trouver un professionnel</h1>
    <form class="vv-card p-3 mb-4" method="get" action="<?= e(url('professionnel')) ?>"><input type="hidden" name="c" value="professionnel">
        <div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label" for="q">Recherche</label><input id="q" name="q" type="search" class="form-control" value="<?= e($f['q']) ?>"></div>
            <div class="col-md-3"><label class="form-label" for="specialite">Spécialité</label>
                <select id="specialite" name="specialite" class="form-select"><option value="">Toutes</option><?php foreach (SPECIALITES as $s): ?><option <?= $f['specialite'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2"><label class="form-label" for="ville">Ville</label>
                <select id="ville" name="ville" class="form-select"><option value="">Toutes</option><?php foreach ($villes as $v): ?><option <?= $f['ville'] === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2"><div class="form-check"><input class="form-check-input" type="checkbox" id="accessible" name="accessible" value="1" <?= $f['accessible'] ? 'checked' : '' ?>><label class="form-check-label" for="accessible">Cabinet accessible</label></div></div>
            <div class="col-md-2 d-grid"><button class="btn btn-vv">Filtrer</button></div>
        </div>
    </form>

    <p class="text-muted"><?= count($pros) ?> résultat(s)</p>
    <div class="row g-4">
    <?php foreach ($pros as $p): ?>
        <div class="col-md-6 col-lg-4"><div class="vv-card p-4 d-flex flex-column">
            <div class="d-flex gap-3 align-items-center mb-2">
                <div class="vv-avatar" aria-hidden="true"><?= e(mb_substr($p['prenom'], 0, 1) . mb_substr($p['nom'], 0, 1)) ?></div>
                <div><h2 class="h5 mb-0"><?= e($p['prenom'] . ' ' . $p['nom']) ?></h2><span class="text-muted"><?= e($p['specialite']) ?></span></div>
            </div>
            <p class="mb-1"><i class="bi bi-geo-alt"></i> <?= e($p['adresse']) ?>, <?= e($p['ville']) ?></p>
            <p class="mb-2"><i class="bi bi-cash"></i> <?= number_format((float) $p['tarif'], 2, ',', ' ') ?> DT
                <?= $p['cabinet_accessible'] ? '<span class="vv-pill pmr ms-2"><i class="bi bi-universal-access"></i> Cabinet accessible</span>' : '' ?></p>
            <p class="small mb-3"><i class="bi bi-clock"></i> Prochain créneau :
                <strong><?= $p['prochain'] ? e(fmt_dt($p['prochain'])) : 'aucun disponible' ?></strong></p>
            <div class="mt-auto d-flex gap-2">
                <a class="btn btn-vv-outline btn-sm" href="<?= e(url('professionnel', 'show', ['id' => $p['id']])) ?>">Détails</a>
                <a class="btn btn-vv btn-sm" href="<?= e(url('rendezvous', 'create', ['pro' => $p['id']])) ?>">Prendre rendez-vous</a>
            </div>
        </div></div>
    <?php endforeach; if (!$pros): ?>
        <div class="col-12"><div class="alert alert-info">Aucun professionnel ne correspond à votre recherche.</div></div>
    <?php endif; ?>
    </div>
</div>
