// ============================================================
// ShopEase AI — Admin Panel Module
// ============================================================

(function AdminModule() {
  'use strict';

  const SITE_URL = () => document.getElementById('siteUrl')?.value || '';
  const CSRF     = () => document.getElementById('csrfToken')?.value || '';
  const $  = (id) => document.getElementById(id);
  const $$ = (sel) => document.querySelectorAll(sel);

  // ── Sidebar Navigation ───────────────────────────────────────
  const Sidebar = {
    init() {
      const toggle = $('sidebarToggle');
      const sidebar = document.querySelector('.admin-sidebar');
      const overlay = $('sidebarOverlay');

      toggle?.addEventListener('click', () => {
        sidebar?.classList.toggle('open');
        overlay?.classList.toggle('visible');
      });

      overlay?.addEventListener('click', () => {
        sidebar?.classList.remove('open');
        overlay.classList.remove('visible');
      });

      // Active nav item
      $$('.admin-nav-link').forEach(link => {
        if (link.href === window.location.href ||
            window.location.pathname.includes(link.getAttribute('href'))) {
          link.classList.add('active');
        }
      });
    }
  };

  // ── SSE Real-Time Notifications ─────────────────────────────
  const LiveNotifications = {
    source     : null,
    count      : 0,
    seenIds    : new Set(),

    init() {
      const bell = $('adminNotifBell');
      if (!bell) return;

      this.connect();
    },

    connect() {
      if (!window.EventSource) return;

      this.source = new EventSource(`${SITE_URL()}/api/notify.php`);

      this.source.onmessage = (e) => {
        try {
          const data = JSON.parse(e.data);
          if (data.type === 'ping') return;
          if (this.seenIds.has(data.id)) return;

          this.seenIds.add(data.id);
          this.count++;
          this.updateBadge();
          this.addToDropdown(data);
          this.playSound();
        } catch {}
      };

      this.source.onerror = () => {
        this.source?.close();
        setTimeout(() => this.connect(), 8000);
      };
    },

    updateBadge() {
      const badge = $('adminNotifCount');
      if (badge) {
        badge.textContent = this.count;
        badge.style.display = this.count > 0 ? 'flex' : 'none';
        badge.classList.add('badge-pop');
        setTimeout(() => badge.classList.remove('badge-pop'), 500);
      }
    },

    addToDropdown(notif) {
      const list = $('adminNotifList');
      if (!list) return;

      const icons = {
        new_order   : 'fa-shopping-bag text-primary',
        low_stock   : 'fa-exclamation-triangle text-warning',
        fraud_alert : 'fa-shield-alt text-danger',
        new_review  : 'fa-star text-yellow'
      };

      const div = document.createElement('div');
      div.className = 'admin-notif-item new';
      div.innerHTML = `
        <div class="notif-icon">
          <i class="fas ${icons[notif.type] || 'fa-bell'}"></i>
        </div>
        <div class="notif-body">
          <div class="notif-title">${escHtml(notif.title)}</div>
          <div class="notif-msg">${escHtml(notif.message)}</div>
          <div class="notif-time">Just now</div>
        </div>
      `;
      list.prepend(div);

      // Toast in bottom corner
      if (typeof Toast !== 'undefined') {
        const typeMap = { new_order: 'success', low_stock: 'warning', fraud_alert: 'error' };
        Toast.show(`🔔 ${notif.title}: ${notif.message}`, typeMap[notif.type] || 'info');
      }
    },

    playSound() {
      try {
        const ctx  = new AudioContext();
        const osc  = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.frequency.setValueAtTime(880, ctx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(440, ctx.currentTime + 0.2);
        gain.gain.setValueAtTime(0.1, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.3);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.3);
      } catch {}
    }
  };

  // ── Admin Dashboard Charts ───────────────────────────────────
  const DashboardCharts = {
    async init() {
      // Wait for ShopCharts to be ready
      if (!window.ShopCharts) return;

      await window.ShopCharts.loadChartJs();

      this.renderMiniCharts();
      this.renderMainSalesChart();
      this.renderCategoryChart();
      this.renderOrderStatusChart();
      this.animateStatCards();
    },

    renderMiniCharts() {
      // Mini sparklines on stat cards
      $$('canvas[data-mini-chart]').forEach(canvas => {
        const raw = canvas.dataset.miniChart;
        try {
          const data = JSON.parse(raw);
          const color = canvas.dataset.color || '#6c63ff';
          new Chart(canvas.getContext('2d'), {
            type: 'line',
            data: {
              labels: data.map((_, i) => i),
              datasets: [{
                data,
                borderColor     : color,
                backgroundColor : color + '22',
                fill            : true,
                tension         : 0.5,
                pointRadius     : 0,
                borderWidth     : 2
              }]
            },
            options: {
              responsive: true,
              plugins   : { legend: { display: false } },
              scales    : { x: { display: false }, y: { display: false } },
              animation : { duration: 800 }
            }
          });
        } catch {}
      });
    },

    renderMainSalesChart() {
      const canvas = $('mainSalesChart');
      if (!canvas) return;

      const labels = JSON.parse(canvas.dataset.labels || '[]');
      const revenue = JSON.parse(canvas.dataset.revenue || '[]');
      const orders  = JSON.parse(canvas.dataset.orders  || '[]');

      window.ShopCharts?.renderSalesChart('mainSalesChart', labels, revenue, orders);
    },

    renderCategoryChart() {
      const canvas = $('categoryRevenueChart');
      if (!canvas) return;
      const labels = JSON.parse(canvas.dataset.labels || '[]');
      const data   = JSON.parse(canvas.dataset.values || '[]');
      window.ShopCharts?.renderDoughnutChart('categoryRevenueChart', labels, data, 'Categories');
    },

    renderOrderStatusChart() {
      const canvas = $('orderStatusChart');
      if (!canvas) return;
      const labels = JSON.parse(canvas.dataset.labels || '[]');
      const data   = JSON.parse(canvas.dataset.values || '[]');
      window.ShopCharts?.renderBarChart('orderStatusChart', labels, data, 'Orders');
    },

    animateStatCards() {
      $$('[data-counter]').forEach(el => {
        const obs = new IntersectionObserver(([entry]) => {
          if (entry.isIntersecting) {
            window.ShopCharts?.animateCounter(
              el,
              parseFloat(el.dataset.counter) || 0,
              1200,
              el.dataset.prefix || '',
              el.dataset.suffix || ''
            );
            obs.disconnect();
          }
        });
        obs.observe(el);
      });
    }
  };

  // ── Data Table: Search + Sort + Pagination ───────────────────
  const DataTable = {
    init(tableId) {
      const table = $(tableId);
      if (!table) return;

      const searchInput = $(`${tableId}Search`);
      const rows = Array.from(table.querySelectorAll('tbody tr'));

      // Search
      searchInput?.addEventListener('input', () => {
        const q = searchInput.value.toLowerCase();
        rows.forEach(r => {
          r.style.display = r.textContent.toLowerCase().includes(q) ? '' : 'none';
        });
        this.updateRowCount(tableId, rows.filter(r => r.style.display !== 'none').length);
      });

      // Column Sort
      table.querySelectorAll('th[data-sort]').forEach(th => {
        th.style.cursor = 'pointer';
        th.addEventListener('click', () => {
          const col    = parseInt(th.dataset.sort);
          const asc    = th.dataset.order !== 'asc';
          th.dataset.order = asc ? 'asc' : 'desc';

          rows.sort((a, b) => {
            const aVal = a.cells[col]?.textContent.trim() || '';
            const bVal = b.cells[col]?.textContent.trim() || '';
            const num  = !isNaN(parseFloat(aVal)) && !isNaN(parseFloat(bVal));
            if (num) return asc ? parseFloat(aVal) - parseFloat(bVal) : parseFloat(bVal) - parseFloat(aVal);
            return asc ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal);
          });

          const tbody = table.querySelector('tbody');
          rows.forEach(r => tbody.appendChild(r));
        });
      });
    },

    updateRowCount(tableId, count) {
      const counter = $(`${tableId}Count`);
      if (counter) counter.textContent = `${count} records`;
    }
  };

  // ── Inline Editable Fields ───────────────────────────────────
  const InlineEdit = {
    init() {
      $$('[data-inline-edit]').forEach(el => {
        el.addEventListener('dblclick', () => this.startEdit(el));
      });
    },

    async startEdit(el) {
      const original = el.textContent.trim();
      const field    = el.dataset.inlineEdit;
      const id       = el.dataset.id;
      const type     = el.dataset.type || 'text';

      const input = document.createElement('input');
      input.type  = type;
      input.value = original;
      input.style.cssText = 'width:100%;padding:4px 8px;background:rgba(108,99,255,.1);border:1px solid var(--primary);border-radius:6px;color:var(--text-primary);font-size:inherit;';

      el.textContent = '';
      el.appendChild(input);
      input.focus();
      input.select();

      const save = async () => {
        const newVal = input.value.trim();
        el.textContent = newVal || original;

        if (newVal === original) return;

        try {
          const res = await fetch(`${SITE_URL()}/api/admin-edit.php`, {
            method : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body   : JSON.stringify({ id, field, value: newVal, csrf: CSRF() })
          });
          const data = await res.json();
          if (data.success) {
            el.style.color = 'var(--success)';
            setTimeout(() => el.style.color = '', 1500);
          } else {
            el.textContent = original;
            if (typeof Toast !== 'undefined') Toast.show(data.message || 'Update failed', 'error');
          }
        } catch {
          el.textContent = original;
        }
      };

      input.addEventListener('blur',   save);
      input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter')  { e.preventDefault(); input.blur(); }
        if (e.key === 'Escape') { el.textContent = original; }
      });
    }
  };

  // ── Bulk Action Handler ──────────────────────────────────────
  const BulkActions = {
    init() {
      const selectAll = $('selectAll');
      if (!selectAll) return;

      selectAll.addEventListener('change', () => {
        $$('[data-row-check]').forEach(cb => cb.checked = selectAll.checked);
        this.updateCount();
      });

      $$('[data-row-check]').forEach(cb => {
        cb.addEventListener('change', () => this.updateCount());
      });

      $('bulkActionBtn')?.addEventListener('click', () => this.execute());
    },

    updateCount() {
      const count = $$('[data-row-check]:checked').length;
      const label = $('bulkSelectedCount');
      if (label) label.textContent = count;
      const bar = $('bulkActionBar');
      if (bar) bar.style.display = count > 0 ? 'flex' : 'none';
    },

    async execute() {
      const action = $('bulkActionSelect')?.value;
      const ids    = Array.from($$('[data-row-check]:checked')).map(cb => cb.value);
      if (!action || !ids.length) return;

      if (!confirm(`Apply "${action}" to ${ids.length} selected items?`)) return;

      try {
        const res  = await fetch(`${SITE_URL()}/api/admin-bulk.php`, {
          method : 'POST',
          headers: { 'Content-Type': 'application/json' },
          body   : JSON.stringify({ action, ids, csrf: CSRF() })
        });
        const data = await res.json();
        if (data.success) {
          if (typeof Toast !== 'undefined') Toast.show(data.message || 'Done!', 'success');
          setTimeout(() => location.reload(), 1200);
        } else {
          if (typeof Toast !== 'undefined') Toast.show(data.message || 'Action failed', 'error');
        }
      } catch {
        if (typeof Toast !== 'undefined') Toast.show('Network error', 'error');
      }
    }
  };

  // ── Modal Manager ────────────────────────────────────────────
  const AdminModal = {
    open(modalId, data = {}) {
      const modal = $(modalId);
      if (!modal) return;

      // Fill data-modal-* fields
      Object.entries(data).forEach(([key, val]) => {
        const el = modal.querySelector(`[data-modal-${key}]`);
        if (el) {
          if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA' || el.tagName === 'SELECT') {
            el.value = val;
          } else {
            el.textContent = val;
          }
        }
      });

      modal.classList.add('open');
      document.body.style.overflow = 'hidden';

      modal.addEventListener('click', (e) => {
        if (e.target === modal) this.close(modalId);
      });
    },

    close(modalId) {
      $(modalId)?.classList.remove('open');
      document.body.style.overflow = '';
    }
  };

  // ── Export Table to CSV ──────────────────────────────────────
  function exportToCSV(tableId, filename = 'export.csv') {
    const table = $(tableId);
    if (!table) return;

    const rows   = Array.from(table.querySelectorAll('tr'));
    const csv    = rows.map(row => {
      return Array.from(row.querySelectorAll('th,td'))
        .map(cell => `"${cell.textContent.trim().replace(/"/g, '""')}"`)
        .join(',');
    }).join('\n');

    const blob = new Blob([csv], { type: 'text/csv' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.click();
    URL.revokeObjectURL(url);
    if (typeof Toast !== 'undefined') Toast.show('CSV exported successfully!', 'success');
  }

  // ── Date Range Picker ────────────────────────────────────────
  const DateRange = {
    init() {
      const presets = $$('[data-date-preset]');
      presets.forEach(btn => {
        btn.addEventListener('click', () => {
          presets.forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
          const days = parseInt(btn.dataset.datePreset);
          const from = new Date();
          from.setDate(from.getDate() - days);
          const fromEl = $('filterDateFrom');
          const toEl   = $('filterDateTo');
          if (fromEl) fromEl.value = from.toISOString().split('T')[0];
          if (toEl)   toEl.value   = new Date().toISOString().split('T')[0];
        });
      });
    }
  };

  // ── Inventory Live Bar ───────────────────────────────────────
  const InventoryBars = {
    init() {
      $$('[data-stock-bar]').forEach(bar => {
        const stock  = parseInt(bar.dataset.stock)    || 0;
        const max    = parseInt(bar.dataset.stockMax) || 100;
        const pct    = Math.min(100, (stock / max) * 100);
        const fill   = bar.querySelector('.stock-bar-fill');
        if (fill) {
          fill.style.setProperty('--progress-width', pct + '%');
          fill.style.width = pct + '%';
          fill.style.background = pct > 50 ? '#10b981' : pct > 20 ? '#fbbf24' : '#ef4444';
          fill.classList.add('progress-bar-fill');
        }
      });
    }
  };

  // ── Auto-Refresh Dashboard ──────────────────────────────────
  const AutoRefresh = {
    interval: null,
    start(seconds = 30) {
      this.interval = setInterval(() => {
        const el = $('lastRefreshed');
        if (el) el.textContent = 'Refreshing…';
        location.reload();
      }, seconds * 1000);
    },
    stop() { clearInterval(this.interval); }
  };

  // ── Helpers ──────────────────────────────────────────────────
  function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
  }

  // ── Public API ───────────────────────────────────────────────
  window.AdminPanel = {
    DataTable,
    AdminModal,
    BulkActions,
    AutoRefresh,
    exportToCSV,
    openModal : (id, data) => AdminModal.open(id, data),
    closeModal: (id)       => AdminModal.close(id)
  };

  // ── Init ────────────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    Sidebar.init();
    LiveNotifications.init();
    InlineEdit.init();
    BulkActions.init();
    DateRange.init();
    InventoryBars.init();

    // Init data tables found on page
    $$('[data-datatable]').forEach(t => DataTable.init(t.id));

    // Init dashboard charts if on dashboard page
    window.addEventListener('chartsReady', () => DashboardCharts.init());
    if (window.ShopCharts) DashboardCharts.init();

    // Confirm delete buttons
    $$('[data-confirm-delete]').forEach(btn => {
      btn.addEventListener('click', (e) => {
        if (!confirm(btn.dataset.confirmDelete || 'Are you sure you want to delete this?')) {
          e.preventDefault();
        }
      });
    });

    // Image preview on file input
    $$('input[type="file"][data-preview]').forEach(input => {
      input.addEventListener('change', () => {
        const preview = $(input.dataset.preview);
        if (!preview || !input.files[0]) return;
        const reader = new FileReader();
        reader.onload = (e) => { preview.src = e.target.result; };
        reader.readAsDataURL(input.files[0]);
      });
    });

    // Tooltips on [data-tooltip]
    $$('[data-tooltip]').forEach(el => {
      el.title = el.dataset.tooltip;
    });

    // Export buttons
    $$('[data-export-csv]').forEach(btn => {
      btn.addEventListener('click', () => {
        exportToCSV(btn.dataset.exportCsv, btn.dataset.filename || 'export.csv');
      });
    });
  });

})();
