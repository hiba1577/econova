// Bouton Pause du carrousel (main.js crée le Swiper au chargement de la page)
window.addEventListener('load', function () {
  var bloc = document.querySelector('.carrousel-publicites');
  if (!bloc) {
    return;
  }
  var element = bloc.querySelector('.swiper');
  var bouton = bloc.querySelector('[data-carrousel="pause"]');
  var texte = bloc.querySelector('[data-carrousel-texte]');
  var swiper = element.swiper;
  if (!swiper || !swiper.autoplay) {
    bouton.hidden = true;
    return;
  }

  function arreter(arret) {
    if (arret) {
      swiper.autoplay.stop();
    } else {
      swiper.autoplay.start();
    }
    bouton.setAttribute('aria-pressed', arret ? 'true' : 'false');
    bouton.querySelector('[aria-hidden]').textContent = arret ? '▶' : '⏸';
    texte.textContent = arret ? 'Relancer le défilement' : 'Mettre en pause le défilement';
  }

  bouton.addEventListener('click', function () {
    arreter(swiper.autoplay.running);
  });

  // Pas de défilement automatique si l'utilisateur préfère moins d'animations
  var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduit || document.documentElement.classList.contains('lecture-facile')) {
    arreter(true);
  }
});
