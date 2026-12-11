// Hero toggle: switches the highlight colour, the category chips and the search target
// between the two skill groups, "Technical" and "Non-technical".
document.addEventListener('DOMContentLoaded', function () {
  var hero = document.querySelector('[data-hero]');
  if (!hero) return;
  var buttons = hero.querySelectorAll('[data-mode-btn]');
  var groupInput = hero.querySelector('[data-hero-group]');
  buttons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var mode = btn.getAttribute('data-mode-btn');
      hero.setAttribute('data-mode', mode);
      buttons.forEach(function (b) {
        var on = b === btn;
        b.classList.toggle('is-active', on);
        b.setAttribute('aria-selected', on ? 'true' : 'false');
      });
      hero.querySelectorAll('[data-cats]').forEach(function (g) { g.hidden = g.getAttribute('data-cats') !== mode; });
      if (groupInput) groupInput.value = mode;
    });
  });
});

var GM_REDUCED = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Scroll reveal: anything with data-reveal fades and slides in once it enters the screen.
document.addEventListener('DOMContentLoaded', function () {
  var items = document.querySelectorAll('[data-reveal]');
  if (!items.length) return;
  if (GM_REDUCED || !('IntersectionObserver' in window)) { items.forEach(function (el) { el.classList.add('is-in'); }); return; }
  document.documentElement.classList.add('reveal-ready');
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); } });
  }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
  items.forEach(function (el) { io.observe(el); });
});

// Floating icons and cards in the hero drift gently with the mouse (parallax).
document.addEventListener('DOMContentLoaded', function () {
  var hero = document.querySelector('[data-hero]');
  if (!hero || GM_REDUCED || window.matchMedia('(hover: none)').matches) return;
  var layers = hero.querySelectorAll('[data-depth]'), raf = null, mx = 0, my = 0;
  hero.addEventListener('mousemove', function (e) {
    var r = hero.getBoundingClientRect();
    mx = (e.clientX - r.left) / r.width - 0.5; my = (e.clientY - r.top) / r.height - 0.5;
    if (!raf) raf = requestAnimationFrame(function () {
      layers.forEach(function (l) { var d = parseFloat(l.getAttribute('data-depth')) || 0.3; l.style.translate = (mx * d * -40) + 'px ' + (my * d * -30) + 'px'; });
      raf = null;
    });
  });
  hero.addEventListener('mouseleave', function () { layers.forEach(function (l) { l.style.translate = ''; }); });
});

// Numbers in the hero count up from zero when the page opens.
document.addEventListener('DOMContentLoaded', function () {
  if (GM_REDUCED) return;
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var end = parseInt(el.getAttribute('data-count'), 10) || 0, t0 = null;
    function step(t) { if (!t0) t0 = t; var p = Math.min(1, (t - t0) / 1200); el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3))).toLocaleString('en-IN') + (p === 1 && end > 9 ? '+' : ''); if (p < 1) requestAnimationFrame(step); }
    requestAnimationFrame(step);
  });
});

// Cards with data-tilt lean slightly towards the mouse.
document.addEventListener('DOMContentLoaded', function () {
  if (GM_REDUCED || window.matchMedia('(hover: none)').matches) return;
  document.querySelectorAll('[data-tilt]').forEach(function (card) {
    card.addEventListener('mousemove', function (e) {
      var r = card.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - 0.5, y = (e.clientY - r.top) / r.height - 0.5;
      card.style.transform = 'perspective(900px) rotateY(' + (x * 5) + 'deg) rotateX(' + (y * -5) + 'deg) translateY(-4px)';
    });
    card.addEventListener('mouseleave', function () { card.style.transform = ''; });
  });
});

// How it works: the steps play by themselves (a highlight and a progress line move from step to step).
// Hovering pauses it; clicking a step jumps to it; the tabs switch between customers and providers.
document.addEventListener('DOMContentLoaded', function () {
  var flows = document.querySelectorAll('[data-how-flow]');
  if (!flows.length) return;
  var DELAY = 3800, timer = null, current = null;
  function show(flow, i) {
    var cards = flow.querySelectorAll('[data-step]'), n = cards.length;
    i = ((i % n) + n) % n;
    flow.setAttribute('data-active', i);
    cards.forEach(function (c, k) { c.classList.toggle('is-active', k === i); c.classList.toggle('is-done', k < i); });
    flow.querySelectorAll('[data-panel]').forEach(function (p, k) { p.classList.toggle('is-active', k === i); });
    flow.style.setProperty('--progress', n > 1 ? i / (n - 1) : 1);
    flow.style.setProperty('--delay', DELAY + 'ms');
  }
  function play(flow) {
    clearInterval(timer); current = flow;
    if (GM_REDUCED) return;
    flow.classList.add('is-playing');
    timer = setInterval(function () { show(flow, (parseInt(flow.getAttribute('data-active'), 10) || 0) + 1); }, DELAY);
  }
  function pause(flow) { clearInterval(timer); flow.classList.remove('is-playing'); }
  flows.forEach(function (flow) {
    show(flow, 0);
    flow.querySelectorAll('[data-step]').forEach(function (c, k) {
      var b = c.querySelector('.how-card-btn');
      b.addEventListener('click', function () { show(flow, k); play(flow); });
      b.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); show(flow, k); play(flow); } });
    });
    flow.addEventListener('mouseenter', function () { pause(flow); });
    flow.addEventListener('mouseleave', function () { if (!flow.hidden) play(flow); });
  });
  document.querySelectorAll('[data-how-tab]').forEach(function (tab) {
    tab.addEventListener('click', function () {
      var key = tab.getAttribute('data-how-tab');
      document.querySelectorAll('[data-how-tab]').forEach(function (t) { var on = t === tab; t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
      flows.forEach(function (f) { f.hidden = f.getAttribute('data-how-flow') !== key; if (!f.hidden) { show(f, 0); f.querySelectorAll('[data-reveal]').forEach(function (el) { el.classList.add('is-in'); }); play(f); } });
    });
  });
  // Start playing once the steps are on screen.
  var first = flows[0];
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { play(first); io.disconnect(); } }, { threshold: 0.3 });
    io.observe(first);
  } else play(first);
});

