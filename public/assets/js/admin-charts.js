/* Chart.js and world-map helpers for the admin dashboard. */
window.adminCharts = {
  traffic(id, labels, visitors, views) {
    const el = document.getElementById(id);
    if (!el || !window.Chart) return;
    const fmt = (l) => (l.length === 7 ? new Date(l + '-01').toLocaleDateString('en-GB', { month: 'short', year: '2-digit' }) : new Date(l).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }));
    new Chart(el, {
      type: 'line',
      data: {
        labels: labels.map(fmt),
        datasets: [
          { label: 'Visitors', data: visitors, borderColor: '#ba6827', backgroundColor: 'rgba(186,104,39,.12)', fill: true, tension: .35, pointRadius: 2, borderWidth: 2 },
          { label: 'Page views', data: views, borderColor: '#8d817a', borderDash: [4, 4], fill: false, tension: .35, pointRadius: 0, borderWidth: 1.5 },
        ],
      },
      options: {
        responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f0ebe6' } }, x: { grid: { display: false }, ticks: { maxTicksLimit: 10 } } },
      },
    });
  },
  doughnut(id, labels, values) {
    const el = document.getElementById(id);
    if (!el || !window.Chart || !values.length) return;
    new Chart(el, {
      type: 'doughnut',
      data: { labels, datasets: [{ data: values, backgroundColor: ['#ba6827', '#e3a874', '#6f5a4b', '#c9b8aa', '#2f7a4f', '#34497a', '#8a6100'], borderWidth: 0 }] },
      options: { responsive: true, maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'right', labels: { boxWidth: 10, usePointStyle: true } } } },
    });
  },
  map(id, values) {
    const shades = (vals) => {
      const nums = Object.values(vals).map(Number);
      const max = Math.max(1, ...nums);
      const from = [246, 213, 187], to = [186, 104, 39];
      const scale = {}, keys = {};
      Object.entries(vals).forEach(([code, v]) => {
        const t = Math.sqrt(Number(v) / max);
        const c = from.map((f, i) => Math.round(f + (to[i] - f) * t));
        scale[code] = `rgb(${c.join(',')})`;
        keys[code] = code;
      });
      return { scale, values: keys };
    };
    const el = document.getElementById(id);
    if (!el || !window.jsVectorMap) return;
    // eslint-disable-next-line no-new
    new jsVectorMap({
      selector: '#' + id, map: 'world', zoomButtons: true, zoomOnScroll: false,
      regionStyle: { initial: { fill: '#e9e1da', stroke: '#fff', strokeWidth: .4 }, hover: { fill: '#d9a57a' } },
      // Colours are computed here (light → brand colour) so every country with visitors is shaded consistently.
      series: { regions: [{ attribute: 'fill', ...shades(values) }] },
      onRegionTooltipShow(event, tooltip, code) {
        const v = values[code] || 0;
        tooltip.text(`${tooltip.text()} – ${v} visitor${v === 1 ? '' : 's'}`);
      },
    });
  },
};
