<?php
// app/views/layouts/sidebarCartera.php

// 1) Módulo activo (home, aprobaciones, ordenes)
$mod = $_GET['mod'] ?? 'home';

// 2) Calcula basePath (igual que en navbar)
$basePath = rtrim(
    str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'])),
    '/'
);
?>
<aside class="hidden md:flex flex-col justify-between bg-[#0f172a] text-white w-56 min-h-screen shadow-md">
  <div class="p-4">
    <div class="text-center mb-6">
      <img src="<?= $basePath ?>/static/images/logo.png" alt="Logo" class="w-20 mx-auto" />
    </div>

    <nav class="space-y-1 text-sm font-medium">
      <!-- Inicio -->
      <a
        href="<?= $basePath ?>/dashboardCartera.php?mod=homecartera"
        class="flex items-center gap-3 px-4 py-2 rounded-md transition
               <?= $mod === 'home' ? 'bg-indigo-600 text-white' : 'hover:bg-indigo-800 text-gray-200' ?>"
      >
        <i class="fas fa-home"></i>
        <span>Inicio</span>
      </a>

      <!-- Aprobaciones -->
      <a
        href="<?= $basePath ?>/dashboardCartera.php?mod=aprobaciones"
        class="flex items-center gap-3 px-4 py-2 rounded-md transition
               <?= $mod === 'aprobaciones' ? 'bg-indigo-600 text-white' : 'hover:bg-indigo-800 text-gray-200' ?>"
      >
        <i class="fas fa-check-circle"></i>
        <span>Aprobaciones</span>
      </a>

      <!-- Órdenes -->
      <a
        href="<?= $basePath ?>/dashboardCartera.php?mod=ordenes_cartera"
        class="flex items-center gap-3 px-4 py-2 rounded-md transition
               <?= $mod === 'ordenes' ? 'bg-indigo-600 text-white' : 'hover:bg-indigo-800 text-gray-200' ?>"
      >
        <i class="fas fa-shopping-cart"></i>
        <span>Órdenes de Compra</span>
      </a>
    </nav>
  </div>

  <div class="p-4 border-t border-gray-700 text-center text-xs text-gray-400">
    © <?= date('Y') ?> MPS
  </div>
</aside>
