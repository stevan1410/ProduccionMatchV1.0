<?php // app/views/modules/registro_visitante.php ?>
<style>
  html, body { margin:0; padding:0; height:100%; min-height:100%;
    background: linear-gradient(to bottom, #F0F8FF, #DFF0FF); background-attachment:fixed;
    font-family: Arial, sans-serif; }
  #app, .main-wrapper, .content-wrapper { background:transparent !important; min-height:100%; }
  .min-h-screen { min-height: calc(100vh - 2rem); }
</style>

<div class="min-h-screen pt-4 pb-8 px-4">
  <div class="bg-gradient-to-r from-[#1CA9FC] to-[#0078CB] text-white rounded-xl shadow-md p-6 mb-8">
    <h2 class="text-3xl font-bold flex items-center gap-3">
      <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M5.121 17.804A8.966 8.966 0 0112 15c1.657 0 3.183.45 4.5 1.222M15 12a3 3 0 10-6 0 3 3 0 006 0z" />
      </svg>
      Registro de Visitante Nuevo
    </h2>
    <p class="text-blue-50 mt-1">Complete los datos del visitante para registrarlo en el sistema.</p>
  </div>

  <!-- FORMULARIO VISITANTE -->
  <form id="formVisitante" class="bg-white rounded-xl shadow-md p-6 space-y-4 border border-gray-200">
    <h3 class="text-lg font-semibold text-[#0078CB] flex items-center gap-2 border-b pb-2">
      <i class="fas fa-user-friends text-[#1CA9FC]"></i>
      Datos del Visitante
    </h3>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <!-- Nombre completo -->
      <div>
        <label for="nombreCompleto" class="block text-sm font-medium text-gray-700">Nombre Completo</label>
        <div class="relative">
          <i class="fas fa-user absolute left-3 top-3 text-gray-400"></i>
          <input id="nombreCompleto" name="nombre_completo" type="text" placeholder="Nombre completo" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
        </div>
      </div>

      <!-- Tipo de Documento (por NOMBRE) -->
      <div>
        <label for="tipoDocumentoSelect" class="block text-sm font-medium text-gray-700">Tipo de Documento</label>
        <select id="tipoDocumentoSelect" name="tipo_documento" required
          class="w-full rounded-lg pl-3 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]">
          <option value="">-- Tipo de Documento --</option>
        </select>
      </div>

      <!-- Número de documento -->
      <div>
        <label for="cedulaVisitante" class="block text-sm font-medium text-gray-700">Número de documento</label>
        <div class="relative">
          <i class="fas fa-id-card-alt absolute left-3 top-3 text-gray-400"></i>
          <input id="cedulaVisitante" name="cedula" type="text" placeholder="Cédula" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
        </div>
      </div>

      <!-- Cargo -->
      <div>
        <label for="cargoVisitante" class="block text-sm font-medium text-gray-700">Cargo</label>
        <div class="relative">
          <i class="fas fa-briefcase absolute left-3 top-3 text-gray-400"></i>
          <input id="cargoVisitante" name="cargo" type="text" placeholder="Cargo" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
        </div>
      </div>

      <!-- Ciudad -->
      <div>
        <label for="ciudadVisitante" class="block text-sm font-medium text-gray-700">Ciudad</label>
        <div class="relative">
          <i class="fas fa-city absolute left-3 top-3 text-gray-400"></i>
          <input id="ciudadVisitante" name="ciudad" type="text" placeholder="Ciudad" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
        </div>
      </div>

      <!-- NIT de Empresa -->
      <div>
        <label for="nitVisitante" class="block text-sm font-medium text-gray-700">NIT de Empresa</label>
        <div class="relative">
          <i class="fas fa-id-badge absolute left-3 top-3 text-gray-400"></i>
          <input id="nitVisitante" name="nit" type="text" autocomplete="off" placeholder="Escribe NIT..." required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
          <ul id="nitVisitanteSuggestions"
              class="absolute z-10 w-full bg-white border rounded shadow mt-1 hidden max-h-48 overflow-auto"></ul>
        </div>
      </div>

      <!-- Correo -->
      <div>
        <label for="correoVisitante" class="block text-sm font-medium text-gray-700">Correo electrónico</label>
        <div class="relative">
          <i class="fas fa-envelope absolute left-3 top-3 text-gray-400"></i>
          <input id="correoVisitante" name="correo" type="email" placeholder="Correo electrónico" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
        </div>
      </div>

      <!-- Celular -->
      <div>
        <label for="celularVisitante" class="block text-sm font-medium text-gray-700">Celular</label>
        <div class="relative">
          <i class="fas fa-phone absolute left-3 top-3 text-gray-400"></i>
          <input id="celularVisitante" name="celular" type="text" placeholder="Celular" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
        </div>
      </div>

      <!-- Deporte -->
      <div>
        <label for="deporteSelect" class="block text-sm font-medium text-gray-700">Deporte</label>
        <select name="deporte" id="deporteSelect" required
          class="w-full rounded-lg pl-3 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]">
          <option value="">-- Deporte --</option>
        </select>
      </div>

      <!-- Talla de Camiseta (solo Atletismo) -->
      <div>
        <label for="tallaSelect" class="block text-sm font-medium text-gray-700">Talla de Camiseta</label>
        <select name="talla_camiseta" id="tallaSelect" disabled
          class="w-full rounded-lg pl-3 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]">
          <option value="">-- Talla Camiseta --</option>
          <option value="XS">XS</option><option value="S">S</option><option value="M">M</option>
          <option value="L">L</option><option value="XL">XL</option><option value="XXL">XXL</option>
        </select>
      </div>
    </div>

    <input type="hidden" name="origen" value="nuevo">

    <button type="submit"
      class="w-full rounded-lg py-3 bg-[#1CA9FC] hover:bg-[#0078CB] text-white font-semibold shadow">
      Registrar Visitante
    </button>
    <div id="msgVisitante" class="text-center text-sm mt-2"></div>
  </form>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />
<script src="static/js/registro_visitante.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
  const nombreCompleto = document.getElementById("nombreCompleto");
  const ciudadVisitante = document.getElementById("ciudadVisitante");
  const cedulaVisitante = document.getElementById("cedulaVisitante");
  const celularVisitante = document.getElementById("celularVisitante");
  const nitVisitante = document.getElementById("nitVisitante");

  function soloLetras(input){ input.addEventListener("input",function(){ this.value=this.value.replace(/[^a-zA-ZÀ-ÿ\s]/g,""); }); }
  function soloNumeros(input,maxLen){ input.addEventListener("input",function(){ this.value=this.value.replace(/\D/g,""); if(this.value.length>maxLen){ this.value=this.value.slice(0,maxLen);} }); }

  if (nombreCompleto) soloLetras(nombreCompleto);
  if (ciudadVisitante) soloLetras(ciudadVisitante);
  if (cedulaVisitante) soloNumeros(cedulaVisitante, 12);
  if (celularVisitante) soloNumeros(celularVisitante, 15);
  if (nitVisitante) soloNumeros(nitVisitante, 10);
});
</script>
