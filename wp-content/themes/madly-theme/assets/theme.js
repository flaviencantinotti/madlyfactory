/* En-tête : sur les pages autres que l'accueil, la barre sombre est toujours visible.
   Sur l'accueil, accueil.js la fait apparaître quand on quitte la photo d'ouverture. */
(function () {
  var tete = document.getElementById('mt-tete');
  if (tete && !document.body.classList.contains('mt-accueil')) tete.classList.add('fond');
})();

/* Pop-up de l'offre de lancement.
   Une seule apparition par visite (mémoire de session, pas de cookie), après quelques secondes,
   jamais pendant qu'on remplit un champ. Echap, le fond et « Plus tard » le ferment. */
(function () {
  'use strict';
  var pop = document.getElementById('mt-pop');
  if (!pop) return;

  var CLE = 'mt-pop-vu';
  var DELAI = 9000;
  var boite = pop.querySelector('.mt-pop__boite');
  var racine = document.documentElement;
  var retour = null;

  function deja() {
    try { return window.sessionStorage.getItem(CLE) === '1'; } catch (e) { return false; }
  }
  function noter() {
    try { window.sessionStorage.setItem(CLE, '1'); } catch (e) { /* stockage refusé : tant pis */ }
  }
  if (deja()) return;

  function focalisables() {
    return Array.prototype.slice.call(pop.querySelectorAll('a[href], button:not([disabled])'));
  }

  function ouvrir() {
    var actif = document.activeElement;
    // Le visiteur écrit quelque part : on repousse, on ne l'interrompt pas.
    if (actif && /^(INPUT|TEXTAREA|SELECT)$/.test(actif.tagName)) {
      setTimeout(ouvrir, 5000);
      return;
    }
    retour = actif;
    pop.hidden = false;
    void pop.offsetWidth;
    pop.classList.add('ouvert');
    if (window.matchMedia('(min-width: 900px)').matches) racine.classList.add('mt-pop-ouvert');
    boite.focus({ preventScroll: true });
    document.addEventListener('keydown', clavier);
  }

  function fermer() {
    noter();
    pop.classList.remove('ouvert');
    racine.classList.remove('mt-pop-ouvert');
    document.removeEventListener('keydown', clavier);
    setTimeout(function () { pop.hidden = true; }, 350);
    if (retour && typeof retour.focus === 'function' && document.contains(retour)) {
      retour.focus({ preventScroll: true });
    }
  }

  function clavier(e) {
    if (e.key === 'Escape') {
      e.preventDefault();
      fermer();
      return;
    }
    if (e.key !== 'Tab') return;
    var liste = focalisables();
    if (!liste.length) return;
    var premier = liste[0];
    var dernier = liste[liste.length - 1];
    if (e.shiftKey && (document.activeElement === premier || document.activeElement === boite)) {
      e.preventDefault();
      dernier.focus();
    } else if (!e.shiftKey && document.activeElement === dernier) {
      e.preventDefault();
      premier.focus();
    }
  }

  Array.prototype.forEach.call(pop.querySelectorAll('[data-fermer]'), function (el) {
    el.addEventListener('click', function () {
      // Le bouton « Demander un devis » ferme la fenêtre et laisse le lien mener au formulaire :
      // le focus ne revient pas à l'ancien élément, puisque la page défile ailleurs.
      if (el.tagName === 'A') retour = null;
      fermer();
    });
  });

  setTimeout(ouvrir, DELAI);
})();

/* Questions fréquentes : une seule réponse ouverte à la fois. */
(function () {
  'use strict';
  var liste = document.querySelector('.mf-faq');
  if (!liste) return;
  var items = Array.prototype.slice.call(liste.querySelectorAll('details'));
  items.forEach(function (d) {
    d.addEventListener('toggle', function () {
      if (!d.open) return;
      items.forEach(function (a) { if (a !== d) a.open = false; });
    });
  });
})();