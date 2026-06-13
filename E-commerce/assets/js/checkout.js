// ============================================================
// ShopEase AI — Checkout Page Module
// ============================================================

(function CheckoutModule() {
  'use strict';

  // ── State ───────────────────────────────────────────────────
  const State = {
    subtotal        : parseFloat(document.getElementById('checkoutSubtotalRaw')?.value) || 0,
    shippingFee     : 0,
    couponDiscount  : parseFloat(document.getElementById('checkoutCouponRaw')?.value)   || 0,
    loyaltyDiscount : 0,
    loyaltyAvailable: parseInt(document.getElementById('loyaltyPointsRaw')?.value)      || 0,
    couponId        : document.getElementById('hiddenCouponId')?.value                  || '',
  };

  // ── UI Refresh ──────────────────────────────────────────────
  function refreshTotals() {
    const grand = Math.max(0,
      State.subtotal - State.couponDiscount - State.loyaltyDiscount + State.shippingFee
    );
    const el = document.getElementById('grandTotalLabel');
    if (el) el.textContent = 'Rs. ' + grand.toLocaleString('en-PK', { maximumFractionDigits: 0 });
  }

  // ── Shipping Cost Estimation ────────────────────────────────
  async function fetchShipping(city) {
    const label = document.getElementById('shippingFeeLabel');
    if (!label) return;

    if (!city) { label.textContent = 'Select City'; refreshTotals(); return; }

    if (State.subtotal >= 2000) {
      State.shippingFee = 0;
      label.innerHTML = '<span style="color:var(--success);font-weight:700;">🎉 FREE</span>';
      refreshTotals();
      return;
    }

    label.textContent = 'Calculating…';
    try {
      const SITE_URL = window.SITE_URL || '';
      const res  = await fetch(`${SITE_URL}/api/delivery.php?city=${encodeURIComponent(city)}`);
      const data = await res.json();
      if (data.success) {
        State.shippingFee = parseFloat(data.fee);
        label.textContent = 'Rs. ' + State.shippingFee.toLocaleString('en-PK');

        // Show ETA
        const eta = document.getElementById('shippingETA');
        if (eta && data.min && data.max) {
          eta.textContent = `Estimated delivery: ${data.min}–${data.max} business days`;
          eta.style.display = '';
        }
      } else {
        State.shippingFee = 300;
        label.textContent = 'Rs. 300';
      }
    } catch {
      State.shippingFee = 300;
      label.textContent = 'Rs. 300 (est.)';
    }
    refreshTotals();
  }

  // ── Coupon Application ──────────────────────────────────────
  async function applyCouponCheckout() {
    const codeEl = document.getElementById('checkoutCouponInput');
    const code   = codeEl?.value.trim();
    if (!code) { if (typeof Toast !== 'undefined') Toast.show('Enter a coupon code', 'warning'); return; }

    const SITE_URL = window.SITE_URL || '';
    const CSRF     = document.getElementById('csrfToken')?.value || '';

    try {
      const res  = await fetch(`${SITE_URL}/api/coupon.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ code, subtotal: State.subtotal, csrf: CSRF })
      });
      const data = await res.json();

      if (data.valid) {
        State.couponDiscount = parseFloat(data.discount);
        State.couponId       = data.coupon.id;

        document.getElementById('hiddenCouponCode').value = code;
        document.getElementById('hiddenCouponId').value   = data.coupon.id;

        const row = document.getElementById('couponDiscountRow');
        const amt = document.getElementById('couponDiscountAmt');
        if (row) row.style.display = 'flex';
        if (amt) amt.textContent = '-Rs. ' + State.couponDiscount.toLocaleString('en-PK');

        if (typeof Toast !== 'undefined') Toast.show(data.message, 'success');
        refreshTotals();
      } else {
        if (typeof Toast !== 'undefined') Toast.show(data.message || 'Invalid coupon', 'error');
      }
    } catch {
      if (typeof Toast !== 'undefined') Toast.show('Network error. Try again.', 'error');
    }
  }

  // ── Loyalty Points Toggle ───────────────────────────────────
  function toggleLoyalty() {
    const cb = document.getElementById('redeemCheckbox');
    const row = document.getElementById('loyaltyDiscountRow');
    const amt = document.getElementById('loyaltyDiscountAmt');

    if (cb?.checked) {
      const base = State.subtotal - State.couponDiscount;
      const max  = Math.floor(base * 0.5);
      State.loyaltyDiscount = Math.min(State.loyaltyAvailable, max);

      if (row) row.style.display = 'flex';
      if (amt) amt.textContent = '-Rs. ' + State.loyaltyDiscount.toLocaleString('en-PK');
    } else {
      State.loyaltyDiscount = 0;
      if (row) row.style.display = 'none';
    }
    refreshTotals();
  }

  // ── Payment Method Highlight ────────────────────────────────
  function initPaymentHighlight() {
    document.querySelectorAll('.payment-option input[type="radio"]').forEach(radio => {
      radio.addEventListener('change', () => {
        document.querySelectorAll('.payment-option').forEach(l => l.classList.remove('selected'));
        radio.closest('.payment-option')?.classList.add('selected');

        // Show card form if card selected
        const cardForm = document.getElementById('cardDetailsForm');
        if (cardForm) cardForm.style.display = radio.value === 'card' ? '' : 'none';
      });
      if (radio.checked) radio.closest('.payment-option')?.classList.add('selected');
    });
  }

  // ── Form Validation ─────────────────────────────────────────
  function initValidation() {
    const form = document.getElementById('checkoutForm');
    if (!form) return;

    form.addEventListener('submit', (e) => {
      const city = document.getElementById('shippingCity')?.value;
      if (!city) {
        e.preventDefault();
        if (typeof Toast !== 'undefined') Toast.show('Please select a destination city', 'warning');
        document.getElementById('shippingCity')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        return;
      }

      // Show loading state
      const btn = form.querySelector('[type="submit"]');
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right:8px;"></i>Placing Order…';
      }
    });

    // Real-time phone validation
    const phone = document.getElementById('phone');
    phone?.addEventListener('input', () => {
      const valid = /^[0-9+\-\s]{10,15}$/.test(phone.value);
      phone.style.borderColor = phone.value ? (valid ? 'var(--success)' : 'var(--danger)') : '';
    });
  }

  // ── Address Autofill from Profile ───────────────────────────
  function initAutofill() {
    const savedAddr = document.getElementById('profileAddress')?.value;
    const addrInput = document.getElementById('address');
    if (savedAddr && addrInput && !addrInput.value) {
      addrInput.value = savedAddr;
    }
  }

  // ── Order Confirmation Confetti ─────────────────────────────
  function fireConfetti() {
    const colors = ['#6c63ff', '#a78bfa', '#10b981', '#fbbf24', '#06b6d4', '#f472b6'];
    for (let i = 0; i < 80; i++) {
      const piece = document.createElement('div');
      piece.className = 'confetti-piece';
      piece.style.cssText = `
        left: ${Math.random() * 100}vw;
        background: ${colors[Math.floor(Math.random() * colors.length)]};
        width: ${6 + Math.random() * 8}px;
        height: ${6 + Math.random() * 8}px;
        border-radius: ${Math.random() > 0.5 ? '50%' : '2px'};
        animation-duration: ${2 + Math.random() * 2}s;
        animation-delay: ${Math.random() * 0.8}s;
        top: -20px;
      `;
      document.body.appendChild(piece);
      piece.addEventListener('animationend', () => piece.remove());
    }
  }

  // ── Expose globals ──────────────────────────────────────────
  window.updateShippingCost = (city) => fetchShipping(city);
  window.toggleLoyaltyRedeem = toggleLoyalty;
  window.applyCouponCheckout = applyCouponCheckout;
  window.fireOrderConfetti   = fireConfetti;

  // ── Init ────────────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    initPaymentHighlight();
    initValidation();
    initAutofill();
    refreshTotals();

    // Coupon apply button
    document.getElementById('checkoutCouponBtn')?.addEventListener('click', applyCouponCheckout);
    document.getElementById('checkoutCouponInput')?.addEventListener('keypress', (e) => {
      if (e.key === 'Enter') { e.preventDefault(); applyCouponCheckout(); }
    });

    // Redeem checkbox
    document.getElementById('redeemCheckbox')?.addEventListener('change', toggleLoyalty);

    // City select
    const cityEl = document.getElementById('shippingCity');
    if (cityEl) {
      if (cityEl.value) fetchShipping(cityEl.value);
      cityEl.addEventListener('change', () => fetchShipping(cityEl.value));
    }

    // Fire confetti on success page
    if (document.getElementById('orderSuccessConfetti')) {
      fireConfetti();
    }
  });

})();
