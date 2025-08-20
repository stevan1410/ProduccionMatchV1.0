<?php 
// app/views/layouts/sidebarAdmin.php

$mod = $_GET['mod'] ?? 'inicio';
$basePath = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), '/');
?>
<aside class="hidden md:flex flex-col justify-between bg-[#0f172a] text-white w-64 min-h-screen shadow-md">
  <div class="p-6">
    <div class="text-center mb-8">
      <img src="<?= $basePath ?>/static/images/logo.png" alt="Logo" class="w-24 mx-auto" />
    </div>

    <nav class="space-y-2 text-sm font-medium">
      <!-- Crear Usuario -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=crearUsuario"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='crearUsuario' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-user-plus"></i>
        <span>Crear Usuario</span>
      </a>

      <!-- Cargar Data -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=cargarData"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='cargarData' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-upload"></i>
        <span>Cargar Data</span>
      </a>

      <!-- Aprobaciones -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=aprobaciones"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod === 'aprobaciones' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-check-circle"></i>
        <span>Aprobaciones</span>
      </a>


      <!-- Registrar Visitante -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=registro_cliente"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='registro_visitantes' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-user-plus"></i>
        <span>Registrar cliente</span>
      </a>
      <!-- Registrar Visitante -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=registro_visitante"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='registro_visitantes' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-user-plus"></i>
        <span>Registrar Visitante</span>
      </a>

      <!-- Registrar Asistencia -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=registrar_asistencia"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='registrar_asistencia' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-user-check"></i>
        <span>Registrar Asistencia</span>
      </a>

      <!-- Imprimir Escarapela -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=imprimir_escarapela"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='imprimir_escarapela' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-print"></i>
        <span>Imprimir Escarapela</span>
      </a>

      <!-- Añadir Deporte -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=deportes"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='deportes' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-futbol"></i>
        <span>Añadir Deporte</span>
      </a>

      <!-- Generar Orden de Compra -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=generar"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod === 'generar' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-shopping-cart"></i>
        <span>Generar Orden de Compra</span>
      </a>

      <!-- Ver Estados de Órdenes -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=ordenes"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod === 'estados' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-clipboard-list"></i>
        <span>Ver Estados de Órdenes</span>
      </a>

      <!-- Registrar Visita -->
      <a href="<?= $basePath ?>/dashboardAdmin.php?mod=visita"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod === 'visita' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-map-marker-alt"></i>
        <span>Registrar Visita</span>
      </a>
    </nav>
  </div>

  <div class="p-4 border-t border-gray-700 text-sm text-center text-gray-400">
    <span>© <?= date('Y') ?> EventMatch</span>
  </div>
</aside>