// Mobile nav: shows/hides the main nav as a dropdown on small screens.
// On wider screens the CSS keeps .main-nav visible and this toggle
// button hidden, so this code simply does nothing there.
document.addEventListener('DOMContentLoaded', function () {
  const toggle = document.querySelector('[data-nav-toggle]');
  const nav = document.querySelector('[data-nav]');
  if (!toggle || !nav) return;

  toggle.addEventListener('click', function () {
    const isOpen = nav.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  });

  // Close the menu automatically once a link inside it is clicked,
  // so navigating doesn't leave the dropdown stuck open.
  nav.querySelectorAll('a').forEach(function (link) {
    link.addEventListener('click', function () {
      nav.classList.remove('is-open');
      toggle.setAttribute('aria-expanded', 'false');
    });
  });
});

// Light / dark theme switch, remembered in the browser.
document.addEventListener('DOMContentLoaded', function () {
  var btn = document.querySelector('[data-theme-toggle]');
  if (!btn) return;
  btn.addEventListener('click', function () {
    var cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', cur);
    try { localStorage.setItem('gm-theme', cur); } catch (e) {}
  });
});

// Live total on the gig booking card: selected package (or base price) + ticked extras.
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-checkout]').forEach(function (box) {
    var out = box.querySelector('[data-live-total]');
    if (!out) return;
    function recalc() {
      var total = 0;
      var base = box.querySelector('[data-base-price]');
      if (base) total += parseInt(base.getAttribute('data-base-price'), 10) || 0;
      var pkg = box.querySelector('input[type=radio][data-price]:checked');
      if (pkg) total += parseInt(pkg.getAttribute('data-price'), 10) || 0;
      box.querySelectorAll('input[type=checkbox][data-price]:checked').forEach(function (c) { total += parseInt(c.getAttribute('data-price'), 10) || 0; });
      out.textContent = total;
    }
    box.addEventListener('change', recalc);
    recalc();
  });
});

// Recently viewed strip on the home page (stored only in this browser).
document.addEventListener('DOMContentLoaded', function () {
  var box = document.getElementById('recentGrid'); if (!box) return;
  try {
    var l = JSON.parse(localStorage.getItem('gm-recent') || '[]'); if (!l.length) return;
    box.innerHTML = l.map(function (x) {
      var t = document.createElement('div'); t.textContent = x.t;
      return '<div class="listing-card"><a class="card-cover-link" href="' + x.u + '"><img class="card-cover" src="' + x.c + '" alt=""></a><a class="card-link" style="padding-top:12px" href="' + x.u + '"><h3>' + t.innerHTML + '</h3><div class="listing-foot"><span class="price">&#8377;' + x.p + '</span><span class="delivery">' + (x.k === 'gig' ? 'Delivered online' : 'At your place') + '</span></div></a></div>';
    }).join('');
    document.getElementById('recent').hidden = false;
  } catch (e) {}
});
// Share button: copies the page link.
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-share]'); if (!b) return;
  var done = function () { var o = b.textContent; b.textContent = 'Link copied!'; setTimeout(function () { b.textContent = o; }, 1800); };
  if (navigator.clipboard) navigator.clipboard.writeText(location.href).then(done); else done();
});

// Hero slideshow: one picture at a time, cross-fading every few seconds (pauses on hover).
document.addEventListener('DOMContentLoaded', function () {
  var box = document.querySelector('[data-showcase]');
  if (!box) return;
  var slides = box.querySelectorAll('.slide'), dots = box.querySelectorAll('.slide-dots span'), i = 0, paused = false;
  if (slides.length < 2 || GM_REDUCED) return;
  setInterval(function () {
    if (paused || document.hidden) return;
    slides[i].classList.remove('is-active'); if (dots[i]) dots[i].classList.remove('is-active');
    i = (i + 1) % slides.length;
    slides[i].classList.add('is-active'); if (dots[i]) dots[i].classList.add('is-active');
  }, 4200);
  var stage = box.closest('.hero-stage') || box;
  stage.addEventListener('mouseenter', function () { paused = true; });
  stage.addEventListener('mouseleave', function () { paused = false; });
});
