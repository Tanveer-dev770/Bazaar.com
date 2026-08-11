/* Bazaar - main.js (vanilla JS, no libraries)
   Shared: icons, mobile nav, hero slider, countdown, flash messages, modal helpers. */

(function () {
  'use strict';

  /* ---------- SVG icon set (inline, consistent style) ---------- */
  var ICONS = {
    search: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.5" y2="16.5"/></svg>',
    cart: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1.5"/><circle cx="19" cy="21" r="1.5"/><path d="M1 1h4l2.5 13.5a2 2 0 0 0 2 1.5h9.5a2 2 0 0 0 2-1.6L23 6H6"/></svg>',
    user: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
    heart: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
    menu: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>',
    chevronLeft: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>',
    chevronRight: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>',
    chevronDown: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>',
    trash: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>',
    check: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>'
  };

  function icon(name) { return ICONS[name] || ''; }
  window.bzIcon = icon;

  /* ---------- Inject icons into elements with data-icon ---------- */
  document.querySelectorAll('[data-icon]').forEach(function (el) {
    if (!el.dataset.injected) {
      el.innerHTML = icon(el.dataset.icon);
      el.dataset.injected = '1';
    }
  });

  /* ---------- Mobile navigation drawer ---------- */
  function setupMobileNav() {
    var toggle = document.getElementById('navToggle');
    var close = document.getElementById('navClose');
    var nav = document.getElementById('mainNav');
    if (!nav) return;

    var backdrop = document.createElement('div');
    backdrop.className = 'nav-backdrop';
    document.body.appendChild(backdrop);

    function open() { nav.classList.add('open'); backdrop.classList.add('open'); document.body.style.overflow = 'hidden'; }
    function closeNav() { nav.classList.remove('open'); backdrop.classList.remove('open'); document.body.style.overflow = ''; }

    if (toggle) toggle.addEventListener('click', open);
    if (close) close.addEventListener('click', closeNav);
    backdrop.addEventListener('click', closeNav);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeNav(); });

    // Close when navigating to a link
    nav.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () {
        if (window.matchMedia('(max-width: 767px)').matches) {
          closeNav();
        }
      });
    });
  }

  /* ---------- Hero slider ---------- */
  function setupHeroSlider() {
    var root = document.querySelector('[data-slider]');
    if (!root) return;

    var slides = root.querySelectorAll('.hero-slide');
    var track = root.querySelector('.hero-slides');
    if (!slides.length) return;

    var index = 0;
    var timer = null;
    var paused = false;
    var startX = null;
    var interval = parseInt(root.dataset.interval || '4500', 10);

    var prevBtn = root.querySelector('.hero-arrow.prev');
    var nextBtn = root.querySelector('.hero-arrow.next');
    var dotsWrap = root.querySelector('.hero-dots');

    var dots = [];
    slides.forEach(function (s, i) {
      var dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 'hero-dot' + (i === 0 ? ' active' : '');
      dot.setAttribute('aria-label', 'Go to slide ' + (i + 1));
      dot.addEventListener('click', function () { goTo(i); restart(); });
      dotsWrap.appendChild(dot);
      dots.push(dot);
    });

    function goTo(i) {
      index = (i + slides.length) % slides.length;
      if (track) track.style.transform = 'translateX(-' + (index * 100) + '%)';
      slides.forEach(function (s, j) { s.setAttribute('aria-hidden', j === index ? 'false' : 'true'); });
      dots.forEach(function (d, j) { d.classList.toggle('active', j === index); });
    }
    function next() { goTo(index + 1); }
    function prev() { goTo(index - 1); }
    function start() { stop(); if (slides.length > 1) timer = setInterval(next, interval); }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    function restart() { start(); }

    if (slides.length > 1) {
      if (prevBtn) prevBtn.addEventListener('click', function () { prev(); restart(); });
      if (nextBtn) nextBtn.addEventListener('click', function () { next(); restart(); });
      root.addEventListener('mouseenter', function () { stop(); });
      root.addEventListener('mouseleave', function () { start(); });
      root.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; stop(); }, { passive: true });
      root.addEventListener('touchend', function (e) {
        if (startX === null) return;
        var dx = e.changedTouches[0].clientX - startX;
        if (Math.abs(dx) > 40) { dx < 0 ? next() : prev(); }
        startX = null;
        start();
      }, { passive: true });
    } else {
      if (prevBtn) prevBtn.style.display = 'none';
      if (nextBtn) nextBtn.style.display = 'none';
    }

    start();
    goTo(0);
  }

  /* ---------- Countdown timers ---------- */
  function setupCountdowns() {
    document.querySelectorAll('[data-countdown]').forEach(function (el) {
      var target = parseInt(el.dataset.countdown, 10) * 1000;
      var boxes = {
        days: el.querySelector('.cd-days .num'),
        hours: el.querySelector('.cd-hours .num'),
        minutes: el.querySelector('.cd-mins .num'),
        seconds: el.querySelector('.cd-secs .num')
      };

      function pad(n) { return n < 10 ? '0' + n : '' + n; }
      function tick() {
        var diff = target - Date.now();
        if (diff <= 0) diff = 0;
        var s = Math.floor(diff / 1000);
        var d = Math.floor(s / 86400);
        var h = Math.floor((s % 86400) / 3600);
        var m = Math.floor((s % 3600) / 60);
        var sec = s % 60;
        if (boxes.days) boxes.days.textContent = pad(d);
        if (boxes.hours) boxes.hours.textContent = pad(h);
        if (boxes.minutes) boxes.minutes.textContent = pad(m);
        if (boxes.seconds) boxes.seconds.textContent = pad(sec);
      }
      tick();
      setInterval(tick, 1000);
    });
  }

  /* ---------- Flash messages dismiss ---------- */
  document.querySelectorAll('.flash-close').forEach(function (btn) {
    btn.addEventListener('click', function () { btn.closest('.flash').remove(); });
  });
  setTimeout(function () {
    document.querySelectorAll('.flash').forEach(function (f) {
      f.style.transition = 'opacity 0.4s';
      f.style.opacity = '0';
      setTimeout(function () { f.remove(); }, 450);
    });
  }, 5000);

  /* ---------- Generic modal helper ---------- */
  window.openModal = function (id) {
    var el = document.getElementById(id);
    if (el) { el.classList.add('open'); document.body.style.overflow = 'hidden'; }
  };
  window.closeModal = function (id) {
    var el = document.getElementById(id);
    if (el) { el.classList.remove('open'); document.body.style.overflow = ''; }
  };
  document.querySelectorAll('.modal-backdrop').forEach(function (md) {
    md.addEventListener('click', function (e) {
      if (e.target === md) { md.classList.remove('open'); document.body.style.overflow = ''; }
    });
  });
  document.querySelectorAll('.modal-close').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var md = btn.closest('.modal-backdrop');
      if (md) { md.classList.remove('open'); document.body.style.overflow = ''; }
    });
  });

  /* ---------- Lazy image loading ---------- */
  if ('IntersectionObserver' in window && 'loading' in HTMLImageElement.prototype) {
    var lazyObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          var img = entry.target;
          var src = img.dataset.src;
          if (src) { img.src = src; img.removeAttribute('data-src'); }
          lazyObserver.unobserve(img);
        }
      });
    }, { rootMargin: '200px' });
    document.querySelectorAll('img[data-src]').forEach(function (img) { lazyObserver.observe(img); });
  } else {
    document.querySelectorAll('img[data-src]').forEach(function (img) {
      var src = img.dataset.src;
      if (src) img.src = src;
    });
  }

  /* ---------- Account menu toggle (mobile) ---------- */
  function setupAccountMenu() {
    var toggle = document.querySelector('[data-acct-toggle]');
    var menu = document.querySelector('[data-acct-menu]');
    if (!toggle || !menu) return;
    toggle.addEventListener('click', function () {
      menu.classList.toggle('open');
      toggle.setAttribute('aria-expanded', menu.classList.contains('open') ? 'true' : 'false');
    });
  }

  /* ---------- Confirm dialogs (public forms/links) ---------- */
  function setupConfirms() {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (!window.confirm(form.getAttribute('data-confirm'))) e.preventDefault();
      });
    });
    document.querySelectorAll('a[data-confirm]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (!window.confirm(a.getAttribute('data-confirm'))) e.preventDefault();
      });
    });
  }

  /* ---------- Mobile filter drawer ---------- */
  function setupFilterDrawer() {
    var openBtn = document.querySelector('[data-filter-open]');
    var drawer = document.getElementById('filterDrawer');
    var backdrop = document.getElementById('filterBackdrop');
    if (!openBtn || !drawer) return;

    function openDrawer() {
      drawer.classList.add('open');
      if (backdrop) backdrop.classList.add('open');
      document.body.style.overflow = 'hidden';
      openBtn.setAttribute('aria-expanded', 'true');
    }
    function closeDrawer() {
      drawer.classList.remove('open');
      if (backdrop) backdrop.classList.remove('open');
      document.body.style.overflow = '';
      openBtn.setAttribute('aria-expanded', 'false');
    }
    openBtn.addEventListener('click', openDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);
    document.querySelectorAll('[data-filter-close]').forEach(function (b) { b.addEventListener('click', closeDrawer); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeDrawer(); });
    // Close drawer on form submit
    drawer.querySelectorAll('form').forEach(function (f) { f.addEventListener('submit', closeDrawer); });
  }

  /* ---------- Newsletter/other inline forms already server handled ---------- */

  /* ---------- Init ---------- */
  document.addEventListener('DOMContentLoaded', function () {
    setupMobileNav();
    setupHeroSlider();
    setupCountdowns();
    setupAccountMenu();
    setupConfirms();
    setupFilterDrawer();
  });

  // Also run on window load (in case DOMContentLoaded already fired from early include)
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function () {});
  } else {
    setupConfirms();
    setupFilterDrawer();
    setupAccountMenu();
  }
})();