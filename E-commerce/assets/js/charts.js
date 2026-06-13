// ============================================================
// ShopEase AI — Charts & Analytics Module
// ============================================================

(function ChartsModule() {
  'use strict';

  // ── Shared Palette ───────────────────────────────────────────
  const COLORS = {
    primary   : '#6c63ff',
    secondary : '#a78bfa',
    success   : '#10b981',
    warning   : '#fbbf24',
    danger    : '#ef4444',
    info      : '#06b6d4',
    gradient1 : ['rgba(108,99,255,0.8)', 'rgba(108,99,255,0.05)'],
    gradient2 : ['rgba(16,185,129,0.8)', 'rgba(16,185,129,0.05)'],
    gradient3 : ['rgba(251,191,36,0.8)',  'rgba(251,191,36,0.05)'],
    gradient4 : ['rgba(6,182,212,0.8)',   'rgba(6,182,212,0.05)'],
    palette   : ['#6c63ff','#10b981','#fbbf24','#06b6d4','#f472b6','#a78bfa','#ef4444','#34d399']
  };

  // ── Gradient Helper ──────────────────────────────────────────
  function makeGradient(ctx, colorPair) {
    const grad = ctx.createLinearGradient(0, 0, 0, ctx.canvas.height);
    grad.addColorStop(0, colorPair[0]);
    grad.addColorStop(1, colorPair[1]);
    return grad;
  }

  // ── Load Chart.js Dynamically ────────────────────────────────
  async function loadChartJs() {
    if (window.Chart) return window.Chart;
    return new Promise((resolve, reject) => {
      const s = document.createElement('script');
      s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js';
      s.onload  = () => resolve(window.Chart);
      s.onerror = reject;
      document.head.appendChild(s);
    });
  }

  // ── Chart.js Global Defaults ─────────────────────────────────
  function applyGlobalDefaults(Chart) {
    Chart.defaults.color              = '#94a3b8';
    Chart.defaults.borderColor        = 'rgba(255,255,255,0.06)';
    Chart.defaults.font.family        = "'Inter', 'Outfit', sans-serif";
    Chart.defaults.plugins.legend.labels.usePointStyle = true;
    Chart.defaults.plugins.legend.labels.padding       = 16;
    Chart.defaults.plugins.tooltip.backgroundColor     = 'rgba(15,15,35,0.92)';
    Chart.defaults.plugins.tooltip.borderColor         = 'rgba(108,99,255,0.4)';
    Chart.defaults.plugins.tooltip.borderWidth         = 1;
    Chart.defaults.plugins.tooltip.padding             = 12;
    Chart.defaults.plugins.tooltip.titleFont           = { weight: '700', size: 13 };
    Chart.defaults.plugins.tooltip.bodyFont            = { size: 12 };
    Chart.defaults.plugins.tooltip.cornerRadius        = 8;
  }

  // ── Sales Line Chart ─────────────────────────────────────────
  function renderSalesChart(canvasId, labels, data, data2 = null) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;

    const ctx = canvas.getContext('2d');

    const datasets = [{
      label         : 'Revenue (Rs.)',
      data          : data,
      borderColor   : COLORS.primary,
      backgroundColor: makeGradient(ctx, COLORS.gradient1),
      fill          : true,
      tension       : 0.45,
      pointRadius   : 4,
      pointHoverRadius: 7,
      pointBackgroundColor: COLORS.primary,
      borderWidth   : 2.5
    }];

    if (data2) {
      datasets.push({
        label         : 'Orders',
        data          : data2,
        borderColor   : COLORS.success,
        backgroundColor: makeGradient(ctx, COLORS.gradient2),
        fill          : true,
        tension       : 0.45,
        pointRadius   : 4,
        pointHoverRadius: 7,
        pointBackgroundColor: COLORS.success,
        borderWidth   : 2,
        yAxisID       : 'y2'
      });
    }

    return new Chart(ctx, {
      type: 'line',
      data: { labels, datasets },
      options: {
        responsive       : true,
        maintainAspectRatio: false,
        interaction      : { mode: 'index', intersect: false },
        plugins          : {
          legend: { display: !!data2 },
          tooltip: {
            callbacks: {
              label: (ctx) => {
                const label = ctx.dataset.label || '';
                const val   = ctx.parsed.y;
                return label.includes('Revenue')
                  ? ` ${label}: Rs. ${val.toLocaleString('en-PK')}`
                  : ` ${label}: ${val}`;
              }
            }
          }
        },
        scales: {
          x : { grid: { display: false }, ticks: { font: { size: 11 } } },
          y : {
            position: 'left',
            grid    : { color: 'rgba(255,255,255,0.05)' },
            ticks   : {
              font: { size: 11 },
              callback: (v) => 'Rs. ' + (v >= 1000 ? (v/1000).toFixed(0) + 'K' : v)
            }
          },
          ...(data2 ? {
            y2: {
              position: 'right',
              grid    : { display: false },
              ticks   : { font: { size: 11 } }
            }
          } : {})
        }
      }
    });
  }

  // ── Bar Chart ────────────────────────────────────────────────
  function renderBarChart(canvasId, labels, data, label = 'Value', colorIndex = 0) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;

    const ctx    = canvas.getContext('2d');
    const colors = COLORS.palette;

    return new Chart(ctx, {
      type: 'bar',
      data: {
        labels,
        datasets: [{
          label,
          data,
          backgroundColor: Array.isArray(data[0])
            ? colors
            : data.map((_, i) => colors[i % colors.length] + 'cc'),
          borderColor    : colors[colorIndex % colors.length],
          borderWidth    : 1.5,
          borderRadius   : 6,
          hoverBackgroundColor: colors[colorIndex % colors.length]
        }]
      },
      options: {
        responsive          : true,
        maintainAspectRatio : false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false }, ticks: { font: { size: 11 } } },
          y: {
            grid : { color: 'rgba(255,255,255,0.05)' },
            ticks: { font: { size: 11 } }
          }
        }
      }
    });
  }

  // ── Doughnut Chart ───────────────────────────────────────────
  function renderDoughnutChart(canvasId, labels, data, title = '') {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;

    const ctx = canvas.getContext('2d');

    return new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels,
        datasets: [{
          data,
          backgroundColor: COLORS.palette.slice(0, data.length).map(c => c + 'cc'),
          borderColor    : COLORS.palette.slice(0, data.length),
          borderWidth    : 2,
          hoverOffset    : 8
        }]
      },
      options: {
        responsive          : true,
        maintainAspectRatio : false,
        cutout              : '68%',
        plugins: {
          legend: {
            position: 'right',
            labels  : { font: { size: 11 }, padding: 12 }
          },
          tooltip: {
            callbacks: {
              label: (ctx) => ` ${ctx.label}: ${ctx.formattedValue} (${Math.round(ctx.parsed / ctx.dataset.data.reduce((a,b) => a+b, 0) * 100)}%)`
            }
          }
        }
      },
      plugins: title ? [{
        id: 'centerText',
        beforeDraw(chart) {
          const { width, height, ctx: c } = chart;
          c.save();
          c.font        = `bold 14px Inter`;
          c.fillStyle   = '#94a3b8';
          c.textAlign   = 'center';
          c.textBaseline = 'middle';
          c.fillText(title, width / 2, height / 2);
          c.restore();
        }
      }] : []
    });
  }

  // ── Horizontal Bar Chart ─────────────────────────────────────
  function renderHorizontalBar(canvasId, labels, data, label = 'Value') {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;
    const ctx = canvas.getContext('2d');

    return new Chart(ctx, {
      type: 'bar',
      data: {
        labels,
        datasets: [{
          label,
          data,
          backgroundColor: COLORS.palette.slice(0, data.length).map(c => c + 'bb'),
          borderColor    : COLORS.palette.slice(0, data.length),
          borderWidth    : 1.5,
          borderRadius   : 4
        }]
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { font: { size: 11 } } },
          y: { grid: { display: false }, ticks: { font: { size: 11 } } }
        }
      }
    });
  }

  // ── Radar / Spider Chart ─────────────────────────────────────
  function renderRadarChart(canvasId, labels, datasets) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;
    const ctx = canvas.getContext('2d');

    return new Chart(ctx, {
      type: 'radar',
      data: {
        labels,
        datasets: datasets.map((ds, i) => ({
          ...ds,
          borderColor     : COLORS.palette[i % COLORS.palette.length],
          backgroundColor : COLORS.palette[i % COLORS.palette.length] + '22',
          pointRadius     : 4,
          borderWidth     : 2
        }))
      },
      options: {
        responsive          : true,
        maintainAspectRatio : false,
        scales: {
          r: {
            grid       : { color: 'rgba(255,255,255,0.08)' },
            angleLines : { color: 'rgba(255,255,255,0.08)' },
            ticks      : { backdropColor: 'transparent', font: { size: 10 } }
          }
        }
      }
    });
  }

  // ── Real-Time Chart Updater ──────────────────────────────────
  function createRealTimeChart(canvasId, label, maxPoints = 20) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return null;
    const ctx = canvas.getContext('2d');

    const chartData = {
      labels: [],
      datasets: [{
        label,
        data            : [],
        borderColor     : COLORS.primary,
        backgroundColor : makeGradient(ctx, COLORS.gradient1),
        fill            : true,
        tension         : 0.4,
        pointRadius     : 0,
        borderWidth     : 2
      }]
    };

    const chart = new Chart(ctx, {
      type   : 'line',
      data   : chartData,
      options: {
        responsive          : true,
        maintainAspectRatio : false,
        animation           : { duration: 300 },
        plugins: { legend: { display: false } },
        scales: {
          x: { display: false },
          y: {
            grid : { color: 'rgba(255,255,255,0.05)' },
            ticks: { font: { size: 10 } }
          }
        }
      }
    });

    return {
      push(value) {
        const now = new Date().toLocaleTimeString('en-US', { hour12: false });
        chartData.labels.push(now);
        chartData.datasets[0].data.push(value);
        if (chartData.labels.length > maxPoints) {
          chartData.labels.shift();
          chartData.datasets[0].data.shift();
        }
        chart.update();
      },
      destroy() { chart.destroy(); }
    };
  }

  // ── Animated Number Counter ──────────────────────────────────
  function animateCounter(el, target, duration = 1500, prefix = '', suffix = '') {
    if (!el) return;
    const start     = 0;
    const startTime = performance.now();

    function update(now) {
      const elapsed  = now - startTime;
      const progress = Math.min(elapsed / duration, 1);
      const eased    = 1 - Math.pow(1 - progress, 3); // ease-out cubic
      const current  = Math.floor(start + eased * (target - start));
      el.textContent = prefix + current.toLocaleString('en-PK') + suffix;
      if (progress < 1) requestAnimationFrame(update);
    }

    requestAnimationFrame(update);
  }

  // ── Initialize All Charts on Page ───────────────────────────
  async function initPageCharts() {
    const Chart = await loadChartJs().catch(() => null);
    if (!Chart) return;

    applyGlobalDefaults(Chart);

    // Dispatch event so admin.js can pick up
    window.dispatchEvent(new CustomEvent('chartsReady', { detail: {
      Chart,
      renderSalesChart,
      renderBarChart,
      renderDoughnutChart,
      renderHorizontalBar,
      renderRadarChart,
      createRealTimeChart,
      animateCounter
    }}));
  }

  // ── Public API ───────────────────────────────────────────────
  window.ShopCharts = {
    init               : initPageCharts,
    loadChartJs,
    renderSalesChart,
    renderBarChart,
    renderDoughnutChart,
    renderHorizontalBar,
    renderRadarChart,
    createRealTimeChart,
    animateCounter,
    COLORS
  };

  // ── Auto Init ───────────────────────────────────────────────
  document.addEventListener('DOMContentLoaded', () => {
    // Animate counters
    document.querySelectorAll('[data-counter]').forEach(el => {
      const target = parseFloat(el.dataset.counter) || 0;
      const prefix = el.dataset.prefix || '';
      const suffix = el.dataset.suffix || '';
      const obs    = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
          animateCounter(el, target, 1500, prefix, suffix);
          obs.disconnect();
        }
      });
      obs.observe(el);
    });

    // Init charts if any canvas elements exist
    if (document.querySelector('canvas[data-chart]')) {
      initPageCharts();
    }
  });

})();
