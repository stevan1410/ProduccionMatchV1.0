<?php 
// app/views/modules/registro_visitante.php
?>
<style>
  html, body {
    margin: 0;
    padding: 0;
    height: 100%;
    min-height: 100%;
    background: linear-gradient(to bottom, #F0F8FF, #DFF0FF);
    background-attachment: fixed; /* evita cortes en scroll */
    font-family: Arial, sans-serif;
  }

  /* Evitar que contenedores padres tapen el fondo */
  #app, .main-wrapper, .content-wrapper {
    background: transparent !important;
    min-height: 100%;
  }

  .min-h-screen {
    min-height: calc(100vh - 2rem); /* ajusta para márgenes */
  }
</style>
<!-- Fondo general -->
<div class="min-h-screen pt-4 pb-8 px-4">

  <!-- Header -->
  <div class="bg-gradient-to-r from-[#1CA9FC] to-[#0078CB] text-white rounded-xl shadow-md p-6 mb-8">
    <h2 class="text-3xl font-bold flex items-center gap-3">
      <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M5.121 17.804A8.966 8.966 0 0112 15c1.657 0 3.183.45 4.5 1.222M15 12a3 3 0 10-6 0 3 3 0 006 0z" />
      </svg>
      Registro de Visitante Nuevo
    </h2>
    <p class="text-blue-50 mt-1">Complete los datos del cliente y del visitante para registrarlo en el sistema.</p>
  </div>

  <!-- Contenedor formularios -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">

    <!-- FORMULARIO CLIENTE -->
    <form id="formCliente" class="bg-white rounded-xl shadow-md p-6 space-y-4 border border-gray-200">
      <h3 class="text-lg font-semibold text-[#0078CB] flex items-center gap-2 border-b pb-2">
        <i class="fas fa-user text-[#1CA9FC]"></i>
        Registrar Cliente (Canal)
      </h3>

      <!-- NIT -->
      <div>
        <label for="nitCliente" class="block text-sm font-medium text-gray-700">NIT</label>
        <div class="relative">
          <i class="fas fa-id-card absolute left-3 top-3 text-gray-400"></i>
          <input id="nitCliente" name="nit" type="text" autocomplete="off" placeholder="NIT de empresa" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
          <ul id="nitSuggestions"
            class="absolute z-10 w-full bg-white border rounded shadow mt-1 hidden max-h-48 overflow-auto"></ul>
        </div>
      </div>

      <!-- Nombre Empresa -->
      <div>
        <label for="nombreEmpresa" class="block text-sm font-medium text-gray-700">Nombre Empresa</label>
        <div class="relative">
          <i class="fas fa-building absolute left-3 top-3 text-gray-400"></i>
          <input id="nombreEmpresa" type="text" name="nombre_empresa" placeholder="Nombre Empresa" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
        </div>
      </div>

      <!-- Departamento -->
      <div>
        <label for="departamentoCliente" class="block text-sm font-medium text-gray-700">Departamento</label>
        <div class="relative">
          <i class="fas fa-map absolute left-3 top-3 text-gray-400"></i>
          <input id="departamentoCliente" type="text" name="departamento" placeholder="Departamento" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
        </div>
      </div>

      <!-- Ciudad -->
      <div>
        <label for="ciudadCliente" class="block text-sm font-medium text-gray-700">Ciudad</label>
        <div class="relative">
          <i class="fas fa-city absolute left-3 top-3 text-gray-400"></i>
          <input id="ciudadCliente" type="text" name="ciudad" placeholder="Ciudad" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
        </div>
      </div>

      <!-- Dirección -->
      <div>
        <label for="direccionCliente" class="block text-sm font-medium text-gray-700">Dirección</label>
        <div class="relative">
          <i class="fas fa-map-marker-alt absolute left-3 top-3 text-gray-400"></i>
          <input id="direccionCliente" type="text" name="direccion" placeholder="Dirección" required
            class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
        </div>
      </div>

      <!-- Tipo Cliente -->
      <div>
        <label for="tipoClienteSelect" class="block text-sm font-medium text-gray-700">Tipo de Cliente</label>
        <select name="id_tipo_cliente" id="tipoClienteSelect" required
          class="w-full rounded-lg px-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]">
          <option value="">-- Tipo de Cliente --</option>
        </select>
      </div>

      <button type="submit"
        class="w-full rounded-lg py-3 bg-[#1CA9FC] hover:bg-[#0078CB] text-white font-semibold shadow">
        Registrar Canal Cliente
      </button>
      <div id="msgCliente" class="text-center text-sm mt-2"></div>
    </form>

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

        <!-- Tipo de Documento -->
        <div>
          <label for="tipoDocumentoSelect" class="block text-sm font-medium text-gray-700">Tipo de Documento</label>
          <select id="tipoDocumentoSelect" name="id_tipo_documento" required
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

        <!-- Correo electrónico -->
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

        <!-- ¿Cómo llegará? -->
        <div>
          <label for="comoLlegara" class="block text-sm font-medium text-gray-700">¿Cómo llegará?</label>
          <div class="relative">
            <i class="fas fa-route absolute left-3 top-3 text-gray-400"></i>
            <input id="comoLlegara" name="como_llegara" type="text" placeholder="¿Cómo llegará?" required
              class="w-full rounded-lg pl-10 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]" />
          </div>
        </div>

        <!-- Tipo de Usuario -->
        <div>
          <label for="tipoUsuario" class="block text-sm font-medium text-gray-700">Tipo de Usuario</label>
          <select name="tipo_usuario" id="tipoUsuario" required
            class="w-full rounded-lg pl-3 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]">
            <option value="">-- Tipo de Usuario --</option>
            <option value="cliente">Cliente</option>
            <option value="empleado">Empleado</option>
            <option value="otro">Otro</option>
          </select>
        </div>

        <!-- Canal Autorizado -->
        <div>
          <label for="canalAutorizado" class="block text-sm font-medium text-gray-700">Canal Autorizado</label>
          <select name="canal_autorizado" id="canalAutorizado" required
            class="w-full rounded-lg pl-3 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]">
            <option value="">-- Canal Autorizado --</option>
            <option value="1">Sí</option>
            <option value="0">No</option>
          </select>
        </div>

        <!-- Talla de Camiseta -->
        <div>
          <label for="tallaSelect" class="block text-sm font-medium text-gray-700">Talla de Camiseta</label>
          <select name="talla_camiseta" id="tallaSelect" disabled
            class="w-full rounded-lg pl-3 pr-4 py-2 bg-gray-50 border border-gray-300 focus:ring-2 focus:ring-[#1CA9FC]">
            <option value="">-- Talla Camiseta --</option>
            <option value="XS">XS</option>
            <option value="S">S</option>
            <option value="M">M</option>
            <option value="L">L</option>
            <option value="XL">XL</option>
            <option value="XXL">XXL</option>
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
</div>

