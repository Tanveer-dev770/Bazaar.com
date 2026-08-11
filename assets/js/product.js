/* Bazaar - product.js
   Product detail: gallery, quantity stepper, tabs, reviews, wishlist, related slider. */

(function () {
  'use strict';

  function getToken() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  /* ---------- Gallery ---------- */
  function setupGallery() {
    var main = document.getElementById('pdMainImage');
    if (!main) return;
    var thumbs = document.querySelectorAll('.pd-thumb');
    thumbs.forEach(function (th) {
      th.addEventListener('click', function () {
        var big = th.getAttribute('data-full');
        if (big) main.src = big;
        thumbs.forEach(function (t) { t.classList.remove('active'); });
        th.classList.add('active');
      });
    });
  }

  /* ---------- Tabs ---------- */
  function setupTabs() {
    document.querySelectorAll('.tab-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var target = btn.getAttribute('data-tab');
        document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');
        document.querySelectorAll('.tab-panel').forEach(function (p) {
          p.classList.toggle('active', p.id === target);
        });
      });
    });
  }

  /* ---------- Quantity stepper ---------- */
  function setupQty() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-qty-step]');
      if (!btn) return;
      var box = btn.closest('.qty-box');
      var input = box ? box.querySelector('input[type="number"]') : null;
      if (!input) return;
      var max = parseInt(input.max || '999', 10);
      var min = parseInt(input.min || '1', 10);
      var val = parseInt(input.value, 10) || min;
      if (btn.getAttribute('data-qty-step') === 'inc') { val = Math.min(max, val + 1); }
      else { val = Math.max(min, val - 1); }
      input.value = val;
    });
  }

  /* ---------- Buy now / add to cart with qty ---------- */
  function setupProductActions() {
    var addBtn = document.querySelector('[data-add-cart-main]');
    var buyBtn = document.querySelector('[data-buy-now]');
    var qtyInput = document.querySelector('.qty-box input[type="number"]');
    var pid = document.body.getAttribute('data-product-id');

    if (addBtn && pid) {
      addBtn.addEventListener('click', function () {
        var qty = qtyInput ? parseInt(qtyInput.value, 10) : 1;
        var fd = new FormData();
        fd.append('csrf_token', getToken());
        fd.append('action', 'add');
        fd.append('product_id', pid);
        fd.append('qty', qty);
        fetch('ajax/cart-actions.php', { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res.ok) {
              document.querySelectorAll('.cart-count').forEach(function (el) { el.textContent = res.count; el.style.display = 'flex'; });
              var t = document.createElement('div');
              t.textContent = 'Added to cart';
              t.style.cssText = 'position:fixed;top:76px;left:50%;transform:translateX(-50%);background:#2e7d32;color:#fff;padding:10px 18px;border-radius:6px;z-index:2000;box-shadow:0 4px 16px rgba(0,0,0,.2)';
              document.body.appendChild(t);
              setTimeout(function () { t.remove(); }, 2200);
            } else {
              alert(res.message || 'Could not add to cart.');
            }
          });
      });
    }

    if (buyBtn && pid) {
      buyBtn.addEventListener('click', function () {
        var qty = qtyInput ? parseInt(qtyInput.value, 10) : 1;
        var fd = new FormData();
        fd.append('csrf_token', getToken());
        fd.append('action', 'buy_now');
        fd.append('product_id', pid);
        fd.append('qty', qty);
        fetch('ajax/cart-actions.php', { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res.ok) { window.location.href = res.redirect; }
            else { alert(res.message || 'Could not proceed to checkout.'); }
          });
      });
    }
  }

  /* ---------- Wishlist toggle ---------- */
  function bindWishlist() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-wishlist-toggle]');
      if (!btn) return;
      e.preventDefault();
      var pid = btn.getAttribute('data-wishlist-toggle');
      var fd = new FormData();
      fd.append('csrf_token', getToken());
      fd.append('product_id', pid);
      fetch('ajax/wishlist-actions.php', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res.ok) {
            if (res.added) { btn.classList.add('active'); btn.setAttribute('aria-label', 'Remove from wishlist'); }
            else { btn.classList.remove('active'); btn.setAttribute('aria-label', 'Add to wishlist'); }
            var count = document.querySelectorAll('[data-wishlist-count]');
            count.forEach(function (el) { el.textContent = res.count; });
            if (res.login_required) {
              if (window.confirm('Please log in to use your wishlist. Go to login?')) {
                window.location.href = 'login.php?redirect=' + encodeURIComponent(window.location.href);
              }
            }
          }
        });
    });
  }

  /* ---------- Review modal open ---------- */
  function setupReview() {
    document.addEventListener('click', function (e) {
      var openBtn = e.target.closest('[data-open-review]');
      if (openBtn) {
        e.preventDefault();
        if (window.openModal) window.openModal('reviewModal');
      }
    });
    // Handle modal review form submit (both modal + any inline) via fetch
    document.querySelectorAll('form[data-review-form]').forEach(function (form) {
      form.addEventListener('submit', function (ev) {
        ev.preventDefault();
        var fd = new FormData(form);
        fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin' })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res.ok) {
              alert('Thank you! Your review has been submitted and will appear after approval.');
              if (window.closeModal) {
                var md = form.closest('.modal-backdrop');
                if (md) md.classList.remove('open');
              }
              form.reset();
            } else {
              alert(res.message || 'Could not submit review.');
            }
          })
          .catch(function () { alert('An error occurred. Please try again.'); });
      });
    });

    // Notify me button (out of stock)
    document.addEventListener('click', function (e) {
      if (e.target.closest('[data-notify-me]')) {
        e.preventDefault();
        alert('You will be notified when this product is back in stock.');
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    setupGallery();
    setupTabs();
    setupQty();
    setupProductActions();
    bindWishlist();
    setupReview();
  });
})();