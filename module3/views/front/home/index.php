<section class="vv-hero"><div class="container">
    <div class="row align-items-center"><div class="col-lg-8">
        <h1 class="display-5 fw-bold">Prenez rendez-vous avec un professionnel de santé adapté à vos besoins</h1>
        <p class="lead mb-4"><?= (int) $nbPros ?> professionnels validés, avec information sur l'accessibilité de leur cabinet et disponibilités en temps réel.</p>
        <form class="row g-2" method="get" action="<?= e(url('professionnel')) ?>">
            <input type="hidden" name="c" value="professionnel">
            <div class="col-md-5"><label class="visually-hidden" for="q">Recherche</label><input id="q" type="search" name="q" class="form-control form-control-lg" placeholder="Nom ou spécialité…"></div>
            <div class="col-md-4"><label class="visually-hidden" for="ville">Ville</label>
                <select id="ville" name="ville" class="form-select form-select-lg"><option value="">Toutes les villes</option><?php foreach ($villes as $v): ?><option><?= e($v) ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3 d-grid"><button class="btn btn-vv btn-lg">Rechercher</button></div>
            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="accessible" value="1" id="acc"><label class="form-check-label" for="acc">Cabinet accessible uniquement (rampe, ascenseur)</label></div></div>
        </form>
    </div></div>
</div></section>

<section class="container py-5"><div class="row g-4 text-center">
    <div class="col-md-4"><div class="vv-card p-4"><i class="bi bi-search fs-1" style="color:var(--vv-teal)"></i><h3 class="h5 mt-2">1 · Je cherche</h3><p>Par spécialité, ville ou accessibilité du cabinet.</p></div></div>
    <div class="col-md-4"><div class="vv-card p-4"><i class="bi bi-calendar-check fs-1" style="color:var(--vv-teal)"></i><h3 class="h5 mt-2">2 · Je réserve</h3><p>Je choisis un créneau réellement libre.</p></div></div>
    <div class="col-md-4"><div class="vv-card p-4"><i class="bi bi-patch-check fs-1" style="color:var(--vv-teal)"></i><h3 class="h5 mt-2">3 · Je suis confirmé</h3><p>Le professionnel confirme ma demande.</p></div></div>
</div></section>
