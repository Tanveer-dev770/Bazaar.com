/* Bazaar - checkout.js
   Checkout form validation, coupon apply, payment method switch, review summary. */

(function () {
  'use strict';

  function getToken() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') : '';
  }

  function formData(obj) {
    var fd = new FormData();
    fd.append('csrf_token', getToken());
    Object.keys(obj).forEach(function (k) { fd.append(k, obj[k]); });
    return fd;
  }

  function applyCoupon() {
    var input = document.getElementById('couponInput');
    if (!input) return;
    var code = input.value.trim();
    if (!code) return;
    var fd = formData({ action: 'apply_coupon', code: code });
    fetch('ajax/cart-actions.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (res.ok) {
          var box = document.getElementById('couponApplied');
          if (box) {
            box.style.display = 'block';
            box.innerHTML = 'Coupon <strong>' + code + '</strong> applied. <button type="button" class="link" id="couponRemove">Remove</button>';
            var rm = document.getElementById('couponRemove');
            if (rm) rm.addEventListener('click', function () { removeCoupon(); });
          }
          input.value = '';
          refreshTotals(res);
        } else {
          alert(res.message || 'Invalid coupon.');
        }
      });
  }

  function removeCoupon() {
    var fd = formData({ action: 'remove_coupon' });
    fetch('ajax/cart-actions.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        var box = document.getElementById('couponApplied');
        if (box) box.style.display = 'none';
        refreshTotals(res);
      });
  }

  function refreshTotals(res) {
    if (!res || !res.ok) return;
    var map = { '[data-cart-subtotal]': 'subtotal', '[data-cart-discount]': 'discount', '[data-cart-shipping]': 'shipping', '[data-cart-grand]': 'grand' };
    Object.keys(map).forEach(function (sel) {
      var el = document.querySelector(sel);
      if (el) el.textContent = res[map[sel]];
    });
    var d = document.querySelector('[data-cart-discount]');
    if (d && parseFloat(res.discountRaw || 0) > 0) { d.closest('.summary-row').style.display = 'flex'; }
  }

  /* ---------- Payment method: show/hide bank details ---------- */
  function setupPayment() {
    document.querySelectorAll('input[name="payment_method"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        var bankInfo = document.getElementById('bankInfo');
        if (bankInfo) bankInfo.style.display = radio.value === 'bank' ? 'block' : 'none';
      });
    });
  }

  /* ---------- Client-side validation ---------- */
  function setupValidation() {
    var form = document.getElementById('checkoutForm');
    if (!form) return;

    var emailRe = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    var phoneRe = /^[0-9+\-\s]{7,20}$/;

    function mark(el, ok, msg) {
      var err = el.parentElement.querySelector('.field-error');
      if (!ok) {
        el.style.borderColor = '#d32f2f';
        if (err) err.textContent = msg;
      } else {
        el.style.borderColor = '';
        if (err) err.textContent = '';
      }
      return ok;
    }

    form.addEventListener('submit', function (e) {
      var valid = true;
      var fields = {
        customer_name: function (el) { return mark(el, el.value.trim().length >= 3, 'Please enter your full name.'); },
        customer_email: function (el) { return mark(el, emailRe.test(el.value.trim()), 'Enter a valid email address.'); },
        customer_phone: function (el) { return mark(el, phoneRe.test(el.value.trim()), 'Enter a valid phone number.'); },
        shipping_address: function (el) { return mark(el, el.value.trim().length >= 5, 'Enter your full address.'); },
        shipping_city: function (el) { return mark(el, el.value.trim().length >= 2, 'Enter your city.'); },
        shipping_country: function (el) { return mark(el, el.value.trim().length >= 2, 'Enter your country.'); }
      };

      Object.keys(fields).forEach(function (name) {
        var el = form.elements[name];
        if (el && !fields[name](el)) valid = false;
      });

      if (!valid) {
        e.preventDefault();
        var firstErr = form.querySelector('.field-error:not(:empty)');
        if (firstErr) { firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
      }
    });

    // live clear on input
    form.querySelectorAll('input').forEach(function (el) {
      el.addEventListener('input', function () {
        var err = el.parentElement.querySelector('.field-error');
        if (err && err.textContent) { err.textContent = ''; el.style.borderColor = ''; }
      });
    });
  }

  /* ---------- Coupon input on checkout page ---------- */
  function bindCoupon() {
    var btn = document.getElementById('couponApply');
    if (btn) btn.addEventListener('click', applyCoupon);
    var input = document.getElementById('couponInput');
    if (input) {
      input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); applyCoupon(); } });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    setupPayment();
    setupValidation();
    bindCoupon();
  });
})();