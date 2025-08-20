<style>
  .kpi-card {
    overflow: hidden;
    position: relative;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    padding: 1.25em;
    border-radius: 0.5em;
    font-family: 'Segoe UI', sans-serif;
    color: #fff;
    transition: 0.3s ease-in-out;
    height: 100%;
  }

  .icon {
    position: absolute;
    top: 0.5rem;
    right: 0.75rem;
    font-size: 2.5rem;
    opacity: 0.12;
  }

  .blue { background-color: #1e3a8a; } /* Aprobadas */
  .sky { background-color: #0369a1; } /* Pendientes */
  .cyan { background-color: #0891b2; } /* En Estudio */
  .slate { background-color: #334155; } /* Rechazadas */

  .card-value {
    display: block;
    font-size: 1.75rem;
    font-weight: 700;
    line-height: 1.2;
  }

  .card-text {
    display: block;
    font-size: 0.875rem;
    margin-top: 0.25rem;
  }
</style>

<main class="container mx-auto px-4 py-6">
  <!-- KPIs -->
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
    <!-- Aprobadas -->
    <div class="kpi-card blue">
      <span id="kpi-total-aprobadas" class="card-value">—</span>
      <span class="card-text">Órdenes Aprobadas</span>
      <i class="fas fa-check-circle icon"></i>
    </div>
    <div class="kpi-card blue">
      <span id="kpi-monto-aprobado" class="card-value">—</span>
      <span class="card-text">Monto Aprobado (COP)</span>
      <i class="fas fa-money-bill-wave icon"></i>
    </div>

    <!-- Pendientes -->
    <div class="kpi-card sky">
      <span id="kpi-total-pendientes" class="card-value">—</span>
      <span class="card-text">Órdenes Pendientes</span>
      <i class="fas fa-hourglass-half icon"></i>
    </div>
    <div class="kpi-card sky">
      <span id="kpi-monto-pendiente" class="card-value">—</span>
      <span class="card-text">Monto Pendiente (COP)</span>
      <i class="fas fa-clock icon"></i>
    </div>

    <!-- En estudio -->
    <div class="kpi-card cyan">
      <span id="kpi-total-estudio" class="card-value">—</span>
      <span class="card-text">Órdenes En Estudio</span>
      <i class="fas fa-magnifying-glass icon"></i>
    </div>
    <div class="kpi-card cyan">
      <span id="kpi-monto-estudio" class="card-value">—</span>
      <span class="card-text">Monto En Estudio (COP)</span>
      <i class="fas fa-chart-line icon"></i>
    </div>

    <!-- Rechazadas -->
    <div class="kpi-card slate">
      <span id="kpi-total-rechazadas" class="card-value">—</span>
      <span class="card-text">Órdenes Rechazadas</span>
      <i class="fas fa-times-circle icon"></i>
    </div>
    <div class="kpi-card slate">
      <span id="kpi-monto-rechazado" class="card-value">—</span>
      <span class="card-text">Monto Rechazado (COP)</span>
      <i class="fas fa-ban icon"></i>
    </div>
  </div>

  <!-- Gráfico -->
  <div class="bg-white shadow rounded p-6 w-full">
    <h2 class="text-xl font-semibold mb-4 text-gray-700 text-center">
      Crédito Aprobado por Hora (hoy desde 07:00)
    </h2>
    <div class="w-full overflow-x-auto">
      <div class="w-full h-[400px]">
        <canvas id="chart-aprobadas"></canvas>
      </div>
    </div>
  </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>
<script src="static/js/cartera-home.js"></script>
