/* Carte des zones.
   1. Les traits partent de la ville de départ et se dessinent au défilement, dans les deux sens.
   2. Chaque ville s'allume quand le tracé l'atteint.
   3. Survol, focus clavier ou toucher : le panneau donne le nom de la ville et la façon dont la borne arrive. */
(function () {
  'use strict';

  var racines = [].slice.call(document.querySelectorAll('.mf-geo'));
  if (!racines.length) return;

  var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var editeur = document.body.classList.contains('elementor-editor-active');
  var animees = [];

  function borne(v) { return v < 0 ? 0 : v > 1 ? 1 : v; }

  racines.forEach(function (racine) {
    var fig = racine.querySelector('.mf-geo__fig');
    var liens = [].slice.call(racine.querySelectorAll('.mf-lien'));
    var pts = [].slice.call(racine.querySelectorAll('.mf-pt'));
    var panneau = racine.querySelector('.mf-geo__panneau');
    var pNom = racine.querySelector('.mf-geo__nom');
    var pLigne = racine.querySelector('.mf-geo__ligne');
    var pTexte = racine.querySelector('.mf-geo__texte');
    if (!fig || !pts.length || !panneau) return;

    function dessine(p) {
      liens.forEach(function (l) {
        var a = parseFloat(l.getAttribute('data-a'));
        var b = parseFloat(l.getAttribute('data-b'));
        l.style.strokeDashoffset = 1 - borne((p - a) / (b - a));
      });
      pts.forEach(function (g) {
        g.classList.toggle('on', p >= parseFloat(g.getAttribute('data-t')));
      });
      racine.classList.toggle('dessinee', p > 0.85);
    }

    /* Une ville est choisie : on éclaire ses traits et on écrit sa fiche */
    function choisit(g) {
      pts.forEach(function (x) { x.classList.remove('actif'); });
      g.classList.add('actif');
      var nom = g.getAttribute('data-nom');
      liens.forEach(function (l) {
        l.classList.toggle('vers', l.getAttribute('data-e').split('|')[1] === nom);
      });
      pNom.textContent = nom;
      pLigne.textContent = g.getAttribute('data-ligne');
      pTexte.textContent = g.getAttribute('data-texte');
      panneau.className = 'mf-geo__panneau ' + g.getAttribute('data-type');
    }

    pts.forEach(function (g) {
      g.addEventListener('mouseenter', function () { choisit(g); });
      g.addEventListener('focus', function () { choisit(g); });
      g.addEventListener('click', function () { choisit(g); });
      g.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); choisit(g); }
      });
    });

    /* Au départ, la première ville de la liste est choisie : c'est le point de départ de la borne */
    choisit(pts[0]);

    if (reduit || editeur) {
      dessine(1);
      return;
    }

    racine.classList.add('mf-geo--anim');
    animees.push({ fig: fig, dessine: dessine });
  });

  if (!animees.length) return;

  var attente = false;
  function maj() {
    attente = false;
    var h = window.innerHeight;
    animees.forEach(function (a) {
      /* Le tracé commence quand la carte entre par le bas, et finit quand son haut atteint le quart supérieur de l'écran */
      var r = a.fig.getBoundingClientRect();
      a.dessine(borne((h * 0.92 - r.top) / (h * 0.68)));
    });
  }
  function demande() {
    if (!attente) { attente = true; window.requestAnimationFrame(maj); }
  }
  window.addEventListener('scroll', demande, { passive: true });
  window.addEventListener('resize', demande);
  maj();
})();
