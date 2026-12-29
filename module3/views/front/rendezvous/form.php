<?php $action = $mode === 'edit' ? url('rendezvous', 'update', ['id' => $old['id']]) : url('rendezvous', 'store'); ?>
<div class="container py-4" style="max-width:760px">
    <h1 class="h2"><?= e($title) ?></h1>
    <div class="vv-card p-3 mb-3 d-flex gap-3 align-items-center">
        <div class="vv-avatar" aria-hidden="true"><?= e(mb_substr($pro->getPrenom(), 0, 1) . mb_substr($pro->getNom(), 0, 1)) ?></div>
        <div><strong><?= e($pro->getNomComplet()) ?></strong><br><span class="text-muted"><?= e($pro->getSpecialite()) ?> · <?= e($pro->getVille()) ?></span></div>
    </div>
    <?php if (isset($errors['professionnel_id'])): ?><div class="alert alert-danger"><?= e($errors['professionnel_id']) ?></div><?php endif; ?>
    <form class="vv-card p-4" method="post" action="<?= e($action) ?>" data-validate novalidate
          data-slots-url="<?= e(url('rendezvous', 'creneaux')) ?>" data-exclude-id="<?= (int) ($old['id'] ?? 0) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="professionnel_id" value="<?= (int) $pro->getId() ?>">
        <div class="row g-3">
            <div class="col-md-6"><label for="date_rdv" class="form-label">Date *</label>
                <input type="date" id="date_rdv" name="date_rdv" class="form-control<?= inv($errors, 'date_rdv') ?>" value="<?= val($old, 'date_rdv') ?>" min="<?= e(date('Y-m-d')) ?>" max="<?= e(date('Y-m-d', strtotime('+' . HORIZON_RESERVATION_JOURS . ' days'))) ?>" data-rules="required|date_future|notsunday"><?= fb($errors, 'date_rdv') ?></div>
            <div class="col-md-6"><label for="heure_rdv" class="form-label">Créneau *</label>
                <select id="heure_rdv" name="heure_rdv" class="form-select<?= inv($errors, 'heure_rdv') ?>" data-rules="required" data-selected="<?= val($old, 'heure_rdv') ?>">
                    <option value="">— Choisir —</option>
                    <?php foreach ($creneaux as $h): ?><option <?= ($old['heure_rdv'] ?? '') === $h ? 'selected' : '' ?>><?= e($h) ?></option><?php endforeach; ?>
                </select><?= fb($errors, 'heure_rdv') ?>
                <div class="form-text" id="slots-info">Choisissez une date pour voir les créneaux libres.</div></div>
            <div class="col-12"><label for="motif" class="form-label">Motif de la consultation *</label>
                <textarea id="motif" name="motif" rows="3" class="form-control<?= inv($errors, 'motif') ?>" data-rules="required|min:5|max:255"><?= val($old, 'motif') ?></textarea><?= fb($errors, 'motif') ?></div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button class="btn btn-vv"><?= $mode === 'edit' ? 'Enregistrer' : 'Envoyer ma demande' ?></button>
            <a class="btn btn-vv-outline" href="<?= e(url('rendezvous', 'mesRdv')) ?>">Annuler</a>
        </div>
        <p class="small text-muted mt-3 mb-0">Rendez-vous de <?= DUREE_CRENEAU ?> min, du lundi au samedi, à réserver au moins <?= DELAI_MIN_RESERVATION_H ?> h à l'avance. Annulation gratuite jusqu'à <?= DELAI_ANNULATION_H ?> h avant.</p>
    </form>
</div>
