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
            <li><a href="avis.php">Avis des utilisateurs</a></li>
            <li><a href="inscription.php">Créer un compte</a></li>
            <li><a href="connexion.php">Connexion</a></li>
            <?php if (estConnecte()): ?>
              <li><a href="mon-profil.php">Mon profil</a></li>
            <?php endif; ?>
          </ul>
        </div>

        <div class="col-lg-3 col-md-3 footer-links">
          <h4>Nos services</h4>
          <ul>
            <li><a href="index.php#services">Profils et accessibilité</a></li>
            <li><a href="activites.php">Activités adaptées</a></li>
            <li><a href="rendez-vous.php?c=professionnel">Rendez-vous santé</a></li>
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

  <!-- ── Assistant IA Vivi ──────────────────────────────── -->
  <div class="vivi-widget" id="vivi-widget" role="complementary" aria-label="Assistant Vivora">

    <!-- Bubble button -->
    <button type="button"
            id="vivi-bubble"
            class="vivi-bubble"
            aria-label="Ouvrir l'assistant Vivi"
            aria-expanded="false"
            aria-controls="vivi-fenetre">
      <span aria-hidden="true">🤖</span>
      <span id="vivi-badge" class="vivi-badge" hidden aria-label="Nouveau message">1</span>
    </button>

    <!-- Chat window -->
    <div id="vivi-fenetre"
         class="vivi-fenetre"
         role="dialog"
         aria-label="Assistant Vivi"
         aria-modal="false"
         hidden>

      <!-- Header -->
      <div class="vivi-header">
        <span class="vivi-header__title">
          <span aria-hidden="true">🤖</span> Vivi — Assistante Vivora
        </span>
        <div class="vivi-header__actions">
          <button type="button" id="vivi-clear" class="vivi-btn-icon" aria-label="Effacer la conversation" title="Effacer">
            <i class="bi bi-trash" aria-hidden="true"></i>
          </button>
          <button type="button" id="vivi-close" class="vivi-btn-icon" aria-label="Fermer l'assistant" title="Fermer">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
          </button>
        </div>
      </div>

      <!-- Messages -->
      <div id="vivi-messages"
           class="vivi-messages"
           role="list"
           aria-live="polite"
           aria-label="Conversation avec Vivi"></div>

      <!-- Input -->
      <div class="vivi-saisie">
        <label for="vivi-input" class="visually-hidden">Votre message à Vivi</label>
        <input type="text"
               id="vivi-input"
               class="vivi-input"
               placeholder="Posez votre question…"
               maxlength="500"
               autocomplete="off"
               aria-label="Votre message">
        <button type="button" id="vivi-send" class="vivi-send" aria-label="Envoyer">
          <i class="bi bi-send" aria-hidden="true"></i>
        </button>
      </div>
    </div>
  </div>
  <!-- ── Fin Assistant IA Vivi ───────────────────────────── -->

  <style>
  /* ── Vivi widget ─────────────────────────────────────── */
  .vivi-widget {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 99998;
    font-family: var(--default-font, sans-serif);
  }
  .vivi-bubble {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    border: 3px solid #fff;
    background: var(--vivora-principal, #1F7A72);
    color: #fff;
    font-size: 26px;
    line-height: 1;
    cursor: pointer;
    box-shadow: 0 4px 16px rgba(0,0,0,.25);
    position: relative;
    transition: transform .2s;
  }
  .vivi-bubble:hover { transform: scale(1.08); background: var(--vivora-fonce, #123B3A); }
  .vivi-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    min-width: 18px;
    height: 18px;
    padding: 0 4px;
    border-radius: 9px;
    background: #b02a37;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    line-height: 18px;
    text-align: center;
    pointer-events: none;
  }
  .vivi-fenetre {
    position: absolute;
    bottom: 68px;
    right: 0;
    width: 340px;
    max-height: 480px;
    display: flex;
    flex-direction: column;
    background: #fff;
    border: 1px solid #d8e8e7;
    border-radius: 14px;
    box-shadow: 0 8px 32px rgba(18,59,58,.18);
    overflow: hidden;
  }
  @media (max-width: 400px) {
    .vivi-fenetre { width: calc(100vw - 40px); right: 0; }
  }
  .vivi-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: var(--vivora-fonce, #123B3A);
    color: #fff;
  }
  .vivi-header__title { font-size: .92rem; font-weight: 600; }
  .vivi-header__actions { display: flex; gap: 4px; }
  .vivi-btn-icon {
    background: transparent;
    border: none;
    color: rgba(255,255,255,.8);
    font-size: 1rem;
    padding: 4px 6px;
    border-radius: 6px;
    cursor: pointer;
    transition: color .15s;
  }
  .vivi-btn-icon:hover { color: #fff; }
  .vivi-messages {
    flex: 1;
    overflow-y: auto;
    padding: 12px;
    background: #f7faf9;
    display: flex;
    flex-direction: column;
    gap: 8px;
    scroll-behavior: smooth;
  }
  .vivi-msg {
    display: flex;
    align-items: flex-end;
    gap: 6px;
    max-width: 92%;
  }
  .vivi-msg--user  { align-self: flex-end; flex-direction: row-reverse; }
  .vivi-msg--assistant { align-self: flex-start; }
  .vivi-avatar { font-size: 18px; flex-shrink: 0; }
  .vivi-bubble-msg {
    padding: 8px 12px;
    border-radius: 12px;
    font-size: .88rem;
    line-height: 1.5;
    word-break: break-word;
  }
  .vivi-msg--assistant .vivi-bubble-msg {
    background: #fff;
    border: 1px solid #d8e8e7;
    color: #1a1a1a;
    border-bottom-left-radius: 4px;
  }
  .vivi-msg--user .vivi-bubble-msg {
    background: var(--vivora-principal, #1F7A72);
    color: #fff;
    border-bottom-right-radius: 4px;
  }
  .vivi-dots { display: inline-flex; gap: 3px; padding: 2px 0; }
  .vivi-dots span {
    width: 6px; height: 6px;
    border-radius: 50%;
    background: var(--vivora-clair, #7FCFC2);
    animation: vivi-dot 1.2s infinite ease-in-out;
  }
  .vivi-dots span:nth-child(2) { animation-delay: .2s; }
  .vivi-dots span:nth-child(3) { animation-delay: .4s; }
  @keyframes vivi-dot { 0%,80%,100%{transform:scale(.6);opacity:.5} 40%{transform:scale(1);opacity:1} }
  .vivi-saisie {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 8px 10px;
    border-top: 1px solid #e0ecea;
    background: #fff;
  }
  .vivi-input {
    flex: 1;
    border: 1px solid #c8dbd9;
    border-radius: 20px;
    padding: 7px 14px;
    font-size: .88rem;
    outline: none;
    transition: border-color .2s;
  }
  .vivi-input:focus { border-color: var(--vivora-principal, #1F7A72); }
  .vivi-send {
    width: 36px; height: 36px;
    border-radius: 50%;
    border: none;
    background: var(--vivora-principal, #1F7A72);
    color: #fff;
    font-size: 1rem;
    cursor: pointer;
    flex-shrink: 0;
    transition: background .2s;
  }
  .vivi-send:hover  { background: var(--vivora-fonce, #123B3A); }
  .vivi-send:disabled,
  .vivi-input:disabled { opacity: .5; cursor: not-allowed; }

  /* High-contrast mode overrides */
  html.contraste-fort .vivi-bubble   { background: #ffd60a; color: #000; border-color: #000; }
  html.contraste-fort .vivi-header   { background: #000; border-bottom: 2px solid #fff; }
  html.contraste-fort .vivi-fenetre  { background: #000; border: 2px solid #fff; color: #fff; }
  html.contraste-fort .vivi-messages { background: #000; }
  html.contraste-fort .vivi-msg--assistant .vivi-bubble-msg { background: #111; border-color: #fff; color: #fff; }
  html.contraste-fort .vivi-msg--user .vivi-bubble-msg      { background: #ffd60a; color: #000; }
  html.contraste-fort .vivi-saisie   { background: #000; border-color: #fff; }
  html.contraste-fort .vivi-input    { background: #000; color: #fff; border-color: #fff; }
  html.contraste-fort .vivi-send     { background: #ffd60a; color: #000; }
  html.contraste-fort .vivi-badge    { background: #ffd60a; color: #000; }

  @media print { .vivi-widget { display: none !important; } }

  /* ── Link buttons inside Vivi messages ──────────────── */
  .vivi-lien {
    display: inline-block;
    margin-top: 6px;
    padding: 5px 12px;
    background: var(--vivora-principal, #1F7A72);
    color: #fff !important;
    border-radius: 20px;
    font-size: .82rem;
    font-weight: 600;
    text-decoration: none !important;
    transition: background .2s;
  }
  .vivi-lien:hover { background: var(--vivora-fonce, #123B3A); color: #fff !important; }
  html.contraste-fort .vivi-lien          { background: #ffd60a; color: #000 !important; }
  html.contraste-fort .vivi-lien:hover    { background: #fff;    color: #000 !important; }

  /* ── Push scroll-top button above Vivi bubble ───────── */
  /* Medilab default: right:15px bottom:15px             */
  /* Vivi bubble:    right:20px bottom:20px h=56px       */
  /* So move scroll-top to bottom: 20 + 56 + 10 = 86px  */
  .scroll-top { bottom: 86px !important; right: 20px !important; }
  </style>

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
  <script src="assets/js/chat.js"></script>

</body>

</html>
