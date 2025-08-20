// ================================
// Panel Ventas - Ejecutivos
// ================================

// Variables iniciales
let ventasAprobadas    = 0;
let ventasPendientes   = 0;
let ventasRechazadas   = 0;
let ventasRevision     = 0;

let montoAprobadas     = 0;
let montoPendientes    = 0;
let montoRechazadas    = 0;
let montoRevision      = 0;

let labelsMarcas       = [];
let dataAprobadas      = [];
let dataPendientes     = [];
let dataRechazadas     = [];
let dataRevision       = [];

let inventarioProductos = [];

// ================================
// Cargar datos desde el backend
// ================================
async function cargarDatosDashboard() {
  try {
    const usuario = 'ejecutivo1'; // Cambiar por el usuario logueado dinámicamente
    const res = await fetch(`/eventmatch/app/controller/DashboardVentasController.php?usuario=${encodeURIComponent(usuario)}`);
    const json = await res.json();

    if (!json.success) {
      console.error(json.message);
      return;
    }

    const data = json.data;

    // Reset variables
    ventasAprobadas = 0;
    ventasPendientes = 0;
    ventasRechazadas = 0;
    ventasRevision = 0;

    montoAprobadas = 0;
    montoPendientes = 0;
    montoRechazadas = 0;
    montoRevision = 0;

    // Marcas asignadas al usuario
    labelsMarcas = data.marcas || [];
    dataAprobadas = new Array(labelsMarcas.length).fill(0);
    dataPendientes = new Array(labelsMarcas.length).fill(0);
    dataRechazadas = new Array(labelsMarcas.length).fill(0);
    dataRevision = new Array(labelsMarcas.length).fill(0);

    // Procesar ventas agrupadas
    data.ventas.forEach(v => {
      const idx = labelsMarcas.indexOf(v.submarca);
      if (idx === -1) return;

      switch (v.estado) {
        case 'aprobado':
          ventasAprobadas += parseInt(v.cantidad);
          montoAprobadas += parseFloat(v.monto);
          dataAprobadas[idx] = parseInt(v.cantidad);
          break;
        case 'pendiente':
          ventasPendientes += parseInt(v.cantidad);
          montoPendientes += parseFloat(v.monto);
          dataPendientes[idx] = parseInt(v.cantidad);
          break;
        case 'rechazado':
          ventasRechazadas += parseInt(v.cantidad);
          montoRechazadas += parseFloat(v.monto);
          dataRechazadas[idx] = parseInt(v.cantidad);
          break;
        case 'en estudio':
          ventasRevision += parseInt(v.cantidad);
          montoRevision += parseFloat(v.monto);
          dataRevision[idx] = parseInt(v.cantidad);
          break;
      }
    });

    // Inventario
    inventarioProductos = data.inventario || [];

    renderKPIs();
    renderCharts();
    renderTable();
  } catch (error) {
    console.error('Error cargando dashboard:', error);
  }
}

// ================================
// Render KPIs
// ================================
function renderKPIs() {
  document.getElementById('ventas-aprobadas').textContent = ventasAprobadas;
  document.getElementById('ventas-pendientes').textContent = ventasPendientes;
  document.getElementById('ventas-rechazadas').textContent = ventasRechazadas;
  document.getElementById('ventas-revision').textContent = ventasRevision;
}

