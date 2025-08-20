<?php
// app/views/modules/panel_ingresos.php
// Solo renderiza HTML; los valores se inyectan con JS
?>
<section class="space-y-6">
  <!-- Título -->
  <header class="flex items-center justify-between">
    <h2 class="text-xl sm:text-2xl md:text-3xl font-bold tracking-tight text-gray-900">
      Panel de Ingresos
    </h2>
  </header>

  <!-- KPIs -->
  <div class="grid gap-4 grid-cols-1 sm:grid-cols-2 xl:grid-cols-3">
    <!-- Total asistentes -->
    <article class="kpi group relative overflow-hidden rounded-2xl border border-blue-100 bg-gradient-to-br from-blue-500 to-blue-600 text-white shadow-lg">
      <div class="absolute -right-6 -top-6 h-20 sm:h-28 w-20 sm:w-28 rounded-full bg-white/10 transition-all group-hover:scale-110"></div>
      <div class="absolute -right-14 -bottom-14 h-32 sm:h-40 w-32 sm:w-40 rounded-full bg-white/10"></div>
      <div class="relative p-4 sm:p-5 md:p-6">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-xs uppercase tracking-wider text-white/80">Total de Asistentes</p>
            <span id="kpi-total" class="mt-1 block text-2xl sm:text-3xl md:text-4xl font-extrabold">–</span>
          </div>
          <div class="opacity-30">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 sm:h-10 md:h-12 w-8 sm:w-10 md:w-12" viewBox="0 0 24 24" fill="currentColor">
              <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3Zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3Zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5C15 14.17 10.33 13 8 13Zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.96 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5Z"/>
            </svg>
          </div>
        </div>
      </div>
    </article>

    <!-- Visitantes nuevos -->
    <article class="kpi group relative overflow-hidden rounded-2xl border border-emerald-100 bg-gradient-to-br from-emerald-500 to-emerald-600 text-white shadow-lg">
      <div class="absolute -right-6 -top-6 h-20 sm:h-28 w-20 sm:w-28 rounded-full bg-white/10"></div>
      <div class="absolute -right-14 -bottom-14 h-32 sm:h-40 w-32 sm:w-40 rounded-full bg-white/10"></div>
      <div class="relative p-4 sm:p-5 md:p-6">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-xs uppercase tracking-wider text-white/80">Visitantes Nuevos</p>
            <span id="kpi-nuevos" class="mt-1 block text-2xl sm:text-3xl md:text-4xl font-extrabold">–</span>
          </div>
          <div class="opacity-30">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 sm:h-10 md:h-12 w-8 sm:w-10 md:w-12" viewBox="0 0 24 24" fill="currentColor">
              <path d="M15 14c-2.33 0-7 1.17-7 3.5V20h8v-2.5c0-1.54-.81-2.66-1.97-3.45.35-.03.68-.05.97-.05 2.33 0 7 1.17 7 3.5V20h-6v-2.5c0-1.49-.81-2.61-1.97-3.45C14.38 14.02 14.71 14 15 14Zm-3-3c1.66 0 2.99-1.34 2.99-3S13.66 5 12 5 9 6.34 9 8s1.34 3 3 3Zm7-1h-2V8h-2V6h2V4h2v2h2v2h-2v2Z"/>
            </svg>
          </div>
        </div>
      </div>
    </article>

    <!-- Visitantes antiguos -->
    <article class="kpi group relative overflow-hidden rounded-2xl border border-amber-100 bg-gradient-to-br from-amber-500 to-amber-600 text-white shadow-lg">
      <div class="absolute -right-6 -top-6 h-20 sm:h-28 w-20 sm:w-28 rounded-full bg-white/10"></div>
      <div class="absolute -right-14 -bottom-14 h-32 sm:h-40 w-32 sm:w-40 rounded-full bg-white/10"></div>
      <div class="relative p-4 sm:p-5 md:p-6">
        <div class="flex items-start justify-between">
          <div>
            <p class="text-xs uppercase tracking-wider text-white/80">Visitantes Antiguos</p>
            <span id="kpi-antiguos" class="mt-1 block text-2xl sm:text-3xl md:text-4xl font-extrabold">–</span>
          </div>
          <div class="opacity-30">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 sm:h-10 md:h-12 w-8 sm:w-10 md:w-12" viewBox="0 0 24 24" fill="currentColor">
              <path d="M12 5a3 3 0 1 1 0 6 3 3 0 0 1 0-6Zm0 7c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4Zm7-6h-2v2h-2v2h2v2h2v-2h2V8h-2V6Z"/>
            </svg>
          </div>
        </div>
      </div>
    </article>
  </div>

  <!-- Gráfica -->
  <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-6 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-3 gap-2">
      <h3 class="text-base sm:text-lg md:text-xl font-semibold text-gray-800">
        Asistentes Registrados por Hora
      </h3>
    </div>

    <div class="relative">
      <div class="chart-wrap">
        <canvas id="chart-asistentes"></canvas>
      </div>
    </div>
  </div>
</section>

<!-- Dependencias JS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="static/js/panel_ingresos.js"></script>

<!-- Estilos adicionales -->
<style>
  /* Contenedor responsive con altura máxima */
  .chart-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    max-height: 400px; /* límite en escritorio */
  }
  @media (max-width: 768px) {
    .chart-wrap {
      max-height: 300px; /* límite en móvil/tablet */
    }
  }
  .chart-wrap canvas {
    width: 100% !important;
    height: 100% !important;
  }

  /* Micro-interacciones KPIs */
  .kpi {
    transition: transform .25s ease, box-shadow .25s ease;
  }
  .kpi:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(0,0,0,.18);
  }
</style>
