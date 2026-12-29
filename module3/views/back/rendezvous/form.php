<?php $action = $mode === 'edit' ? url('rendezvous', 'update', ['id' => $old['id']]) : url('rendezvous', 'store'); ?>
<div class="card card-primary">
    <div class="card-header"><h3 class="card-title"><?= $mode === 'edit' ? 'Modifier le rendez-vous' : 'Nouveau rendez-vous' ?></h3></div>
    <form method="post" action="<?= e($action) ?>" data-validate novalidate
          data-slots-url="<?= e(url('rendezvous', 'creneaux')) ?>" data-exclude-id="<?= (int) ($old['id'] ?? 0) ?>">
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="row">
                <div class="form-group col-md-6"><label for="professionnel_id">Professionnel *</label>
                    <select id="professionnel_id" name="professionnel_id" class="form-select<?= inv($errors, 'professionnel_id') ?>" data-rules="required">
                        <option value="">— Choisir —</option>
                        <?php foreach ($pros as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) ($old['professionnel_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['prenom'] . ' ' . $p['nom'] . ' — ' . $p['specialite']) ?></option><?php endforeach; ?>
                    </select><?= fb($errors, 'professionnel_id') ?></div>
                <div class="form-group col-md-6"><label for="utilisateur_id">Patient *</label>
                    <select id="utilisateur_id" name="utilisateur_id" class="form-select<?= inv($errors, 'utilisateur_id') ?>" data-rules="required">
                        <option value="">— Choisir —</option>
                        <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= (int) ($old['utilisateur_id'] ?? 0) === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['prenom'] . ' ' . $u['nom']) ?></option><?php endforeach; ?>
                    </select><?= fb($errors, 'utilisateur_id') ?></div>
            </div>
            <div class="row">
                <div class="form-group col-md-4"><label for="date_rdv">Date *</label>
                    <input type="date" id="date_rdv" name="date_rdv" class="form-control<?= inv($errors, 'date_rdv') ?>" value="<?= val($old, 'date_rdv') ?>" min="<?= e(date('Y-m-d')) ?>" data-rules="required|date_future|notsunday"><?= fb($errors, 'date_rdv') ?></div>
                <div class="form-group col-md-4"><label for="heure_rdv">Créneau *</label>
                    <select id="heure_rdv" name="heure_rdv" class="form-select<?= inv($errors, 'heure_rdv') ?>" data-rules="required" data-selected="<?= val($old, 'heure_rdv') ?>">
                        <option value="">— Choisir —</option>
                        <?php foreach ($creneaux as $h): ?><option <?= ($old['heure_rdv'] ?? '') === $h ? 'selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?>
                    </select><?= fb($errors, 'heure_rdv') ?>
                    <small class="form-text text-muted" id="slots-info"></small></div>
                <div class="form-group col-md-4"><label for="statut">Statut</label>
                    <select id="statut" name="statut" class="form-select<?= inv($errors, 'statut') ?>">
                        <?php foreach (STATUTS_RDV as $k => $l): ?><option value="<?= e($k) ?>" <?= ($old['statut'] ?? 'confirme') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                    </select><?= fb($errors, 'statut') ?></div>
            </div>
            <div class="form-group"><label for="motif">Motif *</label>
                <textarea id="motif" name="motif" rows="3" class="form-control<?= inv($errors, 'motif') ?>" data-rules="required|min:5|max:255"><?= val($old, 'motif') ?></textarea><?= fb($errors, 'motif') ?></div>
        </div>
        <div class="card-footer"><button class="btn btn-primary">Enregistrer</button> <a href="<?= e(url('rendezvous')) ?>" class="btn btn-default">Annuler</a></div>
    </form>
</div>
