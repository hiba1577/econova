<?php $action = $mode === 'edit' ? url('professionnel', 'update', ['id' => $old['id']]) : url('professionnel', 'store'); ?>
<div class="card card-primary">
    <div class="card-header"><h3 class="card-title"><?= $mode === 'edit' ? 'Modifier le professionnel' : 'Nouveau professionnel' ?></h3></div>
    <form method="post" action="<?= e($action) ?>" data-validate novalidate>
        <?= csrf_field() ?>
        <div class="card-body">
            <div class="row">
                <div class="form-group col-md-6"><label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom" class="form-control<?= inv($errors, 'nom') ?>" value="<?= val($old, 'nom') ?>" data-rules="required|min:2|max:50|name"><?= fb($errors, 'nom') ?></div>
                <div class="form-group col-md-6"><label for="prenom">Prénom *</label>
                    <input type="text" id="prenom" name="prenom" class="form-control<?= inv($errors, 'prenom') ?>" value="<?= val($old, 'prenom') ?>" data-rules="required|min:2|max:50|name"><?= fb($errors, 'prenom') ?></div>
            </div>
            <div class="row">
                <div class="form-group col-md-6"><label for="specialite">Spécialité *</label>
                    <select id="specialite" name="specialite" class="form-select<?= inv($errors, 'specialite') ?>" data-rules="required">
                        <option value="">— Choisir —</option>
                        <?php foreach (SPECIALITES as $s): ?><option <?= ($old['specialite'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                    </select><?= fb($errors, 'specialite') ?></div>
                <div class="form-group col-md-6"><label for="email">E-mail *</label>
                    <input type="email" id="email" name="email" class="form-control<?= inv($errors, 'email') ?>" value="<?= val($old, 'email') ?>" data-rules="required|email|max:100"><?= fb($errors, 'email') ?></div>
            </div>
            <div class="row">
                <div class="form-group col-md-4"><label for="telephone">Téléphone (8 chiffres) *</label>
                    <input type="text" id="telephone" name="telephone" inputmode="numeric" maxlength="8" class="form-control<?= inv($errors, 'telephone') ?>" value="<?= val($old, 'telephone') ?>" data-rules="required|phone"><?= fb($errors, 'telephone') ?></div>
                <div class="form-group col-md-4"><label for="ville">Ville *</label>
                    <input type="text" id="ville" name="ville" class="form-control<?= inv($errors, 'ville') ?>" value="<?= val($old, 'ville') ?>" data-rules="required|min:2|max:60"><?= fb($errors, 'ville') ?></div>
                <div class="form-group col-md-4"><label for="tarif">Tarif consultation (DT) *</label>
                    <input type="number" step="0.5" id="tarif" name="tarif" class="form-control<?= inv($errors, 'tarif') ?>" value="<?= val($old, 'tarif') ?>" data-rules="required|number|minval:0|maxval:500"><?= fb($errors, 'tarif') ?></div>
            </div>
            <div class="form-group"><label for="adresse">Adresse du cabinet *</label>
                <input type="text" id="adresse" name="adresse" class="form-control<?= inv($errors, 'adresse') ?>" value="<?= val($old, 'adresse') ?>" data-rules="required|min:5|max:150"><?= fb($errors, 'adresse') ?></div>
            <div class="row">
                <div class="form-group col-md-6"><div class="custom-control custom-switch">
                    <input type="checkbox" class="custom-control-input" id="cabinet_accessible" name="cabinet_accessible" value="1" <?= !empty($old['cabinet_accessible']) ? 'checked' : '' ?>>
                    <label class="custom-control-label" for="cabinet_accessible">Cabinet accessible (rampe, ascenseur, PMR)</label></div></div>
                <?php if ($mode === 'edit'): ?>
                <div class="form-group col-md-6"><label for="statut">Statut</label>
                    <select id="statut" name="statut" class="form-select">
                        <?php foreach (STATUTS_PRO as $k => $l): ?><option value="<?= e($k) ?>" <?= ($old['statut'] ?? '') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
                    </select></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-footer"><button class="btn btn-primary">Enregistrer</button> <a href="<?= e(url('professionnel')) ?>" class="btn btn-default">Annuler</a></div>
    </form>
</div>
