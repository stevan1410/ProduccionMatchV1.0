// public/static/js/panel_ingresos.js

document.addEventListener('DOMContentLoaded', async () => {
  const kpiTotal    = document.getElementById('kpi-total');
  const kpiNuevos   = document.getElementById('kpi-nuevos');
  const kpiAntiguos = document.getElementById('kpi-antiguos');
  const ctx         = document.getElementById('chart-asistentes').getContext('2d');
  const url         = '../app/controller/IngresosController.php';

  try {
    // 1) Hacemos fetch y parseamos JSON siempre
    const res  = await fetch(url);
    const json = await res.json();

    // 2) Si el flag success es false, lanzamos error para caer al catch
    if (!json.success) {
      throw new Error(json.message || 'Error al cargar KPIs.');
    }

    // 3) Rellenar los KPIs
    kpiTotal.textContent    = json.totalAsistentes;
    kpiNuevos.textContent   = json.visitantesNuevos;
    kpiAntiguos.textContent = json.visitantesAntiguos;

    // 4) Preparar datos para la gráfica
    const labels = Object.keys(json.asistentesPorHora);
    const data   = Object.values(json.asistentesPorHora);

    // 5) Dibujar línea con Chart.js 
    const maxValue = Math.max(...data);
    const stepSize = Math.ceil(maxValue / 5); // 5 intervalos en Y

    new Chart(ctx, {
      type: 'line',
      data: {
        labels,
        datasets: [{
          label: 'Asistentes por hora',
          data,
          fill: true,
          borderColor: '#43A047',
          backgroundColor: 'rgba(76, 175, 80, 0.1)',
          tension: 0.3,
          pointRadius: 4,
          pointBackgroundColor: '#43A047'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          x: {
            grid: {
              drawOnChartArea: false,
              color: 'rgba(0,0,0,0.05)'
            }
          },
          y: {
            beginAtZero: true,
            suggestedMax: maxValue + stepSize, // margen por encima
            ticks: {
              stepSize,
              font: {
                size: 12
              },
              callback: value => value.toString()
            },
            grid: {
              color: 'rgba(0,0,0,0.05)',
              borderDash: [4, 3]
            }
          }
        },
        plugins: {
          legend: {
            labels: {
              color: '#333',
              boxWidth: 20,
              padding: 20
            }
          },
          tooltip: {
            padding: 10,
            titleFont: { size: 14 },
            bodyFont: { size: 12 }
          }
        }
      }
    });

  } catch (err) {
    console.error('Error cargando KPIs / gráfico:', err);
    // Aquí podrías mostrar un mensaje de error en pantalla si quieres.
  }
});
