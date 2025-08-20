<?php  
// app/views/layouts/sidebarIngreso.php

$mod = $_GET['mod'] ?? 'homeingreso';

$basePath = rtrim(
    str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])), 
    '/'
);
?>
<aside class="hidden md:flex flex-col justify-between bg-[#0f172a] text-white w-64 min-h-screen shadow-md">
  <div class="p-6">
    <!-- Logo -->
    <div class="text-center mb-8">
      <img src="<?= $basePath ?>/static/images/logo.png" alt="Logo" class="w-24 mx-auto" />
    </div>

    <!-- Menú -->
    <nav class="space-y-2">
      <!-- Inicio -->
      <a href="<?= $basePath ?>/dashboardIngreso.php?mod=homeingreso"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='homeingreso' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-home"></i>
        <span>Inicio</span>
      </a>

      <!-- Registrar Visitante -->
      <a href="<?= $basePath ?>/dashboardIngreso.php?mod=registro_visitante"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='registro_visitantes' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-user-plus"></i>
        <span>Registrar Visitante</span>
      </a>

      <!-- Registrar Asistencia (NUEVO) -->
      <a href="<?= $basePath ?>/dashboardIngreso.php?mod=registrar_asistencia"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='registrar_asistencia' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-user-check"></i>
        <span>Registrar Asistencia</span>
      </a>

      <!-- Imprimir Escarapela -->
      <a href="<?= $basePath ?>/dashboardIngreso.php?mod=imprimir_escarapela"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='imprimir_escarapela' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-print"></i>
        <span>Imprimir Escarapela</span>
      </a>

      <!-- Añadir Deporte -->
      <a href="<?= $basePath ?>/dashboardIngreso.php?mod=deportes"
         class="flex items-center gap-3 px-4 py-3 rounded-md transition <?= $mod==='deportes' ? 'bg-indigo-600 text-white font-semibold' : 'hover:bg-indigo-800 text-gray-200' ?>">
        <i class="fas fa-futbol"></i>
        <span>Añadir Deporte</span>
      </a>
    </nav>
  </div>

  <!-- Footer -->
  <div class="p-4 border-t border-gray-700 text-sm text-center text-gray-400">
    <span>© <?= date('Y') ?> MPS</span>
  </div>
</aside>