<!-- Font Awesome para íconos -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />

<script src="static/js/registro_cliente.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const nitCliente = document.getElementById("nitCliente");
    const departamentoCliente = document.getElementById("departamentoCliente");
    const ciudadCliente = document.getElementById("ciudadCliente");

    if (nitCliente) {
        // Solo números y máximo 10 dígitos
        nitCliente.addEventListener("input", function () {
            this.value = this.value.replace(/\D/g, ""); // Solo números
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10); // Limitar a 10 caracteres
            }
        });
    }

    if (departamentoCliente) {
        // Solo letras y espacios
        departamentoCliente.addEventListener("input", function () {
            this.value = this.value.replace(/[^a-zA-ZÀ-ÿ\s]/g, ""); // Eliminar todo lo que no sea letras o espacios
        });
    }

    if (ciudadCliente) {
        // Solo letras y espacios
        ciudadCliente.addEventListener("input", function () {
            this.value = this.value.replace(/[^a-zA-ZÀ-ÿ\s]/g, ""); // Eliminar todo lo que no sea letras o espacios
        });
    }
});
</script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const nombreCompleto = document.getElementById("nombreCompleto");
    const ciudadVisitante = document.getElementById("ciudadVisitante");
    const cedulaVisitante = document.getElementById("cedulaVisitante");
    const celularVisitante = document.getElementById("celularVisitante");
    const comoLlegara = document.getElementById("comoLlegara");
    const nitVisitante = document.getElementById("nitVisitante");

    // Solo letras (incluye acentos y espacios)
    function soloLetras(input) {
        input.addEventListener("input", function () {
            this.value = this.value.replace(/[^a-zA-ZÀ-ÿ\s]/g, "");
        });
    }

    // Solo números con límite
    function soloNumeros(input, maxLength) {
        input.addEventListener("input", function () {
            this.value = this.value.replace(/\D/g, ""); // elimina lo que no sea número
            if (this.value.length > maxLength) {
                this.value = this.value.slice(0, maxLength);
            }
        });
    }

    // Aplicar validaciones
    if (nombreCompleto) soloLetras(nombreCompleto);
    if (ciudadVisitante) soloLetras(ciudadVisitante);

    if (cedulaVisitante) soloNumeros(cedulaVisitante, 12); // Máximo 12 dígitos
    if (celularVisitante) soloNumeros(celularVisitante, 15); // Máximo 15 dígitos
    if (nitVisitante) soloNumeros(nitVisitante, 10); // Máximo 10 dígitos para NIT

    if (comoLlegara) soloLetras(comoLlegara);
});
</script>

