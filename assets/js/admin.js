/* Bazaar - admin.js
   Admin panel: sidebar drawer, submenu accordion, confirm dialogs,
   image previews, status forms, simple SVG/CSS chart rendering. */

(function () {
  'use strict';

  /* ---------- Sidebar ---------- */
  function setupSidebar() {
    var toggle = document.querySelector('.sidebar-toggle');
    var aside = document.querySelector('.admin-sidebar');
    if (!aside) return;

    var backdrop = document.createElement('div');
    backdrop.className = 'sidebar-backdrop';
    backdrop.id = 'sidebarBackdrop';
    document.body.appendChild(backdrop);

    function isMobile() { return window.matchMedia('(max-width: 1023px)').matches; }

    function open() { aside.classList.add('open'); backdrop.classList.add('open'); }
    function close() { aside.classList.remove('open'); backdrop.classList.remove('open'); }

    if (toggle) toggle.addEventListener('click', open);
    backdrop.addEventListener('click', close);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
    aside.querySelectorAll('a').forEach(function (a) {
      a.addEventListener('click', function () { if (isMobile()) close(); });
    });

    // Submenu accordion
    aside.querySelectorAll('.has-sub > .sub-toggle').forEach(function (t) {
      t.addEventListener('click', function (e) {
        e.preventDefault();
        var parent = t.closest('.has-sub');
        parent.classList.toggle('open');
      });
    });

    // Auto-expand active submenu
    var activeLink = aside.querySelector('a.active');
    if (activeLink) {
      var sub = activeLink.closest('.side-sub');
      if (sub) sub.parentElement.classList.add('open');
    }
  }

  /* ---------- Confirm dialogs for delete forms ---------- */
  function setupConfirms() {
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
      form.addEventListener('submit', function (e) {
        if (!window.confirm(form.getAttribute('data-confirm'))) {
          e.preventDefault();
        }
      });
    });
    document.querySelectorAll('a[data-confirm]').forEach(function (a) {
      a.addEventListener('click', function (e) {
        if (!window.confirm(a.getAttribute('data-confirm'))) {
          e.preventDefault();
        }
      });
    });
  }

  /* ---------- Image preview on upload ---------- */
  function setupImagePreview() {
    document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
      var targetId = input.getAttribute('data-preview');
      input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function (e) {
          var img = document.getElementById(targetId);
          if (img) img.src = e.target.result;
        };
        reader.readAsDataURL(file);
      });
    });
  }

  /* ---------- Auto-hide alerts ---------- */
  setTimeout(function () {
    document.querySelectorAll('.admin-alert').forEach(function (a) {
      a.style.transition = 'opacity 0.4s';
      a.style.opacity = '0';
      setTimeout(function () { a.remove(); }, 400);
    });
  }, 5000);

  /* ---------- Doughnut chart from conic-gradient ---------- */
  window.bzDoughnut = function (id, segments) {
    var el = document.getElementById(id);
    if (!el) return;
    var total = segments.reduce(function (a, s) { return a + s.value; }, 0) || 1;
    var pct = 0;
    var stops = [];
    var colors = ['#ff6b00', '#2e7d32', '#1a73e8', '#d32f2f', '#7b1fa2', '#00838f', '#f9a825', '#6d4c41'];
    segments.forEach(function (s, i) {
      var from = pct;
      var to = pct + (s.value / total) * 100;
      stops.push('#' + colors[i % colors.length] + ' ' + from + '%');
      stops.push('#' + colors[i % colors.length] + ' ' + to + '%');
      pct = to;
    });
    el.style.background = 'conic-gradient(' + stops.join(',') + ')';
    var center = el.querySelector('.doughnut-center .dnum');
    if (center) center.textContent = Math.round(pct) + '%';
  };

  /* ---------- Bar chart ---------- */
  window.bzBarChart = function (id) {
    var el = document.getElementById(id);
    if (!el) return;
    var bars = el.querySelectorAll('.chart-bar');
    var max = 0;
    bars.forEach(function (b) { var v = parseFloat(b.dataset.value || 0); if (v > max) max = v; });
    if (!max) max = 1;
    bars.forEach(function (b) {
      var v = parseFloat(b.dataset.value || 0);
      var pct = Math.max(2, Math.round((v / max) * 100));
      b.style.height = pct + '%';
      var val = b.querySelector('.bar-val');
      if (val) val.textContent = v;
    });
  };

  document.addEventListener('DOMContentLoaded', function () {
    setupSidebar();
    setupConfirms();
    setupImagePreview();
    document.querySelectorAll('[data-bar-chart]').forEach(function (el) { window.bzBarChart(el.id || el.getAttribute('data-bar-chart')); });
  });
})();