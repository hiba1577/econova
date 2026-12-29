<?php
require_once __DIR__ . '/../../session.php';
require_once __DIR__ . '/../../controllers/ArticleController.php';
require_once __DIR__ . '/../../controllers/HashtagController.php';

exigerConnexion();
$articleController = new ArticleController();
if (!$articleController->peutPublier($_SESSION['user'])) {
    http_response_code(403);
    include __DIR__ . '/../erreur-403.php';
    exit;
}

$brouillon = $_SESSION['brouillon_article'] ?? ['titre' => '', 'contenu' => ''];
$erreurs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierFormulaire();
    $brouillon = ['titre' => trim($_POST['titre'] ?? ''), 'contenu' => trim($_POST['contenu'] ?? '')];
    $erreurs = $articleController->valider($brouillon);
    if (empty($erreurs)) {
        $categorie = trim($_POST['categorie'] ?? 'General');
        $statut = 'visible';
        $dateProgrammee = null;
        if (isset($_POST['brouillon'])) {
            $statut = 'brouillon';
        } elseif (isset($_POST['programmer'])) {
            $date = trim($_POST['date_programmee'] ?? '');
            $timestamp = strtotime($date);
            if ($date === '' || $timestamp === false || $timestamp <= time()) {
                $erreurs['date_programmee'] = 'Choisissez une date future valide.';
            } else {
                $statut = 'programme';
                $dateProgrammee = date('Y-m-d H:i:s', $timestamp);
            }
        }
    }
    if (empty($erreurs)) {
        $id = $articleController->enregistrerPublicationAvancee(
            $_SESSION['user']['id'],
            $brouillon['titre'],
            $brouillon['contenu'],
            $categorie,
            $statut,
            $dateProgrammee
        );
        if ($id) {
            (new HashtagController())->synchroniser($id, $brouillon['contenu'], preg_split('/[\s,]+/', trim($_POST['hashtags'] ?? ''), -1, PREG_SPLIT_NO_EMPTY));
            unset($_SESSION['brouillon_article']);
            unset($_SESSION['brouillon_auto_id']);
            if ($statut === 'brouillon') {
                $_SESSION['message'] = 'Brouillon enregistré.';
                header('Location: mes-brouillons.php');
            } elseif ($statut === 'programme') {
                $_SESSION['message'] = 'Publication programmée avec succès.';
                header('Location: mes-articles.php');
            } else {
                $_SESSION['message'] = 'Article publié avec succès.';
                header('Location: article-detail.php?id=' . $id);
            }
            exit;
        }
        $erreurs['general'] = 'Impossible de publier l’article.';
    }
    $_SESSION['brouillon_article'] = $brouillon;
}

$titre = 'Publier un article';
$sousTitre = 'Partagez une information utile avec la communauté';
$pageActive = 'communaute';
include __DIR__ . '/includes/header.php';
?>
    <section class="section">
      <div class="container">
        <form method="post" action="article-ajout.php" novalidate class="col-lg-8 mx-auto">
          <?= champJeton() ?>
          <input type="hidden" id="brouillon-auto-id" name="brouillon_auto_id" value="<?= (int) ($_SESSION['brouillon_auto_id'] ?? 0) ?>">
          <?php if (!empty($erreurs['general'])): ?><div class="alert alert-danger"><?= htmlspecialchars($erreurs['general']) ?></div><?php endif; ?>
          <div class="mb-3">
            <label for="titre" class="form-label">Titre</label>
            <input id="titre" name="titre" type="text" class="form-control <?= isset($erreurs['titre']) ? 'is-invalid' : '' ?>"
              value="<?= htmlspecialchars($brouillon['titre']) ?>" data-regle="texte" data-min="5" data-max="150">
            <?php if (isset($erreurs['titre'])): ?><div class="invalid-feedback"><?= htmlspecialchars($erreurs['titre']) ?></div><?php endif; ?>
          </div>
          <div class="mb-3">
            <label for="contenu-saisie" class="form-label">Contenu</label>
            <textarea id="contenu-saisie" name="contenu" class="form-control <?= isset($erreurs['contenu']) ? 'is-invalid' : '' ?>" rows="10"
              data-regle="texte" data-min="30" data-max="10000" data-compteur="10000"><?= htmlspecialchars($brouillon['contenu']) ?></textarea>
            <?php if (isset($erreurs['contenu'])): ?><div class="invalid-feedback"><?= htmlspecialchars($erreurs['contenu']) ?></div><?php endif; ?>
          </div>
          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="categorie" class="form-label">Catégorie</label>
              <select id="categorie" name="categorie" class="form-select">
                <?php foreach (['General','Santé','Conseils','Nutrition','Bien-être','Prévention','Communauté'] as $categorie): ?>
                  <option value="<?= htmlspecialchars($categorie) ?>" <?= (($_POST['categorie'] ?? 'General') === $categorie) ? 'selected' : '' ?>><?= htmlspecialchars($categorie) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label for="hashtags" class="form-label">Hashtags (séparés par des espaces)</label>
              <input id="hashtags" name="hashtags" type="text" class="form-control" value="<?= htmlspecialchars($_POST['hashtags'] ?? '') ?>" placeholder="#Santé #Conseils">
            </div>
          </div>
          <div class="mb-3">
            <label for="date_programmee" class="form-label">Date de programmation</label>
            <input id="date_programmee" name="date_programmee" type="datetime-local" class="form-control <?= isset($erreurs['date_programmee']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($_POST['date_programmee'] ?? '') ?>">
            <?php if (isset($erreurs['date_programmee'])): ?><div class="invalid-feedback"><?= htmlspecialchars($erreurs['date_programmee']) ?></div><?php endif; ?>
          </div>
          <button type="submit" name="publier" value="1" class="btn btn-vivora">Publier</button>
          <button type="submit" name="brouillon" value="1" class="btn btn-outline-secondary">Enregistrer comme brouillon</button>
          <button type="submit" name="programmer" value="1" class="btn btn-outline-vivora">Programmer</button>
          <a href="mes-articles.php" class="btn btn-outline-secondary">Mes articles</a>
        </form>
      </div>
    </section>
<script>
(function () {
  const titre = document.getElementById('titre');
  const contenu = document.getElementById('contenu-saisie');
  const categorie = document.getElementById('categorie');
  const hashtags = document.getElementById('hashtags');
  const idChamp = document.getElementById('brouillon-auto-id');
  if (!titre || !contenu) return;
  let timer = null;
  function sauvegarder() {
    const donnees = new FormData();
    donnees.append('jeton', <?= json_encode(creerJeton(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
    donnees.append('titre', titre.value);
    donnees.append('contenu', contenu.value);
    donnees.append('categorie', categorie ? categorie.value : 'General');
    donnees.append('hashtags', hashtags ? hashtags.value : '');
    donnees.append('id', idChamp ? idChamp.value : '0');
    fetch('brouillon-autosave.php', {method:'POST', body:donnees, headers:{'X-Requested-With':'XMLHttpRequest'}})
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.success && idChamp) idChamp.value = data.id;
      })
      .catch(function () {});
  }
  [titre, contenu, categorie, hashtags].forEach(function (champ) {
    if (!champ) return;
    champ.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(sauvegarder, 1200);
    });
  });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
