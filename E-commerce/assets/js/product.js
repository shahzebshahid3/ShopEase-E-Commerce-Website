// ============================================================
// ShopEase AI — Product Detail Page Module
// ============================================================

(function ProductModule() {
  'use strict';

  // ── Image Gallery ───────────────────────────────────────────
  const Gallery = {
    current: 0,
    images: [],

    init() {
      const mainImg   = document.getElementById('mainProductImg');
      const thumbs    = document.querySelectorAll('.product-thumb');
      const prevBtn   = document.getElementById('galleryPrev');
      const nextBtn   = document.getElementById('galleryNext');
      const zoomOverlay = document.getElementById('imageZoomOverlay');

      if (!mainImg) return;

      this.images = Array.from(thumbs).map(t => t.dataset.src || t.src);
      if (this.images.length === 0 && mainImg.src) this.images = [mainImg.src];

      // Thumbnail click
      thumbs.forEach((thumb, idx) => {
        thumb.addEventListener('click', () => this.goTo(idx));
      });

      // Arrow navigation
      prevBtn?.addEventListener('click', () => this.prev());
      nextBtn?.addEventListener('click', () => this.next());

      // Keyboard navigation
      document.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft')  this.prev();
        if (e.key === 'ArrowRight') this.next();
        if (e.key === 'Escape')     this.closeZoom();
      });

      // Zoom on click
      mainImg.addEventListener('click', () => this.openZoom());
      zoomOverlay?.addEventListener('click', (e) => {
        if (e.target === zoomOverlay) this.closeZoom();
      });

      // Touch swipe
      let touchStartX = 0;
      mainImg.addEventListener('touchstart', (e) => { touchStartX = e.touches[0].clientX; });
      mainImg.addEventListener('touchend', (e) => {
        const diff = touchStartX - e.changedTouches[0].clientX;
        if (Math.abs(diff) > 40) diff > 0 ? this.next() : this.prev();
      });

      this.updateThumbActive();
    },

    goTo(idx) {
      const mainImg = document.getElementById('mainProductImg');
      if (!mainImg || !this.images[idx]) return;
      this.current = idx;
      mainImg.style.opacity = '0';
      mainImg.style.transform = 'scale(0.97)';
      setTimeout(() => {
        mainImg.src = this.images[idx];
        mainImg.style.opacity = '1';
        mainImg.style.transform = 'scale(1)';
      }, 180);
      this.updateThumbActive();
    },

    prev() { this.goTo((this.current - 1 + this.images.length) % this.images.length); },
    next() { this.goTo((this.current + 1) % this.images.length); },

    updateThumbActive() {
      document.querySelectorAll('.product-thumb').forEach((t, i) => {
        t.classList.toggle('active', i === this.current);
      });
    },

    openZoom() {
      const overlay = document.getElementById('imageZoomOverlay');
      const zoomImg = document.getElementById('zoomImg');
      if (!overlay) return;
      if (zoomImg) zoomImg.src = this.images[this.current];
      overlay.classList.add('open');
      document.body.style.overflow = 'hidden';
    },

    closeZoom() {
      document.getElementById('imageZoomOverlay')?.classList.remove('open');
      document.body.style.overflow = '';
    }
  };

  // ── Quantity Selector ───────────────────────────────────────
  const QtySelector = {
    init() {
      const decBtn  = document.getElementById('qtyDec');
      const incBtn  = document.getElementById('qtyInc');
      const qtyInput = document.getElementById('qtyInput');
      if (!qtyInput) return;

      decBtn?.addEventListener('click', () => {
        let v = parseInt(qtyInput.value) || 1;
        if (v > 1) qtyInput.value = v - 1;
      });

      incBtn?.addEventListener('click', () => {
        let v = parseInt(qtyInput.value) || 1;
        const max = parseInt(qtyInput.max) || 999;
        if (v < max) qtyInput.value = v + 1;
      });

      qtyInput.addEventListener('change', () => {
        let v = parseInt(qtyInput.value) || 1;
        const max = parseInt(qtyInput.max) || 999;
        qtyInput.value = Math.max(1, Math.min(v, max));
      });
    }
  };

  // ── Add to Cart with Quantity ───────────────────────────────
  const ProductCart = {
    init() {
      const addBtn = document.getElementById('addToCartBtn');
      if (!addBtn) return;

      addBtn.addEventListener('click', () => {
        if (!document.getElementById('userId')?.value) {
          if (typeof Toast !== 'undefined') Toast.show('Please login to add to cart', 'warning');
          setTimeout(() => window.location.href = (window.SITE_URL || '') + '/login.php', 1500);
          return;
        }
        const qty = parseInt(document.getElementById('qtyInput')?.value) || 1;
        const pid = addBtn.dataset.pid;
        if (typeof Cart !== 'undefined') {
          Cart.addItem(pid, qty, addBtn);
        }
      });

      // Buy Now
      document.getElementById('buyNowBtn')?.addEventListener('click', async () => {
        const pid = document.getElementById('addToCartBtn')?.dataset.pid;
        const qty = parseInt(document.getElementById('qtyInput')?.value) || 1;
        if (!document.getElementById('userId')?.value) {
          window.location.href = (window.SITE_URL || '') + '/login.php';
          return;
        }
        const SITE_URL = window.SITE_URL || '';
        const CSRF     = document.getElementById('csrfToken')?.value || '';
        await fetch(`${SITE_URL}/api/cart.php`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ action: 'add', product_id: pid, quantity: qty, csrf: CSRF })
        });
        window.location.href = `${SITE_URL}/checkout.php`;
      });
    }
  };

  // ── Sticky Add-to-Cart Bar ──────────────────────────────────
  const StickyBar = {
    init() {
      const bar    = document.getElementById('stickyAddBar');
      const target = document.getElementById('addToCartBtn');
      if (!bar || !target) return;

      const observer = new IntersectionObserver(([entry]) => {
        bar.classList.toggle('visible', !entry.isIntersecting);
      }, { rootMargin: '-80px 0px 0px 0px' });

      observer.observe(target);

      document.getElementById('stickyCartBtn')?.addEventListener('click', () => {
        document.getElementById('addToCartBtn')?.click();
      });
    }
  };

  // ── Tab Switcher (Description / Specs / Reviews) ───────────
  const TabSwitcher = {
    init() {
      document.querySelectorAll('[data-tab-target]').forEach(btn => {
        btn.addEventListener('click', () => {
          const target = btn.dataset.tabTarget;

          // Deactivate all tabs
          document.querySelectorAll('[data-tab-target]').forEach(b => b.classList.remove('active'));
          document.querySelectorAll('[data-tab]').forEach(panel => panel.classList.remove('active'));

          // Activate selected
          btn.classList.add('active');
          const panel = document.querySelector(`[data-tab="${target}"]`);
          if (panel) {
            panel.classList.add('active');
            panel.style.animation = 'fadeIn 0.35s ease';
          }
        });
      });
    }
  };

  // ── Star Rating Selector ────────────────────────────────────
  const RatingSelector = {
    selected: 0,
    init() {
      const stars = document.querySelectorAll('.rating-star-select');
      if (!stars.length) return;

      stars.forEach(star => {
        star.addEventListener('mouseover', () => {
          const val = parseInt(star.dataset.value);
          stars.forEach(s => {
            const sv = parseInt(s.dataset.value);
            s.style.color = sv <= val ? '#fbbf24' : 'var(--text-muted)';
          });
        });

        star.addEventListener('mouseleave', () => {
          stars.forEach(s => {
            const sv = parseInt(s.dataset.value);
            s.style.color = sv <= this.selected ? '#fbbf24' : 'var(--text-muted)';
          });
        });

        star.addEventListener('click', () => {
          this.selected = parseInt(star.dataset.value);
          const ratingInput = document.getElementById('ratingInput');
          if (ratingInput) ratingInput.value = this.selected;
          stars.forEach(s => {
            const sv = parseInt(s.dataset.value);
            s.style.color = sv <= this.selected ? '#fbbf24' : 'var(--text-muted)';
            s.classList.toggle('selected', sv <= this.selected);
          });
        });
      });
    }
  };

  // ── Review Form AJAX ────────────────────────────────────────
  const ReviewForm = {
    init() {
      const form = document.getElementById('reviewForm');
      if (!form) return;

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const SITE_URL = window.SITE_URL || '';
        const submitBtn = form.querySelector('[type="submit"]');
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Submitting…'; }

        const rating  = document.getElementById('ratingInput')?.value;
        const title   = document.getElementById('reviewTitle')?.value.trim();
        const body    = document.getElementById('reviewBody')?.value.trim();
        const pid     = form.dataset.pid;
        const CSRF    = document.getElementById('csrfToken')?.value || '';

        if (!rating || rating == 0) {
          if (typeof Toast !== 'undefined') Toast.show('Please select a star rating', 'warning');
          if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Submit Review'; }
          return;
        }

        try {
          const res  = await fetch(`${SITE_URL}/api/review.php`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ action: 'add', product_id: pid, rating, title, body, csrf: CSRF })
          });
          const data = await res.json();
          if (data.success) {
            if (typeof Toast !== 'undefined') Toast.show('Review submitted! Thank you 🌟', 'success');
            form.reset();
            document.querySelectorAll('.rating-star-select').forEach(s => s.style.color = 'var(--text-muted)');
            setTimeout(() => location.reload(), 1800);
          } else {
            if (typeof Toast !== 'undefined') Toast.show(data.message || 'Could not submit review', 'error');
          }
        } catch {
          if (typeof Toast !== 'undefined') Toast.show('Network error. Try again.', 'error');
        } finally {
          if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Submit Review'; }
        }
      });
    }
  };

  // ── Recently Viewed ─────────────────────────────────────────
  const RecentlyViewed = {
    add(productId, name, url, img) {
      const MAX = 8;
      let list = JSON.parse(localStorage.getItem('shopease_recent') || '[]');
      list = list.filter(p => p.id !== productId);
      list.unshift({ id: productId, name, url, img });
      if (list.length > MAX) list = list.slice(0, MAX);
      localStorage.setItem('shopease_recent', JSON.stringify(list));
    },

    render() {
      const container = document.getElementById('recentlyViewedContainer');
      if (!container) return;
      const list = JSON.parse(localStorage.getItem('shopease_recent') || '[]').slice(0, 6);
      if (list.length < 2) { container.closest('section')?.remove(); return; }

      container.innerHTML = list.map(p => `
        <a href="${p.url}" class="glass-card" style="text-decoration:none;border:1px solid var(--border);border-radius:var(--radius);overflow:hidden;display:flex;align-items:center;gap:12px;padding:10px 14px;transition:.3s;">
          <img src="${p.img}" alt="${p.name}" style="width:48px;height:48px;object-fit:cover;border-radius:8px;" onerror="this.src='https://via.placeholder.com/48'">
          <span style="font-size:.8rem;font-weight:600;color:var(--text-primary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${p.name}</span>
        </a>
      `).join('');
    }
  };

  // ── Share Buttons ───────────────────────────────────────────
  const ShareButtons = {
    init() {
      document.querySelectorAll('[data-share]').forEach(btn => {
        btn.addEventListener('click', () => {
          const platform = btn.dataset.share;
          const url = encodeURIComponent(window.location.href);
          const title = encodeURIComponent(document.title);
          const links = {
            facebook : `https://www.facebook.com/sharer/sharer.php?u=${url}`,
            whatsapp : `https://wa.me/?text=${title}%20${url}`,
            copy     : null
          };
          if (platform === 'copy') {
            navigator.clipboard?.writeText(window.location.href);
            if (typeof Toast !== 'undefined') Toast.show('Link copied to clipboard!', 'success');
          } else if (links[platform]) {
            window.open(links[platform], '_blank', 'width=600,height=400');
          }
        });
      });
    }
  };

  // ── Zoom Overlay Close ──────────────────────────────────────
  window.closeImageZoom = () => Gallery.closeZoom();

  // ── Init ────────────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    Gallery.init();
    QtySelector.init();
    ProductCart.init();
    StickyBar.init();
    TabSwitcher.init();
    RatingSelector.init();
    ReviewForm.init();
    ShareButtons.init();
    RecentlyViewed.render();

    // Track recently viewed
    const pid  = document.getElementById('addToCartBtn')?.dataset.pid;
    const name = document.querySelector('h1')?.textContent.trim();
    const img  = document.getElementById('mainProductImg')?.src;
    if (pid && name && img) {
      RecentlyViewed.add(pid, name, window.location.href, img);
    }
  });

})();
