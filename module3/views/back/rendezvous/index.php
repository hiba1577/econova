<div class="card">
    <div class="card-header">
        <form class="d-flex flex-wrap align-items-center" method="get" action="<?= e(url('rendezvous')) ?>">
            <input type="hidden" name="c" value="rendezvous">
            <select name="statut" class="form-select form-select-sm me-2 mb-1" aria-label="Statut">
                <option value="">Tous les statuts</option>
                <?php foreach (STATUTS_RDV as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
            <select name="professionnel_id" class="form-select form-select-sm me-2 mb-1" aria-label="Professionnel">
                <option value="">Tous les professionnels</option>
                <?php foreach ($pros as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) $f['professionnel_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['prenom'] . ' ' . $p['nom']) ?></option><?php endforeach; ?>
            </select>
            <input type="date" name="date" class="form-control form-control-sm me-2 mb-1" value="<?= e($f['date']) ?>" aria-label="Date">
            <button class="btn btn-sm btn-secondary mb-1">Filtrer</button>
        </form>
        <div class="card-tools"><a href="<?= e(url('rendezvous', 'create')) ?>" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Nouveau rendez-vous</a></div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover">
            <thead><tr><th>#</th><th>Date</th><th>Patient</th><th>Professionnel</th><th>Motif</th><th>Statut</th><th style="width:230px">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rdvs as $r): ?>
                <tr>
                    <td><?= (int) $r['id'] ?></td>
                    <td><?= e(fmt_dt($r['date_rdv'])) ?> <?= $service->estImminent($r) ? '<span class="badge text-bg-warning">&lt; 24 h</span>' : '' ?></td>
                    <td><?= e($r['user_prenom'] . ' ' . $r['user_nom']) ?></td>
                    <td><?= e($r['pro_prenom'] . ' ' . $r['pro_nom']) ?><br><small class="text-muted"><?= e($r['specialite']) ?></small></td>
                    <td><?= e($r['motif']) ?></td>
                    <td><?= badge_statut($r['statut']) ?></td>
                    <td>
                        <?php if ($r['statut'] === 'en_attente'): ?>
                        <form class="d-inline" method="post" action="<?= e(url('rendezvous', 'confirmer', ['id' => $r['id']])) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-success" title="Confirmer"><i class="fas fa-check"></i></button></form>
                        <form class="d-inline" method="post" action="<?= e(url('rendezvous', 'refuser', ['id' => $r['id']])) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-secondary" title="Refuser"><i class="fas fa-times"></i></button></form>
                        <?php endif; ?>
                        <?php if (in_array($r['statut'], STATUTS_ACTIFS, true)): ?>
                        <a class="btn btn-sm btn-warning" href="<?= e(url('rendezvous', 'edit', ['id' => $r['id']])) ?>" title="Modifier"><i class="fas fa-edit"></i></a>
                        <form class="d-inline" method="post" action="<?= e(url('rendezvous', 'annuler', ['id' => $r['id']])) ?>" onsubmit="return confirm('Annuler ce rendez-vous ?');"><?= csrf_field() ?><button class="btn btn-sm btn-dark" title="Annuler"><i class="fas fa-ban"></i></button></form>
                        <?php endif; ?>
                        <form class="d-inline" method="post" action="<?= e(url('rendezvous', 'delete', ['id' => $r['id']])) ?>" onsubmit="return confirm('Supprimer définitivement ce rendez-vous ?');"><?= csrf_field() ?><button class="btn btn-sm btn-danger" title="Supprimer"><i class="fas fa-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach; if (!$rdvs): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Aucun rendez-vous.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
