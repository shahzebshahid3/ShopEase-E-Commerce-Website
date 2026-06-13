// ============================================================
// ShopEase AI — Shop Page Module
// ============================================================

(function ShopModule() {
  'use strict';

  // ── Price Range Slider ──────────────────────────────────────
  const PriceSlider = {
    minInput: null,
    maxInput: null,
    minVal: 0,
    maxVal: 500000,

    init() {
      this.minInput = document.getElementById('priceMin') || document.querySelector('[name="min_price"]');
      this.maxInput = document.getElementById('priceMax') || document.querySelector('[name="max_price"]');
      if (!this.minInput || !this.maxInput) return;

      this.minVal = parseInt(this.minInput.value) || 0;
      this.maxVal = parseInt(this.maxInput.value) || 500000;

      this.minInput.addEventListener('input', () => this.updateDisplay());
      this.maxInput.addEventListener('input', () => {
        if (parseInt(this.maxInput.value) < parseInt(this.minInput.value)) {
          this.maxInput.value = this.minInput.value;
        }
        this.updateDisplay();
      });

      this.updateDisplay();
    },

    updateDisplay() {
      const display = document.getElementById('priceRangeDisplay');
      if (display) {
        const min = parseInt(this.minInput.value).toLocaleString('en-PK');
        const max = parseInt(this.maxInput.value).toLocaleString('en-PK');
        display.textContent = `Rs. ${min} — Rs. ${max}`;
      }
    }
  };

  // ── View Toggle (Grid / List) ───────────────────────────────
  const ViewToggle = {
    init() {
      const gridBtn = document.getElementById('viewGrid');
      const listBtn = document.getElementById('viewList');
      const grid    = document.querySelector('.product-grid');
      if (!gridBtn || !listBtn || !grid) return;

      const saved = localStorage.getItem('shopease_view') || 'grid';
      this.apply(saved, grid);

      gridBtn.addEventListener('click', () => { this.apply('grid', grid); localStorage.setItem('shopease_view', 'grid'); });
      listBtn.addEventListener('click', () => { this.apply('list', grid); localStorage.setItem('shopease_view', 'list'); });
    },

    apply(view, grid) {
      const gridBtn = document.getElementById('viewGrid');
      const listBtn = document.getElementById('viewList');
      if (view === 'list') {
        grid.classList.add('list-view');
        gridBtn?.classList.remove('active');
        listBtn?.classList.add('active');
      } else {
        grid.classList.remove('list-view');
        gridBtn?.classList.add('active');
        listBtn?.classList.remove('active');
      }
    }
  };

  // ── Sort Shortcut Bar ───────────────────────────────────────
  const SortBar = {
    init() {
      const sortSelect = document.querySelector('[name="sort"]');
      document.querySelectorAll('[data-sort]').forEach(btn => {
        btn.addEventListener('click', () => {
          if (sortSelect) {
            sortSelect.value = btn.dataset.sort;
            btn.closest('form')?.submit();
          }
        });
      });
    }
  };

  // ── Active Filter Pills ─────────────────────────────────────
  const FilterPills = {
    init() {
      const params = new URLSearchParams(window.location.search);
      const container = document.getElementById('activeFilters');
      if (!container) return;

      const pills = [];

      const q = params.get('q');
      if (q) pills.push({ label: `Search: "${q}"`, remove: 'q' });

      const cat = params.get('category');
      if (cat) pills.push({ label: `Category: ${cat}`, remove: 'category' });

      const min = params.get('min_price');
      const max = params.get('max_price');
      if (min && parseInt(min) > 0) pills.push({ label: `Min: Rs. ${parseInt(min).toLocaleString()}`, remove: 'min_price' });
      if (max && parseInt(max) < 500000) pills.push({ label: `Max: Rs. ${parseInt(max).toLocaleString()}`, remove: 'max_price' });

      const sort = params.get('sort');
      const sortLabels = { price_asc: 'Price ↑', price_desc: 'Price ↓', rating: 'Top Rated' };
      if (sort && sortLabels[sort]) pills.push({ label: `Sort: ${sortLabels[sort]}`, remove: 'sort' });

      if (pills.length === 0) { container.style.display = 'none'; return; }

      container.innerHTML = pills.map(p => `
        <span class="filter-pill" onclick="ShopPage.removePill('${p.remove}')">
          ${p.label} <i class="fas fa-times" style="margin-left:6px;font-size:.7rem;opacity:.7;"></i>
        </span>
      `).join('');
      container.style.display = 'flex';
    }
  };

  // ── Scroll to Top ───────────────────────────────────────────
  const ScrollTop = {
    init() {
      const btn = document.getElementById('scrollTop');
      if (!btn) return;
      window.addEventListener('scroll', () => {
        btn.classList.toggle('visible', window.scrollY > 400);
      });
      btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    }
  };

  // ── Skeleton Loader on Filter Submit ───────────────────────
  const SkeletonLoader = {
    init() {
      const form = document.querySelector('form[action="shop.php"]');
      const grid = document.querySelector('.product-grid');
      form?.addEventListener('submit', () => {
        if (!grid) return;
        const count = grid.children.length || 6;
        grid.innerHTML = Array.from({ length: count }, () => `
          <div class="glass-card" style="border:1px solid var(--border);padding:16px;border-radius:var(--radius);">
            <div class="skeleton skeleton-img" style="margin-bottom:14px;height:200px;"></div>
            <div class="skeleton skeleton-text wide"></div>
            <div class="skeleton skeleton-text mid"></div>
            <div class="skeleton skeleton-text short"></div>
          </div>
        `).join('');
      });
    }
  };

  // ── Product Card Quick Actions Tooltip ─────────────────────
  const QuickActions = {
    init() {
      document.querySelectorAll('.product-card').forEach(card => {
        card.addEventListener('mouseenter', () => {
          card.querySelector('.quick-actions')?.classList.add('visible');
        });
        card.addEventListener('mouseleave', () => {
          card.querySelector('.quick-actions')?.classList.remove('visible');
        });
      });
    }
  };

  // ── Public API ──────────────────────────────────────────────
  window.ShopPage = {
    removePill(param) {
      const url = new URL(window.location.href);
      url.searchParams.delete(param);
      url.searchParams.delete('page');
      window.location.href = url.toString();
    }
  };

  // ── Init ────────────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    PriceSlider.init();
    ViewToggle.init();
    SortBar.init();
    FilterPills.init();
    ScrollTop.init();
    SkeletonLoader.init();
    QuickActions.init();
  });

})();
