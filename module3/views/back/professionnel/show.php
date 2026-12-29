<div class="row">
    <div class="col-md-4">
        <div class="card card-primary card-outline"><div class="card-body">
            <h4><?= e($pro->getNomComplet()) ?></h4>
            <p class="text-muted mb-1"><?= e($pro->getSpecialite()) ?></p>
            <p><?= badge_statut($pro->getStatut(), true) ?></p>
            <ul class="list-unstyled mb-0">
                <li><i class="fas fa-envelope fa-fw"></i> <?= e($pro->getEmail()) ?></li>
                <li><i class="fas fa-phone fa-fw"></i> <?= e($pro->getTelephone()) ?></li>
                <li><i class="fas fa-map-marker-alt fa-fw"></i> <?= e($pro->getAdresse()) ?>, <?= e($pro->getVille()) ?></li>
                <li><i class="fas fa-coins fa-fw"></i> <?= number_format($pro->getTarif(), 2, ',', ' ') ?> DT</li>
                <li><i class="fas fa-wheelchair fa-fw"></i> Cabinet <?= $pro->isCabinetAccessible() ? 'accessible' : 'non accessible' ?></li>
            </ul>
        </div>
        <div class="card-footer"><a href="<?= e(url('professionnel', 'edit', ['id' => $pro->getId()])) ?>" class="btn btn-warning btn-sm">Modifier</a> <a href="<?= e(url('professionnel')) ?>" class="btn btn-default btn-sm">Retour</a></div></div>
    </div>
    <div class="col-md-8">
        <div class="card"><div class="card-header"><h3 class="card-title">Rendez-vous de ce professionnel (jointure)</h3></div>
        <div class="card-body table-responsive p-0"><table class="table table-sm mb-0">
            <thead><tr><th>Date</th><th>Patient</th><th>Motif</th><th>Statut</th></tr></thead><tbody>
            <?php foreach ($rdvs as $r): ?>
                <tr><td><?= e(fmt_dt($r['date_rdv'])) ?></td><td><?= e($r['user_prenom'] . ' ' . $r['user_nom']) ?></td><td><?= e($r['motif']) ?></td><td><?= badge_statut($r['statut']) ?></td></tr>
            <?php endforeach; if (!$rdvs): ?><tr><td colspan="4" class="text-center text-muted py-3">Aucun rendez-vous.</td></tr><?php endif; ?>
            </tbody></table></div></div>
    </div>
</div>
