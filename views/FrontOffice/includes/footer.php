  </main>

  <footer id="footer" class="footer light-background">

    <div class="container footer-top">
      <div class="row gy-4">
        <div class="col-lg-4 col-md-6 footer-about">
          <a href="index.php" class="logo d-flex align-items-center">
            <span class="sitename">Vivora</span>
          </a>
          <div class="footer-contact pt-3">
            <p>Esprit, Ariana</p>
            <p>Tunisie</p>
            <p class="mt-3"><strong>Téléphone :</strong> <span>+216 71 000 000</span></p>
            <p><strong>E-mail :</strong> <span>contact@vivora.tn</span></p>
          </div>
        </div>

        <div class="col-lg-2 col-md-3 footer-links">
          <h4>Liens utiles</h4>
          <ul>
            <li><a href="index.php">Accueil</a></li>
            <li><a href="partenaires.php">Partenaires</a></li>
            <li><a href="inscription.php">Créer un compte</a></li>
            <li><a href="connexion.php">Connexion</a></li>
            <li><a href="mon-profil.php">Mon profil</a></li>
          </ul>
        </div>

        <div class="col-lg-3 col-md-3 footer-links">
          <h4>Nos services</h4>
          <ul>
            <li><a href="index.php#services">Profils et accessibilité</a></li>
            <li><a href="activites.php">Activités adaptées</a></li>
            <li><a href="index.php#services">Rendez-vous</a></li>
            <li><a href="lieux.php">Lieux et événements</a></li>
            <li><a href="articles.php">Conseils et communauté</a></li>
          </ul>
        </div>

        <div class="col-lg-3 col-md-3 footer-links">
          <h4>Groupe Econova</h4>
          <ul>
            <li>Classe 2A9</li>
            <li>Esprit 2026-2027</li>
            <li>Projet Technologies Web</li>
          </ul>
        </div>
      </div>
    </div>

    <div class="container copyright text-center mt-4">
      <p>© <span>Copyright</span> <strong class="px-1 sitename">Vivora</strong> <span>Tous droits réservés</span></p>
      <div class="credits">
        Template <a href="https://bootstrapmade.com/">BootstrapMade</a>
      </div>
    </div>

  </footer>

  <div class="assistant-vivora" id="assistant-vivora">
    <button type="button" class="assistant-vivora-toggle" id="assistant-vivora-toggle" aria-expanded="false" aria-controls="assistant-vivora-panel">
      <span aria-hidden="true">✦</span> Assistant Vivora
    </button>
    <section class="assistant-vivora-panel" id="assistant-vivora-panel" aria-labelledby="assistant-vivora-title" hidden>
      <header class="assistant-vivora-header">
        <div><h2 id="assistant-vivora-title">Assistant Vivora</h2><p>Une question sur les services du site ?</p></div>
        <button type="button" class="assistant-vivora-close" aria-label="Fermer l’assistant">×</button>
      </header>
      <div class="assistant-vivora-messages" id="assistant-vivora-messages" role="log" aria-live="polite" aria-relevant="additions text"></div>
      <form id="assistant-vivora-form" class="assistant-vivora-form" action="assistant-api.php" method="post">
        <?= champJeton() ?>
        <label for="assistant-vivora-question">Votre question</label>
        <textarea id="assistant-vivora-question" name="question" rows="3" maxlength="1000" required placeholder="Ex. Où trouver une activité accessible ?"></textarea>
        <p class="assistant-vivora-privacy">N’indiquez pas de coordonnées ni d’informations personnelles.</p>
        <button type="submit" class="btn btn-vivora">Envoyer</button>
      </form>
    </section>
  </div>
  <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center" aria-label="Remonter en haut de la page"><i class="bi bi-arrow-up-short" aria-hidden="true"></i></a>

  <div id="preloader"></div>

  <div class="barre-accessibilite" id="barre-accessibilite">
    <button type="button" class="bouton-accessibilite" aria-expanded="false" aria-controls="panneau-accessibilite" aria-label="Options d'accessibilité">
      <span aria-hidden="true">♿</span>
    </button>
    <div class="panneau-accessibilite" id="panneau-accessibilite" role="group" aria-labelledby="titre-accessibilite" hidden>
      <h2 class="h6" id="titre-accessibilite">Accessibilité</h2>
      <div class="ligne-taille" role="group" aria-label="Taille du texte">
        <button type="button" data-action="moins" aria-label="Réduire la taille du texte">A−</button>
        <span data-taille aria-live="polite">Normal</span>
        <button type="button" data-action="plus" aria-label="Agrandir la taille du texte">A+</button>
      </div>
      <button type="button" class="option-accessibilite" data-option="contraste_fort" aria-pressed="false"><i class="bi bi-circle-half" aria-hidden="true"></i> Contraste fort</button>
      <button type="button" class="option-accessibilite" data-option="lecture_facile" aria-pressed="false"><i class="bi bi-book" aria-hidden="true"></i> Lecture facile</button>
      <button type="button" class="option-accessibilite" data-option="police_dyslexie" aria-pressed="false"><i class="bi bi-fonts" aria-hidden="true"></i> Police dyslexie</button>
      <button type="button" class="option-accessibilite" data-option="surligner_liens" aria-pressed="false"><i class="bi bi-link-45deg" aria-hidden="true"></i> Surligner les liens</button>
      <button type="button" class="option-accessibilite" data-option="grand_curseur" aria-pressed="false"><i class="bi bi-cursor" aria-hidden="true"></i> Curseur agrandi</button>
      <button type="button" class="reinitialiser-accessibilite" data-action="reinitialiser"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Réinitialiser</button>
      <p class="statut-accessibilite" data-statut aria-live="polite"><?= $connecte ? 'Vos choix sont enregistrés dans votre profil.' : 'Vos choix sont gardés sur cet appareil.' ?></p>
    </div>
  </div>

  <script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
  <script src="assets/vendor/aos/aos.js"></script>
  <script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
  <script src="assets/vendor/purecounter/purecounter_vanilla.js"></script>
  <script src="assets/vendor/swiper/swiper-bundle.min.js"></script>
  <script src="assets/js/main.js"></script>
  <script src="assets/js/validation.js"></script>
<?php foreach (($jsPage ?? []) as $js): ?>
  <script src="<?= htmlspecialchars($js) ?>"></script>
<?php endforeach; ?>
  <script src="assets/js/lecture-vocale.js"></script>
  <script src="assets/js/carrousel.js"></script>
  <script src="assets/js/mot-de-passe.js"></script>
  <script src="assets/js/photo.js"></script>

  <script src="assets/js/assistant-vivora.js"></script>
</body>

</html>