// ================================
// Charts
// ================================
function renderCharts() {
  const commonOptions = {
    plugins: {
      legend: { display: false },
      tooltip: {
        backgroundColor: '#1f2937',
        titleColor: '#fff',
        bodyColor: '#f3f4f6',
        cornerRadius: 6,
        padding: 10
      }
    },
    responsive: true,
    animation: { duration: 800, easing: 'easeOutQuart' },
    scales: {
      x: { ticks: { color: '#ffffff', font: { weight: 'bold' } }, grid: { color: 'transparent' } },
      y: { ticks: { color: '#ffffff' }, grid: { color: '#e5e7eb', borderDash: [4, 4] } }
    }
  };

  new Chart(document.getElementById('approvedSalesChart'), {
    type: 'bar',
    data: { labels: labelsMarcas, datasets: [{ label: 'Aprobadas', data: dataAprobadas, backgroundColor: '#6ABEA7', borderRadius: 8, barThickness: 32 }] },
    options: commonOptions
  });

  new Chart(document.getElementById('pendingSalesChart'), {
    type: 'bar',
    data: { labels: labelsMarcas, datasets: [{ label: 'Pendientes', data: dataPendientes, backgroundColor: '#F2F3AE', borderRadius: 8, barThickness: 32 }] },
    options: commonOptions
  });

  new Chart(document.getElementById('rejectedSalesChart'), {
    type: 'bar',
    data: { labels: labelsMarcas, datasets: [{ label: 'Rechazadas', data: dataRechazadas, backgroundColor: '#8C1C13', borderRadius: 8, barThickness: 32 }] },
    options: commonOptions
  });

  new Chart(document.getElementById('reviewSalesChart'), {
    type: 'bar',
    data: { labels: labelsMarcas, datasets: [{ label: 'En Revisión', data: dataRevision, backgroundColor: '#BFDBFE', borderRadius: 8, barThickness: 32 }] },
    options: commonOptions
  });

  new Chart(document.getElementById('donutChart'), {
    type: 'doughnut',
    data: {
      labels: ['Aprobadas', 'Pendientes', 'Rechazadas', 'En Revisión'],
      datasets: [{
        data: [montoAprobadas, montoPendientes, montoRechazadas, montoRevision],
        backgroundColor: ['#415D43', '#E9EB87', '#710627', '#93C5FD'],
        hoverOffset: 10
      }]
    },
    options: {
      cutout: '70%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            color: '#374151',
            generateLabels: (chart) => {
              const data = chart.data.datasets[0].data;
              const labels = chart.data.labels;
              return labels.map((label, i) => {
                const cop = data[i] || 0;
                const usd = cop / 4000;
                return {
                  text: `${label}: COP ${cop.toLocaleString('es-CO')} / USD ${usd.toFixed(2)}`,
                  fillStyle: chart.data.datasets[0].backgroundColor[i],
                  strokeStyle: chart.data.datasets[0].backgroundColor[i],
                  index: i
                };
              });
            }
          }
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              const cop = context.raw;
              const usd = cop / 4000;
              return [
                `COP: ${cop.toLocaleString('es-CO', { style: 'currency', currency: 'COP' })}`,
                `USD: ${usd.toLocaleString('en-US', { style: 'currency', currency: 'USD' })}`
              ];
            }
          }
        }
      }
    }
  });
}

// ================================
// Tabla con paginación
// ================================
let currentPage = 1;
const rowsPerPage = 6;
const tableBody = document.getElementById('inventoryBody');
const pageInfo = document.getElementById('pageInfo');

function formatCOP(value) {
  return value.toLocaleString('es-CO', { style: 'currency', currency: 'COP' });
}

function renderTable() {
  tableBody.innerHTML = "";
  const start = (currentPage - 1) * rowsPerPage;
  const end = start + rowsPerPage;
  const pageData = inventarioProductos.slice(start, end);

  pageData.forEach(item => {
    const row = `
      <tr class="hover:bg-gray-50">
        <td class="p-3 font-medium">${item.sku}</td>
        <td class="p-3">${item.marca}</td>
        <td class="p-3">${item.descripcion}</td>
        <td class="p-3 text-right">${formatCOP(item.valor)}</td>
      </tr>`;
    tableBody.innerHTML += row;
  });

  const totalPages = Math.ceil(inventarioProductos.length / rowsPerPage);
  pageInfo.textContent = `Página ${currentPage} de ${totalPages}`;
}

document.getElementById('prevPage').onclick = () => {
  if (currentPage > 1) { currentPage--; renderTable(); }
};
document.getElementById('nextPage').onclick = () => {
  if (currentPage * rowsPerPage < inventarioProductos.length) { currentPage++; renderTable(); }
};

// Inicializar dashboard
cargarDatosDashboard();
