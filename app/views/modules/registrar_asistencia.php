<?php 
// app/views/modules/registrar_asistencia.php
?>

<style>
  html, body {
    margin: 0;
    padding: 0;
    min-height: 100%;
    background: linear-gradient(to bottom, #FFF6EC, #FFD3A4);
    font-family: Arial, sans-serif;
  }

  #app, .main-wrapper, .content-wrapper {
    background: transparent !important;
    min-height: 100%;
  }

  .min-h-screen {
    min-height: 100vh !important;
  }
</style>

<!-- Reducimos el padding superior para subir todo -->
<div class="min-h-screen pt-4 px-4 pb-8">

  <!-- Encabezado -->
  <div class="bg-gradient-to-r from-[#FF6607] to-[#CC3300] text-white rounded-xl shadow-md p-6 mb-6">
    <h2 class="text-3xl font-bold flex items-center gap-3">
      <i class="fas fa-user-check text-3xl"></i>
      Registrar Asistencia
    </h2>
    <p class="mt-1">Busca por cédula, registra la asistencia y genera la escarapela del visitante.</p>
  </div>

  <!-- Grilla principal -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

    <!-- Columna izquierda -->
    <div class="space-y-4">

      <!-- Buscar por cédula -->
      <form id="searchForm" class="bg-white p-5 rounded-lg shadow-md border space-y-4">
        <label class="block">
          <span class="text-sm font-semibold text-gray-700">Buscar por cédula</span>
          <div class="flex gap-2 mt-1">
            <div class="relative flex-1">
              <i class="fas fa-id-card absolute left-3 top-3 text-gray-400"></i>
              <input
                type="text"
                id="cedula"
                class="w-full border rounded-lg pl-10 pr-4 py-2 focus:outline-none focus:ring-2 focus:ring-[#FF6607]"
                placeholder="Escribe o escanea cédula"
                required
                autofocus
              >
            </div>
            <button
              type="button"
              id="buscarBtn"
              class="bg-[#FF6607] hover:bg-[#CC3300] text-white px-4 py-2 rounded-lg"
            >
              <i class="fas fa-search"></i>
            </button>
          </div>
        </label>
        <div id="searchMsg" class="text-sm text-red-600"></div>
      </form>

      <!-- Botones de escaneo debajo -->
      <div class="bg-white rounded-lg shadow-md p-4 flex gap-4 justify-center border">
        <button onclick="iniciarEscaneo()" class="bg-[#FFB46B] hover:bg-[#FF6607] text-white py-2 px-6 rounded-lg flex items-center gap-2">
          <i class="fas fa-camera"></i> Escanear con cámara
        </button>
        <button onclick="activarModoPistola()" class="bg-[#A32A09] hover:bg-[#83250B] text-white py-2 px-6 rounded-lg flex items-center gap-2">
          <i class="fas fa-keyboard"></i> Escanear por pistola
        </button>
      </div>

    </div>

    <!-- Columna derecha -->
    <form id="attendanceForm" class="bg-white p-5 rounded-lg shadow-md border space-y-4">
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-[#FFF6EC] p-4 rounded-lg">
        <div class="relative">
          <i class="fas fa-user absolute left-3 top-3 text-gray-400"></i>
          <input type="text" id="nombre" disabled class="w-full border rounded-lg pl-10 pr-4 py-2" placeholder="Nombre completo">
        </div>
        <div class="relative">
          <i class="fas fa-building absolute left-3 top-3 text-gray-400"></i>
          <input type="text" id="nit" disabled class="w-full border rounded-lg pl-10 pr-4 py-2" placeholder="NIT">
        </div>
        <div class="relative">
          <i class="fas fa-envelope absolute left-3 top-3 text-gray-400"></i>
          <input type="text" id="correo" disabled class="w-full border rounded-lg pl-10 pr-4 py-2" placeholder="Correo electrónico">
        </div>
        <div class="relative">
          <i class="fas fa-phone absolute left-3 top-3 text-gray-400"></i>
          <input type="text" id="celular" disabled class="w-full border rounded-lg pl-10 pr-4 py-2" placeholder="Celular">
        </div>
      </div>

      <div class="text-right mt-4">
        <button
          type="submit"
          id="registrarBtn"
          class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg hidden"
        >
          <i class="fas fa-check"></i> Registrar Asistencia
        </button>
      </div>

      <div id="mensaje" class="text-center text-sm mt-2"></div>

      <div class="text-center mt-4">
        <button
          type="button"
          id="imprimirEscarapela"
          class="bg-indigo-600 hover:bg-indigo-700 text-white px-6 py-2 rounded-lg hidden"
        >
          <i class="fas fa-id-badge"></i> Imprimir Escarapela
        </button>
      </div>
    </form>
  </div>

  <!-- Contenedores ocultos -->
  <div id="readerContainer" style="display: none;" class="mt-6 max-w-2xl mx-auto">
    <div class="w-full border rounded-lg overflow-hidden">
      <div id="reader" class="aspect-video bg-black"></div>
    </div>
  </div>
  <div id="pistolaContainer" style="display: none;" class="mt-6 max-w-2xl mx-auto">
    <input
      type="text"
      id="pistolaInput"
      class="w-full px-4 py-2 border rounded-lg"
      placeholder="Escanear con pistola"
    />
  </div>

</div>

<!-- Scripts -->
<script src="https://unpkg.com/@pdf-lib/fontkit/dist/fontkit.umd.js"></script>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script src="https://unpkg.com/pdf-lib/dist/pdf-lib.min.js"></script>
<script src="static/js/imprimir_escarapela.js"></script>
<script src="static/js/asistencia_escarapela.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const cedulaInput = document.getElementById("cedula");
    const buscarBtn = document.getElementById("buscarBtn");

    if (cedulaInput && buscarBtn) {
        cedulaInput.addEventListener("keypress", function (e) {
            if (e.key === "Enter") {
                e.preventDefault(); // evita enviar formulario
                buscarBtn.click(); // simula el click en la lupa
            }
        });
    }
});
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const cedulaInput = document.getElementById("cedula");
    const buscarBtn = document.getElementById("buscarBtn");

    if (cedulaInput && buscarBtn) {
        // Bloquear letras y caracteres especiales
        cedulaInput.addEventListener("input", function () {
            this.value = this.value.replace(/\D/g, ""); // Solo números
        });

        // Disparar búsqueda con Enter
        cedulaInput.addEventListener("keypress", function (e) {
            if (e.key === "Enter") {
                e.preventDefault();
                buscarBtn.click();
            }
        });
    }
});
</script>


