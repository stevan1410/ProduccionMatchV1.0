<main class="py-10 px-4">
    <div class="max-w-screen-xl mx-auto">
      <h1 class="text-2xl font-bold text-center text-gray-800 mb-6">
        Tabla de Aprobación de Órdenes
      </h1>

      <!-- Filtros (no simulan, sólo envían parámetros al JS) -->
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
                class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
          Aplicar
        </button>
      </form>

      <!-- Tabla (se llena vía JS) -->
      <div class="overflow-x-auto border rounded-lg shadow">
        <table class="min-w-[950px] w-full text-sm text-left border-collapse">
          <thead class="bg-gray-100 text-gray-700 font-semibold">
            <tr>
              <th class="px-3 py-2"># Orden</th>
              <th class="px-3 py-2">NIT</th>
              <th class="px-3 py-2">Cliente</th>
              <th class="px-3 py-2">Total Orden</th>
              <th class="px-3 py-2">Forma Pago</th>
              <th class="px-3 py-2">Estado</th>
              <th class="px-3 py-2">Observaciones</th>
              <th class="px-3 py-2">Aprobado por</th>
              <th class="px-3 py-2">Fecha</th>
              <th class="px-3 py-2 text-center">Guardar</th>
            </tr>
          </thead>
          <tbody id="tabla-aprobaciones" class="bg-white divide-y divide-gray-100">
            <!-- filas -> JS -->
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
          <input type="hidden" name="origen" value="cartera">
          <textarea
            name="comentario"
            id="obsComentario"
            rows="2"
            class="flex-1 border rounded px-3 py-2 text-sm"
            placeholder="Escribe tu comentario..."
            required
            minlength="2"
          ></textarea>
          <button
            type="submit"
            id="btnEnviarObs"
            class="shrink-0 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
            Enviar
          </button>
        </form>
      </div>
    </div>
  </div>
</div>


      <!-- Paginación (se llena vía JS) -->
      <div id="paginacion" class="mt-6 flex justify-center flex-wrap gap-1"></div>
    </div>
  </main>
<script src="static/js/oc-listado.js"></script>
<script src="static/js/observaciones_cartera.js"></script>
