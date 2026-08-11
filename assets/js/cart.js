/* Bazaar - cart.js
   AJAX cart operations for product cards, product detail page and cart page.
   Guests use PHP session, logged-in users use DB (handled server-side). */

(function () {
  'use strict';

  var busy = false;

  function debounce(fn, wait) {
    var t;
    return function () { var args = arguments, ctx = this; clearTimeout(t); t = setTimeout(function () { fn.apply(ctx, args); }, wait); };
  }

  function getToken() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  function post(url, data) {
    var fd = new FormData();
    fd.append('csrf_token', getToken());
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, message: 'Invalid response' }; }); });
  }

  function updateCartBadge(count) {
    document.querySelectorAll('.cart-count').forEach(function (el) {
      el.textContent = count;
      el.style.display = count > 0 ? 'flex' : 'none';
    });
  }

  function showToast(message) {
    var t = document.createElement('div');
    t.className = 'flash flash-success toast';
    t.style.position = 'fixed';
    t.style.top = '76px';
    t.style.left = '50%';
    t.style.transform = 'translateX(-50%)';
    t.style.zIndex = '2000';
    t.style.boxShadow = '0 4px 16px rgba(0,0,0,0.2)';
    t.style.minWidth = '240px';
    t.style.textAlign = 'center';
    t.innerHTML = '<span>' + message + '</span>';
    document.body.appendChild(t);
    setTimeout(function () {
      t.style.transition = 'opacity 0.4s';
      t.style.opacity = '0';
      setTimeout(function () { t.remove(); }, 400);
    }, 2600);
  }

  function addToCart(productId, qty) {
    qty = qty || 1;
    return post('ajax/cart-actions.php', { action: 'add', product_id: productId, qty: qty }).then(function (res) {
      if (res.ok) {
        updateCartBadge(res.count);
        showToast('Added to cart');
      } else {
        alert(res.message || 'Could not add to cart.');
      }
      return res;
    });
  }

  /* Attach handlers to any [data-add-to-cart] buttons */
  function bindAddButtons() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('[data-add-to-cart]');
      if (!btn || busy) return;
      busy = true;
      var pid = btn.getAttribute('data-add-to-cart');
      var qty = btn.getAttribute('data-qty');
      addToCart(pid, qty).then(function () { busy = false; }).catch(function () { busy = false; });
    });
  }

  /* Attach handlers to any [data-qty-update] / [data-cart-remove] on cart page */
  function bindCartPage() {
    document.addEventListener('click', function (e) {
      var qtyBtn = e.target.closest('[data-qty-action]');
      if (qtyBtn) {
        e.preventDefault();
        var row = qtyBtn.closest('[data-cart-row]');
        if (!row) return;
        var input = row.querySelector('input[data-cart-qty]');
        var pid = row.getAttribute('data-cart-row');
        var cur = parseInt(input.value, 10) || 1;
        var next = qtyBtn.getAttribute('data-qty-action') === 'inc' ? cur + 1 : Math.max(1, cur - 1);
        input.value = next;
        updateQty(pid, next, row);
        return;
      }

      var rm = e.target.closest('[data-cart-remove]');
      if (rm) {
        e.preventDefault();
        var row = rm.closest('[data-cart-row]');
        if (!row) return;
        var pid = row.getAttribute('data-cart-row');
        if (!window.confirm('Remove this item from your cart?')) return;
        post('ajax/cart-actions.php', { action: 'remove', product_id: pid }).then(function (res) {
          if (res.ok) {
            updateCartBadge(res.count);
            row.remove();
            refreshCartTotals();
            if (!document.querySelector('[data-cart-row]')) {
              window.location.reload();
            }
          } else {
            alert(res.message || 'Could not remove item.');
          }
        });
        return;
      }
    });

    document.addEventListener('change', function (e) {
      var input = e.target.closest('input[data-cart-qty]');
      if (!input) return;
      var row = input.closest('[data-cart-row]');
      var pid = row ? row.getAttribute('data-cart-row') : '';
      var val = Math.max(1, parseInt(input.value, 10) || 1);
      input.value = val;
      updateQty(pid, val, row);
    });
  }

  function updateQty(pid, qty, row) {
    post('ajax/cart-actions.php', { action: 'update', product_id: pid, qty: qty }).then(function (res) {
      if (res.ok) {
        updateCartBadge(res.count);
        if (row) {
          var priceEl = row.querySelector('[data-unit-price]');
          var subtotalEl = row.querySelector('[data-line-total]');
          var unit = parseFloat(priceEl ? priceEl.getAttribute('data-unit-price') : 0);
          if (subtotalEl) subtotalEl.textContent = res.currency + ' ' + (unit * qty).toLocaleString(undefined, { minimumFractionDigits: 0 });
        }
        refreshCartTotals();
      } else {
        alert(res.message || 'Could not update quantity.');
      }
    });
  }

  function refreshCartTotals() {
    post('ajax/cart-actions.php', { action: 'totals' }).then(function (res) {
      if (!res.ok) return;
      var sub = document.querySelector('[data-cart-subtotal]');
      if (sub) sub.textContent = res.subtotal;
      var ship = document.querySelector('[data-cart-shipping]');
      if (ship) ship.textContent = res.shipping;
      var grand = document.querySelector('[data-cart-grand]');
      if (grand) grand.textContent = res.grand;
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    bindAddButtons();
    bindCartPage();
  });
})();