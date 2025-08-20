// public/static/js/cartera-home.js
const CTRL = '../app/controller/CarteraHomeController.php';

let chartAprobadas = null;

/* =============== Utils =============== */
const fmtCOP = (n) =>
  new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 })
    .format(Number(n || 0));

function setText(id, value) {
  const el = document.getElementById(id);
  if (el) el.textContent = value;
}

function ensureChartJs() {
  return new Promise((resolve, reject) => {
    if (window.Chart) return resolve();
    const s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1';
    s.onload = () => resolve();
    s.onerror = () => reject(new Error('No se pudo cargar Chart.js'));
    document.head.appendChild(s);
  });
}

/* =============== KPIs =============== */
async function cargarKpis() {
  const res = await fetch(`${CTRL}?action=kpis`, { cache: 'no-store' });
  const json = await res.json();
  if (!json?.success) throw new Error(json?.message || 'Error KPIs');

  const k = json.data || {};

  // Soporta estructura PLANA o ANIDADA:
  const plana = (typeof k.aprobadas === 'number') || ('monto_aprobado_cop' in k);

  if (plana) {
    // PLANA (compat)
    setText('kpi-total-aprobadas', String(k.aprobadas || 0));
    setText('kpi-monto-aprobado', fmtCOP(k.monto_aprobado_cop));

    setText('kpi-total-pendientes', String(k.pendientes || 0));
    setText('kpi-monto-pendiente', fmtCOP(k.monto_pendiente_cop));

    setText('kpi-total-estudio', String(k.en_estudio || 0));
    setText('kpi-monto-estudio', fmtCOP(k.monto_en_estudio_cop));

    setText('kpi-total-rechazadas', String(k.rechazadas || 0));
    setText('kpi-monto-rechazado', fmtCOP(k.monto_rechazado_cop));
  } else {
    // ANIDADA: { aprobadas:{count,monto}, pendientes:{...}, en_estudio:{...}, rechazadas:{...} }
    const a = k.aprobadas   || {};
    const p = k.pendientes  || {};
    const e = k.en_estudio  || {};
    const r = k.rechazadas  || {};

    setText('kpi-total-aprobadas', String(a.count || 0));
    setText('kpi-monto-aprobado', fmtCOP(a.monto));

    setText('kpi-total-pendientes', String(p.count || 0));
    setText('kpi-monto-pendiente', fmtCOP(p.monto));

    setText('kpi-total-estudio', String(e.count || 0));
    setText('kpi-monto-estudio', fmtCOP(e.monto));

    setText('kpi-total-rechazadas', String(r.count || 0));
    setText('kpi-monto-rechazado', fmtCOP(r.monto));
  }
}

/* =============== Serie por hora =============== */
function horasDesde7Hasta23() {
  const labels = [];
  for (let h = 7; h <= 23; h++) labels.push(String(h).padStart(2, '0') + ':00');
  return labels;
}

async function cargarSerie() {
  const desde = 7, hasta = 23;
  const res = await fetch(`${CTRL}?action=serie&desde=${desde}&hasta=${hasta}`, { cache: 'no-store' });
  const json = await res.json();
  if (!json?.success) throw new Error(json?.message || 'Error serie');

  const labels = Array.isArray(json.data?.labels) && json.data.labels.length
    ? json.data.labels
    : horasDesde7Hasta23();
  const data = Array.isArray(json.data?.data) ? json.data.data : [];

  const canvas = document.getElementById('chart-aprobadas');
  if (!canvas) return;

  if (chartAprobadas) chartAprobadas.destroy();

  chartAprobadas = new Chart(canvas.getContext('2d'), {
    type: 'line',
    data: {
      labels,
      datasets: [{
        label: 'Crédito aprobado (COP)',
        data,
        fill: true,
        borderColor: '#1E88E5',
        backgroundColor: 'rgba(30,136,229,0.12)',
        tension: 0.3,
        pointRadius: 3,
        pointBackgroundColor: '#1E88E5',
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          ticks: { callback: (v) => fmtCOP(v).replace(/\s/g, '\u00A0') }
        }
      },
      plugins: {
        legend: { labels: { color: '#333' } },
        tooltip: { callbacks: { label: (ctx) => ` ${fmtCOP(ctx.parsed.y)}` } }
      }
    }
  });
}

/* =============== Boot =============== */
document.addEventListener('DOMContentLoaded', async () => {
  try {
    await ensureChartJs();
    await cargarKpis();
    await cargarSerie();
  } catch (e) {
    console.error(e);
  }
});
