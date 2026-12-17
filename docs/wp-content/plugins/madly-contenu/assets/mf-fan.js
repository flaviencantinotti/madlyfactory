// Éventail de formules ([mf_formules]) : flèches, clavier, glisser à la souris ou au doigt.
// Sans ce script, les cartes forment une bande qui défile normalement.
(function () {
  'use strict';

  function borne(v, a, b) { return v < a ? a : (v > b ? b : v); }

  Array.prototype.forEach.call(document.querySelectorAll('.mf-eventail'), function (racine) {
    var fan = racine.querySelector('.mf-fan');
    var cmd = racine.querySelector('.mf-fan__cmd');
    if (!fan || !cmd) return;

    var cartes = Array.prototype.slice.call(fan.querySelectorAll('.mf-carte'));
    var n = cartes.length;
    if (n < 2) return;

    var prec = cmd.querySelector('[data-sens="-1"]');
    var suiv = cmd.querySelector('[data-sens="1"]');
    var compteur = cmd.querySelector('.mf-fan__compteur');
    var cur = borne(parseInt(fan.getAttribute('data-depart'), 10) || 0, 0, n - 1);
    var frac = cur;
    var bloque = false;

    racine.classList.add('mf-eventail--js');
    cmd.hidden = false;

    function place(f) {
      var largeur = cartes[0].offsetWidth;
      cartes.forEach(function (c, i) {
        var o = i - f, ab = Math.abs(o);
        c.style.transform = 'translateX(' + (o * largeur * 0.8).toFixed(1) + 'px) translateY(' + (ab * ab * 10).toFixed(1) + 'px) rotate(' + (o * 6).toFixed(2) + 'deg) scale(' + (1 - Math.min(ab, 2.5) * 0.055).toFixed(3) + ')';
        c.style.zIndex = String(30 - Math.round(ab * 3));
        c.style.filter = 'brightness(' + (1 - Math.min(ab, 2) * 0.2).toFixed(2) + ')';
      });
    }

    function etat() {
      cartes.forEach(function (c, i) {
        var actif = i === cur;
        c.setAttribute('aria-current', actif ? 'true' : 'false');
        Array.prototype.forEach.call(c.querySelectorAll('a'), function (a) { a.tabIndex = actif ? 0 : -1; });
      });
      compteur.textContent = (cur + 1) + ' / ' + n;
      prec.disabled = cur === 0;
      suiv.disabled = cur === n - 1;
    }

    function aller(i) { cur = borne(i, 0, n - 1); frac = cur; place(cur); etat(); }

    prec.addEventListener('click', function () { aller(cur - 1); });
    suiv.addEventListener('click', function () { aller(cur + 1); });
    fan.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') { aller(cur - 1); e.preventDefault(); }
      if (e.key === 'ArrowRight') { aller(cur + 1); e.preventDefault(); }
    });
    // Un clic sur une carte voisine la ramène au centre, sans suivre le lien qu'elle contient.
    fan.addEventListener('click', function (e) {
      if (bloque) return;
      var carte = e.target.closest('.mf-carte');
      if (carte) {
        var i = cartes.indexOf(carte);
        if (i !== cur) { aller(i); e.preventDefault(); }
      }
    });

    var x0 = 0, f0 = 0, deplace = false, appuye = false;
    fan.addEventListener('pointerdown', function (e) {
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      appuye = true; deplace = false; x0 = e.clientX; f0 = cur;
    });
    window.addEventListener('pointermove', function (e) {
      if (!appuye) return;
      var dx = e.clientX - x0;
      if (!deplace && Math.abs(dx) > 7) { deplace = true; fan.classList.add('mf-fan--glisse'); }
      if (deplace) {
        frac = borne(f0 - dx / (cartes[0].offsetWidth * 0.8), -0.3, n - 0.7);
        place(frac);
      }
    });
    window.addEventListener('pointerup', function () {
      if (!appuye) return;
      appuye = false;
      if (deplace) {
        fan.classList.remove('mf-fan--glisse');
        bloque = true;
        setTimeout(function () { bloque = false; }, 60);
        aller(Math.round(frac));
      }
    });
    window.addEventListener('resize', function () { place(frac); });
    aller(cur);
  });
})();
