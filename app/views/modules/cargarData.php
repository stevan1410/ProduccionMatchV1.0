<link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet" />

<main class="min-h-screen flex flex-col items-center px-4 py-10 bg-gray-100">
  <h1 class="text-3xl font-bold text-gray-800 mb-10">Cargar Data Masiva</h1>

  <!-- Grid de Tarjetas -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-4xl w-full">
    
    <!-- Productos -->
    <div onclick="openModal('productos')"
         class="cursor-pointer bg-white shadow-lg rounded-xl p-6 flex flex-col items-center hover:shadow-2xl transition transform hover:scale-105 animate__animated animate__fadeInUp">
      <span class="text-green-600 text-5xl">📦</span>
      <h2 class="text-lg font-semibold mt-4">Cargar Productos</h2>
      <p class="text-gray-500 text-sm text-center">Sube tu listado de productos (CSV)</p>
    </div>

    <!-- Clientes -->
    <div onclick="openModal('clientes')"
         class="cursor-pointer bg-white shadow-lg rounded-xl p-6 flex flex-col items-center hover:shadow-2xl transition transform hover:scale-105 animate__animated animate__fadeInUp">
      <span class="text-indigo-600 text-5xl">🏢</span>
      <h2 class="text-lg font-semibold mt-4">Cargar Clientes</h2>
      <p class="text-gray-500 text-sm text-center">Solo empresas/clientes (CSV)</p>
    </div>

    <!-- Visitantes -->
    <div onclick="openModal('visitantes')"
         class="cursor-pointer bg-white shadow-lg rounded-xl p-6 flex flex-col items-center hover:shadow-2xl transition transform hover:scale-105 animate__animated animate__fadeInUp">
      <span class="text-blue-600 text-5xl">👤</span>
      <h2 class="text-lg font-semibold mt-4">Cargar Visitantes</h2>
      <p class="text-gray-500 text-sm text-center">Detalle de visitantes por cliente (CSV)</p>
    </div>

    <!-- Submarcas -->
    <div onclick="openModal('submarcas')"
         class="cursor-pointer bg-white shadow-lg rounded-xl p-6 flex flex-col items-center hover:shadow-2xl transition transform hover:scale-105 animate__animated animate__fadeInUp">
      <span class="text-yellow-500 text-5xl">🏷️</span>
      <h2 class="text-lg font-semibold mt-4">Cargar Submarcas</h2>
      <p class="text-gray-500 text-sm text-center">Catálogo de submarcas (CSV)</p>
    </div>

    <!-- Usuarios -->
    <div onclick="openModal('usuarios')"
         class="cursor-pointer bg-white shadow-lg rounded-xl p-6 flex flex-col items-center hover:shadow-2xl transition transform hover:scale-105 animate__animated animate__fadeInUp">
      <span class="text-pink-500 text-5xl">🧑‍💻</span>
      <h2 class="text-lg font-semibold mt-4">Cargar Usuarios</h2>
      <p class="text-gray-500 text-sm text-center">Lista de usuarios (CSV)</p>
    </div>

  </div>
</main>

<!-- Modal -->
<div id="modal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
  <div class="bg-white rounded-lg p-6 max-w-md w-full shadow-lg animate__animated animate__fadeInDown">
    <h3 id="modalTitle" class="text-xl font-semibold mb-4"></h3>
    <a id="downloadLink" href="#" download class="block text-blue-600 hover:underline mb-4">📥 Descargar plantilla</a>
    <form id="uploadForm" class="space-y-4">
      <input type="file" id="csvFile" accept=".csv" class="w-full border border-gray-300 rounded px-3 py-2" required />
      <div class="text-right">
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">Subir y Procesar</button>
      </div>
      <div id="uploadMsg" class="text-sm text-center"></div>
    </form>
    <button onclick="closeModal()" class="mt-4 text-gray-500 hover:underline">Cerrar</button>
  </div>
</div>
<script src="static/js/cargardata.js"></script>