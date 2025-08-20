<?php
// app/views/layouts/sidebarVentas.php

// 1) Módulo activo: home, generar, estados, visita
$mod = $_GET['mod'] ?? 'home';

// 2) Calcula ruta base (carpeta public)
$basePath = rtrim(
    str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])),
    '/'
);
?>
<aside class="hidden md:flex flex-col justify-between bg-[#0f172a] text-white w-64 min-h-screen shadow-md">
  <div class="p-6">
    <!-- Logo -->
    <div class="text-center mb-8">
      <img 
        src="<?= $basePath ?>/static/images/logo.png" 
        alt="Logo" 
        class="w-24 mx-auto" 
      />
    </div>

    <!-- Menú -->
    <nav class="space-y-2">
      <!-- Inicio -->
      <a 
        href="<?= $basePath ?>/dashboardVentas.php?mod=home_ventas"
        class="flex items-center gap-3 px-4 py-3 rounded-md transition
               <?= $mod === 'home'
                    ? 'bg-indigo-600 text-white font-semibold'
                    : 'hover:bg-indigo-800 text-gray-200' ?>"
      >
        <i class="fas fa-home"></i>
        <span>Inicio</span>
      </a>

      <!-- Generar Orden de Compra -->
      <a 
        href="<?= $basePath ?>/dashboardVentas.php?mod=generar"
        class="flex items-center gap-3 px-4 py-3 rounded-md transition
               <?= $mod === 'generar'
                    ? 'bg-indigo-600 text-white font-semibold'
                    : 'hover:bg-indigo-800 text-gray-200' ?>"
      >
        <i class="fas fa-shopping-cart"></i>
        <span>Generar Orden de Compra</span>
      </a>

      <!-- Ver Estados de Órdenes -->
      <a 
        href="<?= $basePath ?>/dashboardVentas.php?mod=ordenes"
        class="flex items-center gap-3 px-4 py-3 rounded-md transition
               <?= $mod === 'estados'
                    ? 'bg-indigo-600 text-white font-semibold'
                    : 'hover:bg-indigo-800 text-gray-200' ?>"
      >
        <i class="fas fa-clipboard-list"></i>
        <span>Ver Estados de Órdenes</span>
      </a>

      <!-- Registrar Visita -->
      <a 
        href="<?= $basePath ?>/dashboardVentas.php?mod=visita"
        class="flex items-center gap-3 px-4 py-3 rounded-md transition
               <?= $mod === 'visita'
                    ? 'bg-indigo-600 text-white font-semibold'
                    : 'hover:bg-indigo-800 text-gray-200' ?>"
      >
        <i class="fas fa-map-marker-alt"></i>
        <span>Registrar Visita</span>
      </a>
    </nav>
  </div>

  <!-- Footer -->
  <div class="p-4 border-t border-gray-700 text-sm text-center text-gray-400">
    <span>© <?= date('Y') ?> MPS</span>
  </div>
</aside>
