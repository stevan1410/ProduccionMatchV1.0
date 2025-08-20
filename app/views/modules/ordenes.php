<!-- app/views/modules/ordenes.php (SIN datos dummy) -->
<main class="py-10 px-4 bg-white min-h-screen">
  <div class="max-w-screen-xl mx-auto px-4">
    <div class="bg-white shadow-lg rounded-lg p-6 w-full overflow-x-auto">
      <h1 class="text-xl sm:text-2xl font-bold text-center text-gray-800 mb-6">
        Tabla de Aprobación de Órdenes
      </h1>

      <!-- Filtros (controlados por JS) -->
      <form class="flex flex-col sm:flex-row gap-4 justify-center items-center mb-6" id="filtroForm">
        <input id="filtroOrden" type="search" placeholder="Buscar por # Orden"
               class="border px-3 py-2 rounded w-full sm:w-60" />

        <select id="filtroEstado" class="border px-3 py-2 rounded w-full sm:w-52">
          <option value="">Todos los estados</option>
          <!-- opciones se cargan con JS -->
        </select>

        <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
          Filtrar
        </button>
      </form>

      <!-- Tabla -->
      <div class="overflow-x-auto">
        <table class="min-w-full table-auto text-sm text-left border-collapse">
          <!-- THEAD (agregado Moneda y Ver OC) -->
<thead class="bg-gray-200 text-gray-700 font-semibold">
  <tr>
    <th class="px-3 py-2 whitespace-nowrap"># Orden</th>
    <th class="px-3 py-2 whitespace-nowrap">NIT</th>
    <th class="px-3 py-2 whitespace-nowrap">Nombre Cliente</th>
    <th class="px-3 py-2 whitespace-nowrap">Total Orden</th>
    <th class="px-3 py-2 whitespace-nowrap">Moneda</th>        <!-- NUEVO -->
    <th class="px-3 py-2 whitespace-nowrap">Forma de Pago</th>
    <th class="px-3 py-2 whitespace-nowrap">Estado</th>
    <th class="px-3 py-2 whitespace-nowrap">Observaciones</th>
    <th class="px-3 py-2 whitespace-nowrap">Fecha</th>
    <th class="px-3 py-2 whitespace-nowrap">Aprobado por</th>
    <th class="px-3 py-2 whitespace-nowrap">Ver OC</th>        <!-- NUEVO -->
  </tr>
</thead>

          <tbody id="tablaAprobaciones" class="bg-white divide-y divide-gray-100">
            <!-- filas se renderizan con JS -->
          </tbody>
        </table>
      </div>
<!-- Modal Observaciones -->
<div id="modalObservaciones" class="fixed inset-0 z-50 hidden">
  <div class="absolute inset-0 bg-black/40"></div>
  <div class="absolute inset-0 flex items-center justify-center p-4">
    <div class="w-full max-w-2xl bg-white rounded-lg shadow-xl overflow-hidden">
      <div class="flex items-center justify-between px-4 py-3 border-b">
        <h3 class="font-semibold text-gray-800">
          Observaciones de la orden <span id="modalOcId" class="text-gray-500"></span>
        </h3>
        <button id="btnCerrarModal" class="text-gray-500 hover:text-gray-800" title="Cerrar">&times;</button>
      </div>
      <div id="chatObs" class="p-4 h-96 overflow-y-auto bg-gray-50 space-y-3"></div>
      <div class="border-t p-3">
        <form id="formObs" class="flex gap-2 items-start">
          <input type="hidden" name="id_oc" id="obsIdOc">
          <input type="hidden" name="origen" value="ventas">
          <textarea name="comentario" id="obsComentario" rows="2"
            class="flex-1 border rounded px-3 py-2 text-sm" placeholder="Escribe tu comentario..." required minlength="2"></textarea>
          <button type="submit" id="btnEnviarObs"
            class="shrink-0 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">Enviar</button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
  // Cierre modal Observaciones
  document.getElementById('btnCerrarModal')?.addEventListener('click', () =>
    document.getElementById('modalObservaciones').classList.add('hidden')
  );
  document.querySelector('#modalObservaciones > div')?.addEventListener('click', (e) => {
    if (e.target === e.currentTarget) document.getElementById('modalObservaciones').classList.add('hidden');
  });
</script>

<!-- Modal Detalle de OC (HERMANO, no dentro del anterior) -->
<div id="modalOC" class="fixed inset-0 z-50 hidden">
  <div class="absolute inset-0 bg-black/40"></div>
  <div class="absolute inset-0 flex items-center justify-center p-4">
    <div class="w-full max-w-3xl bg-white rounded-lg shadow-xl overflow-hidden">
      <div class="flex items-center justify-between px-4 py-3 border-b">
        <h3 class="font-semibold text-gray-800">
          Detalle Orden <span id="ocTituloId" class="text-gray-500"></span>
        </h3>
        <button id="btnCerrarOC" class="text-gray-500 hover:text-gray-800" title="Cerrar">&times;</button>
      </div>
      <div id="ocResumen" class="p-4 grid grid-cols-1 md:grid-cols-2 gap-3 text-sm"></div>
      <div class="px-4 pb-4">
        <div class="overflow-x-auto border rounded-lg">
          <table class="min-w-full text-sm">
            <thead class="bg-gray-100">
              <tr>
                <th class="px-3 py-2">SKU</th>
                <th class="px-3 py-2">Producto</th>
                <th class="px-3 py-2">Total Producto</th>
                <th class="px-3 py-2">IVA (%)</th>
              </tr>
            </thead>
            <tbody id="ocItems" class="bg-white divide-y divide-gray-100"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  // Cierre modal OC
  document.getElementById('btnCerrarOC')?.addEventListener('click', () =>
    document.getElementById('modalOC').classList.add('hidden')
  );
  document.querySelector('#modalOC > div')?.addEventListener('click', (e) => {
    if (e.target === e.currentTarget) document.getElementById('modalOC').classList.add('hidden');
  });
</script>

      <!-- Paginación -->
      <div id="paginacion" class="mt-6 flex flex-wrap justify-center gap-2"></div>
    </div>
  </div>
</main>

<!-- Carga del JS del módulo -->
<script src="static/js/listaroc.js"></script>

<script src="static/js/observaciones.js"></script>
