<main class="w-full p-6">
  <!-- Gráficas superiores -->
  <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <!-- Aprobadas -->
    <div class="bg-[#002A22] text-white p-4 rounded-lg shadow-md">
      <h2 class="text-2xl font-bold" id="ventas-aprobadas">–</h2>
      <p class="text-sm">VENTAS APROBADAS (Cantidad)</p>
      <canvas id="approvedSalesChart" class="mt-3 h-48"></canvas>
    </div>
    <!-- Pendientes -->
    <div class="bg-[#D58936] text-white p-4 rounded-lg shadow-md">
      <h2 class="text-2xl font-bold" id="ventas-pendientes">–</h2>
      <p class="text-sm">VENTAS PENDIENTES (Cantidad)</p>
      <canvas id="pendingSalesChart" class="mt-3 h-48"></canvas>
    </div>
    <!-- Rechazadas -->
    <div class="bg-[#BF4342] text-white p-4 rounded-lg shadow-md">
      <h2 class="text-2xl font-bold" id="ventas-rechazadas">–</h2>
      <p class="text-sm">VENTAS RECHAZADAS</p>
      <canvas id="rejectedSalesChart" class="mt-3 h-48"></canvas>
    </div>
    <!-- En Revisión -->
    <div class="bg-[#3B82F6] text-white p-4 rounded-lg shadow-md">
      <h2 class="text-2xl font-bold" id="ventas-revision">–</h2>
      <p class="text-sm">VENTAS EN REVISIÓN (Cantidad)</p>
      <canvas id="reviewSalesChart" class="mt-3 h-48"></canvas>
    </div>
  </section>

  <!-- Gráficas inferiores -->
  <section class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <!-- Donut Chart -->
    <div class="bg-white rounded-lg p-4 shadow-md">
      <h3 class="font-semibold mb-3">MONTO</h3>
      <canvas id="donutChart" class="h-64"></canvas>
    </div>
    <!-- Tabla de inventario -->
    <div class="bg-white rounded-lg p-4 shadow-md md:col-span-2">
      <h3 class="font-semibold text-lg mb-4">INVENTARIO DE PRODUCTOS</h3>
      <div class="overflow-x-auto">
        <table class="min-w-full text-sm text-left border rounded">
          <thead class="bg-gray-100 text-gray-700 uppercase text-xs">
            <tr>
              <th class="p-3">SKU</th>
              <th class="p-3">SubMarca</th>
              <th class="p-3">nombre</th>
              <th class="p-3 text-right">Valor Unitario</th>
            </tr>
          </thead>
          <tbody id="inventoryBody" class="divide-y divide-gray-200 text-gray-800"></tbody>
        </table>
      </div>
      <div class="flex justify-end items-center mt-4 space-x-2">
        <button id="prevPage" class="px-3 py-1 bg-gray-200 hover:bg-gray-300 rounded text-sm">Anterior</button>
        <span id="pageInfo" class="text-sm font-medium"></span>
        <button id="nextPage" class="px-3 py-1 bg-gray-200 hover:bg-gray-300 rounded text-sm">Siguiente</button>
      </div>
    </div>
  </section>
</main>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="static/js/panel_ventas.js"></script>
