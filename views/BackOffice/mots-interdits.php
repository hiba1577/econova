<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ModerationController.php';

exigerAdmin();
$controller = new ModerationController();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $action = $_POST['action'] ?? '';
    if ($action === 'ajouter') {
        $_SESSION['message'] = $controller->ajouterMot($_POST['mot'] ?? '', (int) ($_POST['points'] ?? 30)) ? 'Mot interdit ajouté.' : 'Impossible d’ajouter ce mot.';
    } elseif ($action === 'modifier') {
        $_SESSION['message'] = $controller->modifierMot((int) ($_POST['id'] ?? 0), $_POST['mot'] ?? '', (int) ($_POST['points'] ?? 30)) ? 'Mot modifié.' : 'Impossible de modifier ce mot.';
    } elseif ($action === 'supprimer') {
        $_SESSION['message'] = $controller->supprimerMot((int) ($_POST['id'] ?? 0)) ? 'Mot supprimé.' : 'Impossible de supprimer ce mot.';
    }
    header('Location: mots-interdits.php');
    exit;
}
$recherche = trim($_GET['q'] ?? '');
$mots = $controller->mots($recherche);
$titre = 'Mots interdits';
$menu = 'mots-interdits';
include __DIR__ . '/includes/header.php';
?>
<div class="card mb-4"><div class="card-body">
  <form method="post" class="row g-2 align-items-end">
    <?= champJeton() ?><input type="hidden" name="action" value="ajouter">
    <div class="col-md-5"><label class="form-label" for="mot">Mot ou expression</label><input id="mot" name="mot" class="form-control" maxlength="100" required></div>
    <div class="col-md-3"><label class="form-label" for="points">Points de spam</label><input id="points" name="points" type="number" min="1" max="100" value="30" class="form-control"></div>
    <div class="col-md-4"><button type="submit" class="btn btn-vivora w-100">Ajouter</button></div>
  </form>
</div></div>
<form method="get" class="mb-3"><div class="input-group"><input type="search" name="q" class="form-control" value="<?= htmlspecialchars($recherche) ?>" placeholder="Rechercher"><button class="btn btn-outline-secondary">Rechercher</button></div></form>
<div class="card"><div class="card-body p-0 table-responsive"><table class="table table-striped mb-0">
<thead><tr><th>Mot</th><th>Points</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($mots as $mot): ?>
<tr><td><?= htmlspecialchars($mot['mot']) ?></td><td><?= (int) $mot['points'] ?></td><td class="text-end">
<form method="post" class="d-inline"><input type="hidden" name="action" value="modifier"><?= champJeton() ?><input type="hidden" name="id" value="<?= (int) $mot['id'] ?>"><input type="text" name="mot" value="<?= htmlspecialchars($mot['mot']) ?>" maxlength="100" class="form-control form-control-sm d-inline-block" style="width:180px"><input type="number" name="points" value="<?= (int) $mot['points'] ?>" min="1" max="100" class="form-control form-control-sm d-inline-block" style="width:90px"><button class="btn btn-sm btn-outline-secondary">Modifier</button></form>
<form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette règle ?');"><?= champJeton() ?><input type="hidden" name="action" value="supprimer"><input type="hidden" name="id" value="<?= (int) $mot['id'] ?>"><button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
</td></tr>
<?php endforeach; ?>
</tbody></table></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
