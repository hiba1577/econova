<div class="container py-5 text-center">
    <h1 class="display-4"><?= e(http_response_code()) ?></h1>
    <p class="lead"><?= e($title) ?></p>
    <?php if (http_response_code() === 403): ?>
        <a class="btn btn-primary" href="<?= e(APP_BASE_URL . '/views/FrontOffice/connexion.php') ?>">Se connecter avec un compte autorisé</a>
    <?php endif; ?>
    <a class="btn btn-outline-secondary" href="<?= e(url('home', 'index', [], 'front')) ?>">Retour à l'accueil</a>
</div>
