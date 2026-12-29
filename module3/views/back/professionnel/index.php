<div class="card">
    <div class="card-header">
        <form class="d-flex flex-wrap align-items-center" method="get" action="<?= e(url('professionnel')) ?>">
            <input type="hidden" name="c" value="professionnel">
            <input type="search" name="q" class="form-control form-control-sm me-2 mb-1" placeholder="Rechercher…" value="<?= e($f['q']) ?>" aria-label="Recherche">
            <select name="specialite" class="form-select form-select-sm me-2 mb-1" aria-label="Spécialité">
                <option value="">Toutes les spécialités</option>
                <?php foreach (SPECIALITES as $s): ?><option <?= $f['specialite'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
            </select>
            <select name="statut" class="form-select form-select-sm me-2 mb-1" aria-label="Statut">
                <option value="">Tous les statuts</option>
                <?php foreach (STATUTS_PRO as $k => $l): ?><option value="<?= e($k) ?>" <?= $f['statut'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-sm btn-secondary mb-1">Filtrer</button>
        </form>
        <div class="card-tools"><a href="<?= e(url('professionnel', 'create')) ?>" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Ajouter</a></div>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover">
            <thead><tr><th>#</th><th>Professionnel</th><th>Spécialité</th><th>Ville</th><th>Accessible</th><th>Tarif</th><th>RDV</th><th>Statut</th><th style="width:230px">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($pros as $p): ?>
                <tr>
                    <td><?= (int) $p['id'] ?></td>
                    <td><strong><?= e($p['prenom'] . ' ' . $p['nom']) ?></strong><br><small class="text-muted"><?= e($p['email']) ?></small></td>
                    <td><?= e($p['specialite']) ?></td><td><?= e($p['ville']) ?></td>
                    <td><?= $p['cabinet_accessible'] ? '<i class="fas fa-wheelchair text-success" title="Cabinet accessible"></i> Oui' : 'Non' ?></td>
                    <td><?= number_format((float) $p['tarif'], 2, ',', ' ') ?> DT</td>
                    <td><span class="badge text-bg-info"><?= (int) $p['nb_rdv'] ?></span></td>
                    <td><?= badge_statut($p['statut'], true) ?></td>
                    <td>
                        <a class="btn btn-sm btn-info" href="<?= e(url('professionnel', 'show', ['id' => $p['id']])) ?>" title="Détail"><i class="fas fa-eye"></i></a>
                        <a class="btn btn-sm btn-warning" href="<?= e(url('professionnel', 'edit', ['id' => $p['id']])) ?>" title="Modifier"><i class="fas fa-edit"></i></a>
                        <?php if ($p['statut'] !== 'valide'): ?>
                        <form class="d-inline" method="post" action="<?= e(url('professionnel', 'valider', ['id' => $p['id']])) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-success" title="Valider"><i class="fas fa-check"></i></button></form>
                        <?php endif; if ($p['statut'] !== 'refuse'): ?>
                        <form class="d-inline" method="post" action="<?= e(url('professionnel', 'refuser', ['id' => $p['id']])) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-secondary" title="Refuser"><i class="fas fa-ban"></i></button></form>
                        <?php endif; ?>
                        <form class="d-inline" method="post" action="<?= e(url('professionnel', 'delete', ['id' => $p['id']])) ?>" onsubmit="return confirm('Supprimer ce professionnel et tout son historique de rendez-vous ?');"><?= csrf_field() ?><button class="btn btn-sm btn-danger" title="Supprimer"><i class="fas fa-trash"></i></button></form>
                    </td>
                </tr>
            <?php endforeach; if (!$pros): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">Aucun professionnel trouvé.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
