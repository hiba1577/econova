<div class="container py-4">
    <a href="<?= e(url('professionnel')) ?>" class="small">&larr; Retour à la liste</a>
    <div class="vv-card p-4 mt-2"><div class="row g-4">
        <div class="col-md-8">
            <div class="d-flex gap-3 align-items-center mb-3">
                <div class="vv-avatar" style="width:72px;height:72px;font-size:1.4rem" aria-hidden="true"><?= e(mb_substr($pro->getPrenom(), 0, 1) . mb_substr($pro->getNom(), 0, 1)) ?></div>
                <div><h1 class="h3 mb-0"><?= e($pro->getNomComplet()) ?></h1><span class="text-muted"><?= e($pro->getSpecialite()) ?></span></div>
            </div>
            <ul class="list-unstyled">
                <li class="mb-1"><i class="bi bi-geo-alt"></i> <?= e($pro->getAdresse()) ?>, <?= e($pro->getVille()) ?></li>
                <li class="mb-1"><i class="bi bi-telephone"></i> <?= e($pro->getTelephone()) ?></li>
                <li class="mb-1"><i class="bi bi-envelope"></i> <?= e($pro->getEmail()) ?></li>
                <li class="mb-1"><i class="bi bi-cash"></i> Consultation : <?= number_format($pro->getTarif(), 2, ',', ' ') ?> DT</li>
                <li><i class="bi bi-universal-access"></i> Cabinet <?= $pro->isCabinetAccessible() ? '<span class="vv-pill pmr">accessible aux personnes à mobilité réduite</span>' : 'non accessible aux personnes à mobilité réduite' ?></li>
            </ul>
        </div>
        <div class="col-md-4"><div class="p-3 rounded" style="background:#e3f1ef">
            <p class="mb-1 small">Prochain créneau libre</p>
            <p class="h5"><?= $prochain ? e(fmt_dt($prochain)) : 'Aucun créneau disponible' ?></p>
            <a class="btn btn-vv w-100" href="<?= e(url('rendezvous', 'create', ['pro' => $pro->getId()])) ?>">Prendre rendez-vous</a>
        </div></div>
    </div></div>
</div>
