<div class="w-full max-w-screen-xl mx-auto px-4 py-6">
  <h1 class="text-2xl font-bold text-center text-gray-800 mb-6">
    Tabla de Aprobación de Órdenes
  </h1>

  <!-- Filtros (sin cambios) -->
  <form id="filtrosForm"
        class="flex flex-wrap justify-center gap-4 p-5 bg-gray-100 border border-gray-200 rounded-lg shadow-sm mb-6">
    <input type="text" name="filtro_orden" placeholder="# Orden"
           class="border border-gray-300 px-4 py-2 rounded w-52 shadow-sm placeholder-gray-500 focus:ring-blue-500 focus:border-blue-500" />

    <input type="text" name="nit" placeholder="NIT"
           class="border border-gray-300 px-4 py-2 rounded w-52 shadow-sm placeholder-gray-500 focus:ring-blue-500 focus:border-blue-500" />

    <select name="estado"
            class="border border-gray-300 px-4 py-2 rounded w-52 shadow-sm text-gray-700 focus:ring-blue-500 focus:border-blue-500">
      <option value="">Todos los estados</option>
      <option value="aprobado">Aprobado</option>
      <option value="pendiente">Pendiente</option>
      <option value="en estudio">En estudio</option>
      <option value="rechazado">Rechazado</option>
    </select>

    <select name="orden"
            class="border border-gray-300 px-4 py-2 rounded w-52 shadow-sm text-gray-700 focus:ring-blue-500 focus:border-blue-500">
      <option value="desc">Mayor a menor</option>
      <option value="asc">Menor a mayor</option>
    </select>

    <button type="submit"
            class="bg-blue-600 text-white px-5 py-2 rounded hover:bg-blue-700 transition">
      Aplicar
    </button>
  </form>

  <!-- Tabla responsiva y más compacta -->
  <div class="w-full overflow-x-auto border border-gray-200 rounded-lg shadow-sm">
    <table class="w-full min-w-[900px] text-xs md:text-sm text-left border-collapse bg-white">
      <thead class="bg-gray-50 text-gray-700 font-semibold uppercase tracking-wide">
        <tr>
          <th class="px-3 py-2 whitespace-nowrap"># Orden</th>
          <th class="px-3 py-2 whitespace-nowrap">NIT</th>
          <th class="px-3 py-2">Cliente</th>
          <th class="px-3 py-2">Total</th>
          <th class="px-3 py-2">Pago</th>
          <th class="px-3 py-2">Estado</th>
          <th class="px-3 py-2">Obs</th>
          <th class="px-3 py-2">Act.</th>
          <th class="px-3 py-2">Por</th>
          <th class="px-3 py-2">Fecha</th>
          <th class="px-3 py-2 text-center">Guardar</th>
        </tr>
      </thead>
      <tbody id="tabla-aprobaciones" class="divide-y divide-gray-100 bg-white">
        <!-- JS insertará contenido -->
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

        <div class="border-t p-3 bg-white">
          <p class="text-xs text-gray-500">
            Vista de solo lectura para Cartera. Las nuevas observaciones se agregan automáticamente cuando guardas una “Nota para correo” desde la tabla.
          </p>
        </div>
      </div>
    </div>
  </div>

  <!-- Paginación -->
  <div id="paginacion" class="mt-6 flex justify-center flex-wrap gap-2"></div>
</div>

<!-- Scripts -->
<script src="static/js/aprobaciones.js"></script>
<script src="static/js/observaciones_cartera.js"></script>
