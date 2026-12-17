/* Accueil : mouvements liés au défilement.
   Rien n'est bloqué si ce script échoue : le contenu reste lisible. Tout est coupé si le visiteur demande moins d'animations. */
(function () {
  'use strict';

  var racine = document.documentElement;
  var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var mqGrand = window.matchMedia('(min-width: 900px)');

  function q(s, c) { return (c || document).querySelector(s); }
  function qa(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }
  function borne(v, a, b) { return v < a ? a : (v > b ? b : v); }
  function mixe(a, b, t) { return a + (b - a) * t; }
  function sortie(t) { return 1 - Math.pow(1 - t, 3); }
  // Dans Elementor, le texte d'un titre est dans l'élément « elementor-heading-title » du widget.
  function cible(el) { return q('.elementor-heading-title', el) || el; }

  var vh = window.innerHeight;
  var actif = mqGrand.matches && !reduit;

  /* 1. Rideau d'ouverture : les pans s'écartent, puis le titre se lève */
  var titreHero = q('.mt-hero .mt-mots');
  function ouvrir() {
    if (racine.classList.contains('mt-ouvert')) return;
    racine.classList.add('mt-ouvert');
    setTimeout(function () { racine.classList.add('mt-fini'); }, 2300);
    setTimeout(function () { if (titreHero) titreHero.classList.add('mt-voit'); }, 950);
  }
  if (reduit) {
    racine.classList.add('mt-ouvert', 'mt-fini');
    if (titreHero) titreHero.classList.add('mt-voit');
  } else {
    var polices = (document.fonts && document.fonts.ready) || Promise.resolve();
    Promise.all([polices, new Promise(function (r) { setTimeout(r, 1000); })]).then(ouvrir);
    setTimeout(ouvrir, 3000);
  }

  /* 2. Titres découpés en mots, qui se lèvent quand ils entrent à l'écran */
  qa('.mt-mots').forEach(function (el) {
    var t = cible(el);
    var texte = t.textContent.trim().replace(/\s+/g, ' ');
    t.setAttribute('aria-label', texte);
    t.textContent = '';
    texte.split(' ').forEach(function (m, i, tous) {
      var o = document.createElement('span');
      o.className = 'mt-mot';
      o.setAttribute('aria-hidden', 'true');
      var n = document.createElement('span');
      n.className = 'mt-mot-i';
      n.style.setProperty('--i', i);
      n.textContent = m;
      o.appendChild(n);
      t.appendChild(o);
      if (i < tous.length - 1) t.appendChild(document.createTextNode(' '));
    });
  });
  var obs = 'IntersectionObserver' in window ? new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      if (e.isIntersecting) { e.target.classList.add('mt-voit'); obs.unobserve(e.target); }
    });
  }, { threshold: 0.3, rootMargin: '0px 0px -6% 0px' }) : null;
  qa('.mt-mots').forEach(function (el) {
    if (el.closest('.mt-hero')) return;
    if (obs && !reduit) obs.observe(el); else el.classList.add('mt-voit');
  });

  /* 3. Phrase qui se remplit mot après mot pendant le défilement */
  var remplis = qa('.mt-fill').map(function (el) {
    var t = cible(el);
    var mots = t.textContent.trim().replace(/\s+/g, ' ').split(' ');
    t.textContent = '';
    return mots.map(function (m, i) {
      var s = document.createElement('span');
      s.className = 'mt-fw';
      s.textContent = m;
      t.appendChild(s);
      if (i < mots.length - 1) t.appendChild(document.createTextNode(' '));
      return s;
    });
  });

  /* 4. Parallaxe de la photo des zones, avec un léger retard */
  var parallaxes = qa('.mt-photo-ville').map(function (el) {
    return { el: el, boite: el.parentElement, s: -0.18, v: 0, init: false };
  });

  /* 5. Ouverture de la photo des options, liée au défilement */
  var clips = qa('.mt-ouvre').map(function (el) { return { el: el, v: 0, init: false }; });

  /* 6. Scène de la fabrication : la bande sort de la fente */
  var sceneBande = q('.mt-scene-bande');

  /* 7. Scène du trajet : le chemin se dessine, la borne avance */
  function court(titre) {
    var t = titre.replace(/^(Votre|Vos|La|Le|Les|L['’])\s*/i, '');
    return t.charAt(0).toUpperCase() + t.slice(1);
  }
  var trajet = (function () {
    var el = q('.mt-scene-trajet');
    if (!el) return null;
    var chemin = q('.mt-chemin', el), borneEl = q('.mt-borne', el), zone = q('.mt-trajet-zone', el);
    var liste = qa('.mt-etapes li', el);
    if (!chemin || !borneEl || !zone || liste.length < 2) return null;

    var items = liste.map(function (li) {
      var b = q('strong, b', li), p = q('p', li);
      var titre = b ? b.textContent.trim() : '';
      return { court: court(titre), titre: titre, texte: p ? p.textContent.trim() : '' };
    });
    var txt = document.createElement('div');
    txt.className = 'mt-etape-txt';
    txt.setAttribute('aria-hidden', 'true');
    txt.appendChild(document.createElement('h3'));
    txt.appendChild(document.createElement('p'));
    zone.parentNode.insertBefore(txt, zone.nextSibling);

    var L = chemin.getTotalLength();
    chemin.style.strokeDasharray = L;
    chemin.style.strokeDashoffset = L;
    var stops = items.map(function (it, i) {
      var pt = chemin.getPointAtLength(L * i / (items.length - 1));
      var s = document.createElement('span');
      s.className = 'mt-stop';
      s.style.left = (pt.x / 1200 * 100) + '%';
      s.style.top = (pt.y / 440 * 100) + '%';
      var n = document.createElement('span'); n.textContent = String(i + 1);
      var e = document.createElement('em'); e.textContent = it.court;
      s.appendChild(n); s.appendChild(e);
      zone.appendChild(s);
      return s;
    });
    var courant = -1;
    function maj(p) {
      var f = borne(p / 0.9, 0, 1);
      chemin.style.strokeDashoffset = (L * (1 - f)).toFixed(1);
      var pt = chemin.getPointAtLength(L * f);
      borneEl.setAttribute('transform', 'translate(' + pt.x.toFixed(1) + ' ' + pt.y.toFixed(1) + ')');
      var a = Math.min(items.length - 1, Math.floor(f * (items.length - 1) + 0.3));
      stops.forEach(function (s, i) {
        s.classList.toggle('passe', i < a);
        s.classList.toggle('actif', i === a);
      });
      if (a !== courant) {
        courant = a;
        q('h3', txt).textContent = items[a].titre;
        q('p', txt).textContent = items[a].texte;
        txt.classList.remove('on'); void txt.offsetWidth; txt.classList.add('on');
      }
    }
    maj(0);
    return { el: el, maj: maj, p: 0 };
  })();

  /* Boucle d'animation.
     Elle ne tourne que pendant un défilement ou tant qu'un mouvement n'a pas rattrapé sa cible, puis s'arrête.
     À chaque image, toutes les mesures sont lues d'abord, puis tous les styles sont écrits : le navigateur ne recalcule la mise en page qu'une fois. */
  var hero = q('.mt-hero'), tete = q('#mt-tete'), progres = q('#mt-progres');
  var ctaHero = q('.mt-hero__bas .mt-btn'), feuille1 = q('.mt-feuille');
  var hp = 0, yPrec = -1, attente = false;

  function avancement(r) {
    var total = r.height - vh;
    return total > 0 ? borne(-r.top / total, 0, 1) : 0;
  }

  // Rapproche une valeur de sa cible. Renvoie la cible dès que l'écart devient invisible, sinon note qu'il reste du mouvement.
  var reste = false;
  function suit(v, cible, k) {
    var n = mixe(v, cible, k);
    if (Math.abs(n - cible) < 0.0006) return cible;
    reste = true;
    return n;
  }

  function modes() {
    vh = window.innerHeight;
    actif = mqGrand.matches && !reduit;
    racine.classList.toggle('mt-anime', actif);
    if (!actif) {
      if (sceneBande) sceneBande.style.setProperty('--sp', '1');
      remplis.forEach(function (ws) { ws.forEach(function (w) { w.style.opacity = '1'; }); });
    }
    planifier();
  }

  function planifier() {
    if (attente) return;
    attente = true;
    window.requestAnimationFrame(image);
  }

  function image() {
    attente = false;
    reste = false;
    var y = window.scrollY;
    var defile = y !== yPrec;
    yPrec = y;

    /* Lectures */
    var rb = (tete && ctaHero) ? ctaHero.getBoundingClientRect() : null;
    var rf = (rb && feuille1) ? feuille1.getBoundingClientRect() : null;
    var hauteur = progres ? racine.scrollHeight - vh : 0;
    var rParallaxes = reduit ? [] : parallaxes.map(function (p) { return p.boite.getBoundingClientRect(); });
    var rClips = reduit ? [] : clips.map(function (c) { return c.el.getBoundingClientRect(); });
    var rBande = (actif && sceneBande) ? sceneBande.getBoundingClientRect() : null;
    var rTrajet = (actif && trajet) ? trajet.el.getBoundingClientRect() : null;

    /* Écritures */
    if (hero) {
      var visee = borne(y / vh, 0, 1);
      hp = suit(hp, visee, 0.14);
      hero.style.setProperty('--hp', hp.toFixed(4));
    }
    if (tete) tete.classList.toggle('fond', y > vh * 0.7);
    if (rb) {
      /* Le bouton de l'en-tête se montre dès que celui de l'ouverture n'est plus visible (sorti de l'écran, ou recouvert par la première feuille). */
      var couvert = rf && rf.top < rb.top + rb.height * 0.4;
      tete.classList.toggle('cta', !(rb.bottom > 90 && rb.top < vh && !couvert));
    }
    if (progres) {
      progres.style.transform = 'scaleX(' + (hauteur > 0 ? borne(y / hauteur, 0, 1) : 0).toFixed(4) + ')';
    }

    parallaxes.forEach(function (p, i) {
      var r = rParallaxes[i];
      if (!r || r.bottom < -400 || r.top > vh + 400) return;
      var cible = -(r.top + r.height / 2 - vh / 2) * p.s;
      p.v = p.init ? suit(p.v, cible, 0.12) : cible;
      p.init = true;
      p.el.style.translate = '0 ' + p.v.toFixed(1) + 'px';
    });
    clips.forEach(function (c, i) {
      var r = rClips[i];
      if (!r) return;
      var cible = sortie(borne((vh * 0.95 - r.top) / (vh * 0.8), 0, 1));
      c.v = c.init ? suit(c.v, cible, 0.12) : cible;
      c.init = true;
      c.el.style.setProperty('--cp', c.v.toFixed(4));
    });

    if (rBande) {
      var pt = avancement(rBande);
      sceneBande._p = sceneBande._p === undefined ? pt : suit(sceneBande._p, pt, 0.12);
      var p = sceneBande._p;
      sceneBande.style.setProperty('--sp', sortie(borne(p * 1.3, 0, 1)).toFixed(4));
      remplis.forEach(function (ws) {
        var k = borne((p - 0.04) / 0.78, 0, 1) * ws.length;
        ws.forEach(function (w, i) { w.style.opacity = (0.2 + 0.8 * borne(k - i, 0, 1)).toFixed(2); });
      });
    }
    if (rTrajet) {
      trajet.p = suit(trajet.p, avancement(rTrajet), 0.12);
      trajet.maj(trajet.p);
    }

    if (defile || reste) planifier();
  }

  window.addEventListener('resize', modes);
  window.addEventListener('scroll', planifier, { passive: true });
  modes();
})();
